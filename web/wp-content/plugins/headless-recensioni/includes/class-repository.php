<?php
/**
 * Accesso ai dati: tutte le query passano da qui, sempre con $wpdb->prepare().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Headless_Recensioni_Repository {

	private string $table;

	public function __construct() {
		$this->table = Headless_Recensioni_Schema::table_name();
	}

	/**
	 * Recensioni di un prodotto, dalla più recente.
	 *
	 * @return array<int, object>
	 */
	public function for_product( int $product_id, int $page, int $per_page ): array {
		global $wpdb;

		$offset = ( $page - 1 ) * $per_page;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- tabella custom.
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, user_id, post_id, rating, content, created_at
				FROM {$this->table}
				WHERE post_id = %d
				ORDER BY created_at DESC, id DESC
				LIMIT %d OFFSET %d",
				$product_id,
				$per_page,
				$offset
			)
		);
	}

	/**
	 * Media e numero di recensioni di un prodotto.
	 *
	 * @return array{average: float, count: int}
	 */
	public function summary( int $product_id ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- tabella custom.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS total, AVG(rating) AS average FROM {$this->table} WHERE post_id = %d",
				$product_id
			)
		);

		return array(
			'average' => $row && $row->average ? round( (float) $row->average, 1 ) : 0.0,
			'count'   => $row ? (int) $row->total : 0,
		);
	}

	public function find( int $id ): ?object {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- tabella custom.
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$this->table} WHERE id = %d", $id )
		);

		return $row ?: null;
	}

	public function user_has_reviewed( int $user_id, int $product_id ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- tabella custom.
		return (bool) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT 1 FROM {$this->table} WHERE user_id = %d AND post_id = %d LIMIT 1",
				$user_id,
				$product_id
			)
		);
	}

	/**
	 * @return int|false ID della nuova recensione, false se l'inserimento fallisce.
	 */
	public function create( int $user_id, int $product_id, int $rating, string $content ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- tabella custom.
		$ok = $wpdb->insert(
			$this->table,
			array(
				'user_id'    => $user_id,
				'post_id'    => $product_id,
				'rating'     => $rating,
				'content'    => $content,
				'created_at' => current_time( 'mysql', true ), // UTC.
			),
			array( '%d', '%d', '%d', '%s', '%s' )
		);

		return $ok ? (int) $wpdb->insert_id : false;
	}

	public function delete( int $id ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- tabella custom.
		return (bool) $wpdb->delete( $this->table, array( 'id' => $id ), array( '%d' ) );
	}
}

<?php
/**
 * Rotte REST per il frontend headless.
 *
 *   GET    /wp-json/headless/v1/products/{id}/reviews   elenco paginato + riepilogo (pubblico)
 *   POST   /wp-json/headless/v1/products/{id}/reviews   nuova recensione (utente autenticato)
 *   DELETE /wp-json/headless/v1/reviews/{id}             elimina (autore o moderatore)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Headless_Recensioni_REST_Controller {

	public const NAMESPACE    = 'headless/v1';
	public const MIN_LENGTH   = 10;
	public const MAX_LENGTH   = 2000;
	public const MAX_PER_PAGE   = 50;

	public function __construct( private Headless_Recensioni_Repository $repository ) {}

	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/products/(?P<product_id>\d+)/reviews',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'index' ),
					'permission_callback' => '__return_true',
					'args'                => array(
						'page'     => array(
							'type'    => 'integer',
							'default' => 1,
							'minimum' => 1,
						),
						'per_page' => array(
							'type'    => 'integer',
							'default' => 10,
							'minimum' => 1,
							'maximum' => self::MAX_PER_PAGE,
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'store' ),
					'permission_callback' => array( $this, 'can_create' ),
					'args'                => array(
						'rating'  => array(
							'type'     => 'integer',
							'required' => true,
							'minimum'  => 1,
							'maximum'  => 5,
						),
						'content' => array(
							'type'              => 'string',
							'required'          => true,
							'minLength'         => self::MIN_LENGTH,
							'maxLength'         => self::MAX_LENGTH,
							'sanitize_callback' => 'sanitize_textarea_field',
						),
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/reviews/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'destroy' ),
				'permission_callback' => array( $this, 'can_delete' ),
			)
		);
	}

	public function index( WP_REST_Request $request ) {
		$product_id = (int) $request['product_id'];

		$error = $this->ensure_product( $product_id );
		if ( $error ) {
			return $error;
		}

		$page     = (int) $request['page'];
		$per_page = (int) $request['per_page'];
		$summary  = $this->repository->summary( $product_id );
		$rows     = $this->repository->for_product( $product_id, $page, $per_page );

		$response = rest_ensure_response(
			array(
				'summary' => $summary,
				'reviews' => array_map( array( $this, 'present' ), $rows ),
			)
		);

		// Stesse intestazioni di paginazione delle API core di WordPress.
		$response->header( 'X-WP-Total', (string) $summary['count'] );
		$response->header( 'X-WP-TotalPages', (string) max( 1, (int) ceil( $summary['count'] / $per_page ) ) );

		return $response;
	}

	public function store( WP_REST_Request $request ) {
		$product_id = (int) $request['product_id'];
		$user_id    = get_current_user_id();

		$error = $this->ensure_product( $product_id );
		if ( $error ) {
			return $error;
		}

		$content = trim( (string) $request['content'] );
		if ( mb_strlen( $content ) < self::MIN_LENGTH ) {
			return new WP_Error(
				'headless_recensioni_content_too_short',
				sprintf( 'La recensione deve avere almeno %d caratteri.', self::MIN_LENGTH ),
				array( 'status' => 422 )
			);
		}

		if ( $this->repository->user_has_reviewed( $user_id, $product_id ) ) {
			return new WP_Error(
				'headless_recensioni_duplicate',
				'Hai già recensito questo prodotto.',
				array( 'status' => 409 )
			);
		}

		$id = $this->repository->create( $user_id, $product_id, (int) $request['rating'], $content );
		if ( ! $id ) {
			return new WP_Error( 'headless_recensioni_db_error', 'Impossibile salvare la recensione.', array( 'status' => 500 ) );
		}

		$response = rest_ensure_response( $this->present( $this->repository->find( $id ) ) );
		$response->set_status( 201 );

		return $response;
	}

	public function destroy( WP_REST_Request $request ) {
		$this->repository->delete( (int) $request['id'] );

		return new WP_REST_Response( null, 204 );
	}

	public function can_create(): bool|WP_Error {
		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'rest_forbidden', 'Devi effettuare l\'accesso per lasciare una recensione.', array( 'status' => 401 ) );
		}

		return true;
	}

	public function can_delete( WP_REST_Request $request ): bool|WP_Error {
		$review = $this->repository->find( (int) $request['id'] );

		if ( ! $review ) {
			return new WP_Error( 'headless_recensioni_not_found', 'Recensione non trovata.', array( 'status' => 404 ) );
		}

		$is_author = (int) $review->user_id === get_current_user_id();

		if ( $is_author || current_user_can( 'moderate_comments' ) ) {
			return true;
		}

		return new WP_Error( 'rest_forbidden', 'Non puoi eliminare questa recensione.', array( 'status' => rest_authorization_required_code() ) );
	}

	/**
	 * Accetta solo prodotti pubblicati (tipi filtrabili per riusare il plugin su altri post type).
	 */
	private function ensure_product( int $product_id ): ?WP_Error {
		$post_types = (array) apply_filters( 'headless_recensioni_post_types', array( 'product' ) );
		$post       = get_post( $product_id );

		if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, $post_types, true ) ) {
			return new WP_Error( 'headless_recensioni_product_not_found', 'Prodotto non trovato.', array( 'status' => 404 ) );
		}

		return null;
	}

	/**
	 * Forma pubblica di una recensione: niente email né dati personali oltre al nome visualizzato.
	 *
	 * @return array<string, mixed>
	 */
	private function present( object $row ): array {
		$user = get_userdata( (int) $row->user_id );

		return array(
			'id'         => (int) $row->id,
			'product_id' => (int) $row->post_id,
			'rating'     => (int) $row->rating,
			'content'    => $row->content,
			'author'     => $user ? $user->display_name : 'Utente eliminato',
			'created_at' => mysql_to_rfc3339( $row->created_at ),
		);
	}
}

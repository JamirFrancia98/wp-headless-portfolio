# WP Headless Portfolio

E-commerce **headless**: WordPress + WooCommerce gestiscono catalogo, ordini e utenti; il frontend è un'app **Next.js** separata che legge i dati via API.

> Progetto personale di portfolio. Stato: **in sviluppo** (vedi [Roadmap](#roadmap)).

## Perché headless
- Frontend veloce (rendering lato server e pagine statiche) e libero dai limiti dei temi WordPress.
- Lo staff continua a usare il pannello WordPress/WooCommerce che già conosce.
- Il backend espone solo API: frontend e backend si possono distribuire e scalare separatamente.

## Architettura

```
┌──────────────────────┐   REST API (WooCommerce Store API   ┌───────────────────────────┐
│  Frontend Next.js    │ ◄──────────────────────────────────► │  WordPress + WooCommerce  │
│  (catalogo, carrello,│     + headless/v1 per le recensioni) │  plugin headless-recensioni│
│   checkout, account) │                                      │  MariaDB                   │
└──────────────────────┘                                      └───────────────────────────┘
```

## Struttura del repository

```
.ddev/                                   ambiente locale (PHP 8.4, nginx, MariaDB 11.8)
web/wp-content/plugins/headless-recensioni/   plugin custom: recensioni prodotto + REST API
frontend/                                (prossimo sprint) app Next.js
```

WordPress core non è versionato: lo installa DDEV.

## Plugin `headless-recensioni`

Recensioni dei prodotti in una tabella dedicata (`{prefix}recensioni`) invece che nei commenti di WordPress, con API REST pensate per il frontend.

| Metodo | Rotta | Accesso | Descrizione |
|---|---|---|---|
| `GET` | `/wp-json/headless/v1/products/{id}/reviews?page=1&per_page=10` | pubblico | Recensioni + riepilogo (media, totale). Header `X-WP-Total` e `X-WP-TotalPages` |
| `POST` | `/wp-json/headless/v1/products/{id}/reviews` | utente autenticato | Body `{ "rating": 1-5, "content": "..." }`. Una recensione per utente e prodotto |
| `DELETE` | `/wp-json/headless/v1/reviews/{id}` | autore o moderatore | Elimina una recensione |

Esempio di risposta `GET`:

```json
{
  "summary": { "average": 4.5, "count": 2 },
  "reviews": [
    { "id": 2, "product_id": 15, "rating": 5, "content": "Ottimo prodotto, consegna rapida.", "author": "Marco", "created_at": "2026-12-02T10:15:00+00:00" }
  ]
}
```

Scelte tecniche:
- **Tabella custom con `dbDelta`** e versione dello schema salvata in un'opzione: lo schema si aggiorna da solo al cambio di versione del plugin.
- **Vincolo `UNIQUE (user_id, post_id)`**: il limite "una recensione per prodotto" è garantito anche dal database, non solo dal codice.
- **Query solo con `$wpdb->prepare()`** e accesso ai dati isolato in una classe repository.
- **Validazione con lo schema degli argomenti REST** (rating 1-5, lunghezza del testo) e codici HTTP corretti: 401, 404, 409, 422.
- **Nessun dato personale nelle risposte pubbliche**: solo il nome visualizzato, mai l'email.
- **Disinstallazione pulita**: `uninstall.php` rimuove tabella e opzione.

## Avvio in locale

Requisiti: [DDEV](https://docs.ddev.com/) e Docker.

```bash
git clone https://github.com/JamirFrancia98/wp-headless-portfolio.git
cd wp-headless-portfolio
ddev start
ddev wp core download --skip-content
ddev wp core install --url=https://wp-headless-portfolio.ddev.site --title="WP Headless" \
  --admin_user=admin --admin_password=admin --admin_email=admin@example.test
ddev wp plugin install woocommerce --activate
ddev wp plugin activate headless-recensioni
```

Prova l'API:

```bash
curl https://wp-headless-portfolio.ddev.site/wp-json/headless/v1/products/ID_PRODOTTO/reviews
```

## Roadmap

- [x] **Sprint 0** – Ambiente DDEV, WordPress, tabella recensioni
- [x] **Sprint 1** – Plugin recensioni: REST API (lettura, creazione, eliminazione), validazione, permessi
- [ ] **Sprint 2** – Frontend Next.js: catalogo e pagina prodotto con WooCommerce Store API, recensioni
- [ ] **Sprint 3** – Carrello e checkout headless (Store API, sessione carrello)
- [ ] **Sprint 4** – Account utente, login e invio recensioni dal frontend
- [ ] **Sprint 5** – Dati demo, test (PHPUnit + Playwright), CI con GitHub Actions, deploy della demo

## Tecnologie
WordPress · WooCommerce · PHP 8.4 · MariaDB · REST API · DDEV · Next.js · React · TypeScript · Tailwind CSS

## Licenza
MIT

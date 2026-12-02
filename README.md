# WP Headless Portfolio

**Headless** e-commerce: WordPress + WooCommerce manage the catalogue, orders and users; the storefront is a separate **Next.js** app that reads the data through APIs.

> Personal portfolio project. Status: **in development** (see the [Roadmap](#roadmap)).

## Why headless
- A fast storefront (server-side rendering and static pages), free from the limits of WordPress themes.
- Staff keep using the WordPress / WooCommerce dashboard they already know.
- The backend only exposes APIs, so frontend and backend can be deployed and scaled independently.

## Architecture

```
┌──────────────────────┐   REST API (WooCommerce Store API    ┌────────────────────────────┐
│  Next.js storefront  │ ◄──────────────────────────────────► │  WordPress + WooCommerce   │
│  (catalogue, cart,   │     + headless/v1 for reviews)       │  headless-recensioni plugin│
│   checkout, account) │                                      │  MariaDB                   │
└──────────────────────┘                                      └────────────────────────────┘
```

## Repository structure

```
.ddev/                                        local environment (PHP 8.4, nginx, MariaDB 11.8)
web/wp-content/plugins/headless-recensioni/   custom plugin: product reviews + REST API
frontend/                                     (next sprint) Next.js app
```

WordPress core is not versioned: DDEV installs it.

## The `headless-recensioni` plugin

Product reviews live in a dedicated table (`{prefix}recensioni`) instead of WordPress comments, with a REST API designed for the frontend.

| Method | Route | Access | Description |
|---|---|---|---|
| `GET` | `/wp-json/headless/v1/products/{id}/reviews?page=1&per_page=10` | public | Reviews + summary (average, total). `X-WP-Total` and `X-WP-TotalPages` headers |
| `POST` | `/wp-json/headless/v1/products/{id}/reviews` | logged-in user | Body `{ "rating": 1-5, "content": "..." }`. One review per user and product |
| `DELETE` | `/wp-json/headless/v1/reviews/{id}` | author or moderator | Deletes a review |

Example `GET` response:

```json
{
  "summary": { "average": 4.5, "count": 2 },
  "reviews": [
    { "id": 2, "product_id": 15, "rating": 5, "content": "Great product, fast delivery.", "author": "Marco", "created_at": "2026-12-02T10:15:00+00:00" }
  ]
}
```

Technical decisions:
- **Custom table with `dbDelta`** and the schema version stored in an option: the schema upgrades itself when the plugin version changes.
- **`UNIQUE (user_id, post_id)` constraint**: the "one review per product" rule is enforced by the database, not only by the code.
- **Queries only through `$wpdb->prepare()`**, with data access isolated in a repository class.
- **Validation through the REST argument schema** (rating 1-5, text length) and correct HTTP status codes: 401, 404, 409, 422.
- **No personal data in public responses**: only the display name, never the email.
- **Clean uninstall**: `uninstall.php` removes the table and the option.

## Running locally

Requirements: [DDEV](https://docs.ddev.com/) and Docker.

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

Try the API:

```bash
curl https://wp-headless-portfolio.ddev.site/wp-json/headless/v1/products/PRODUCT_ID/reviews
```

## Roadmap

- [x] **Sprint 0** – DDEV environment, WordPress, reviews table
- [x] **Sprint 1** – Reviews plugin: REST API (read, create, delete), validation, permissions
- [ ] **Sprint 2** – Next.js storefront: catalogue and product page with the WooCommerce Store API, reviews
- [ ] **Sprint 3** – Headless cart and checkout (Store API, cart session)
- [ ] **Sprint 4** – User account, login and posting reviews from the frontend
- [ ] **Sprint 5** – Demo data, tests (PHPUnit + Playwright), CI with GitHub Actions, demo deployment

## Tech
WordPress · WooCommerce · PHP 8.4 · MariaDB · REST API · DDEV · Next.js · React · TypeScript · Tailwind CSS

## License
MIT

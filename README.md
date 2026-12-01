# Felix Shop

Felix Shop is a Symfony e-commerce portfolio project that follows an order from product search through checkout and fulfillment. Shoppers manage their carts and track purchases. Store administrators maintain the catalog, update orders, and review sales activity.

## What you can do

| Area | Features |
| --- | --- |
| Storefront | Search products by keyword, filter by category, and open product detail pages. |
| Shopping cart | Add products, change quantities, and remove items. The session keeps the cart between requests, and the cart service calculates subtotals and totals. |
| Checkout | Start a hosted Stripe Checkout session. The return flow creates an order reference, saves item names, quantities and prices, clears the cart, and sends an email confirmation. |
| Customer account | Register, verify an email address through a signed link, sign in, and edit a profile. The dashboard shows order history and total spending. Each order has a tracking view and an HTML invoice. |
| Catalog management | Create, view, edit, and delete categories and products. Upload product images with generated filenames. |
| Store administration | Edit user roles, inspect order details, and update pending, processed, shipped, and delivered statuses. The dashboard displays user and order counts, total order value, product quantities, and monthly order volume. |

## Technologies and implementation

| Technology | Where it appears |
| --- | --- |
| PHP and Symfony 7.4 | Attribute-based routes and controllers handle HTTP requests. Symfony Forms and Validator process submissions. Symfony Security handles password authentication and role-based login redirects. |
| Doctrine ORM, migrations, and MariaDB | Entities model users, products, categories, orders, and purchased items. Repositories implement catalog filtering and order lookup. Migrations version the database schema. |
| Twig, Tailwind CSS, and Chart.js | Twig renders storefront, account, admin, and email templates. Tailwind styles the interface. Chart.js plots order activity in the admin dashboard. |
| AssetMapper, Stimulus, and Symfony UX Turbo | The frontend uses a JavaScript import map and Symfony's controller and navigation integrations. |
| Stripe PHP SDK, Symfony Mailer, and VerifyEmailBundle | The application creates hosted checkout sessions, sends order emails, and signs registration confirmation links. |
| Composer, DDEV, Doctrine Fixtures, and Faker | Composer locks PHP dependencies. DDEV configures PHP 8.4, nginx, and MariaDB 11.8. Fixtures create two local accounts with generated names. |

## Run a local demo

With Docker and DDEV installed, run these commands from a fresh checkout. The fixture command is intended for an empty local demo database and purges existing records by default.

```sh
ddev start
ddev composer install
ddev exec php bin/console doctrine:migrations:migrate --no-interaction
ddev exec php bin/console doctrine:fixtures:load
ddev exec php bin/console tailwind:build
ddev launch
```

1. Open `/login` and use the local admin fixture (`admin@example.org`, password `admin`). Create a category and a product, then upload a sample product image. The fixtures supply accounts only.
2. Sign out and open `/` to search the catalog and add the product to the cart. The customer fixture (`user@example.org`, password `user`) opens the customer dashboard after login.
3. To try Stripe Checkout, set `STRIPE_SECRET_KEY` to your Stripe test secret in the Git-ignored `.env.local`. Use `ddev launch -m` to view locally captured registration and order emails with the default mail configuration.

## Project guide

- [Controllers](src/Controller/) implement storefront, checkout, account, and administrative workflows.
- [Services](src/Service/) contain cart calculations and image upload handling.
- [Entities](src/Entity/) and [repositories](src/Repository/) define the data model and queries.
- [Templates](templates/) contain the pages, invoices, and registration email. [Assets](assets/) contain frontend entry points, controllers, and styles.

## Implementation status

Stripe checkout is a demo integration. The browser return currently marks an order paid. Production use requires server-side payment verification and duplicate-order protection. PayPal checkout is a placeholder. Customer tracking and invoice lookups also need order ownership checks before a public deployment.

## Testing

Run the suite from the project root. On a fresh checkout, start DDEV and install the Composer dependencies (including development packages) first. The tests create their own data.

```sh
ddev start
ddev composer install
ddev exec php bin/phpunit
```

| To run | Command |
| --- | --- |
| Unit tests only | `ddev exec php bin/phpunit --testsuite Unit` |
| Symfony integration tests only | `ddev exec php bin/phpunit --testsuite Integration` |
| A single checkout scenario | `ddev exec php bin/phpunit --filter testHostedCheckoutUsesCartPricesAndSavesOrderConfirmation` |
| Test names and outcomes | `ddev exec php bin/phpunit --testdox` |

### How the suite works

The [unit tests](tests/Unit/) construct entities, services and the authenticator directly. They check both sides of entity associations, session-safe password serialization, login outcomes, cart quantities and totals, Twig cart data, and file upload and deletion. The migration tests inspect the forward and rollback SQL generated by both migration classes.

The [integration tests](tests/Integration/ShopTest.php) start Symfony and send HTTP requests with its test browser. Each test gets a fresh in-memory SQLite schema and fixture accounts. Tests submit real forms, follow the verification link in a captured email, and read orders back from Doctrine. The checkout test replaces Stripe’s HTTP client with a mock, inspects the line items and prices in cents, and checks the redirect, order, email and cleared cart. Upload tests use temporary files.

The verified suite has **18 tests and 218 assertions** on PHP 8.4. Xdebug recorded execution in **162 of 162 measured methods** under `src/` and **662 of 681 executable statements (97.2%)**. Ten methods have paths with unexecuted statements. Migration SQL execution against MariaDB and live Stripe acceptance are outside this measurement. The Playwright suite below exercises browser JavaScript separately.

To inspect coverage by class and line, enable Xdebug in DDEV and generate an HTML report. Open `var/coverage/index.html` locally.

```sh
ddev xdebug on
ddev exec env XDEBUG_MODE=coverage php bin/phpunit --coverage-html var/coverage
ddev xdebug off
```

### Playwright browser tests

The [browser suite](e2e/) runs shopper and administrator workflows in Chromium, Firefox, and WebKit. It starts its own Symfony server on port 8791 with a temporary SQLite database, fixture accounts, catalog items, orders, and an isolated image upload directory. Each run starts with fresh data. Browser fixtures include admin, customer, and staff accounts. The Stripe checkout scenario substitutes a local payment page and exercises the shop’s redirect, confirmation, and cart clearing. Registration emails use a null mail transport.

The screenshot capture test records the storefront, product detail, cart, checkout, customer dashboard, admin dashboard, admin orders, and admin product pages. The sample screenshots are in [Project Screenshots](Project%20Screenshots/). The product illustrations are generated test fixtures for these screenshots and are not the shop’s uploaded product images.

From a checkout with the PHP dependencies and assets installed, run:

```sh
ddev npm ci
ddev exec npx playwright install --with-deps
ddev exec npx playwright test
```

To run just the shopping scenarios in Chromium, use `ddev exec npx playwright test e2e/storefront.spec.ts --project=chromium`. To refresh the sample screenshots, run `ddev exec npx playwright test e2e/sample-pictures.spec.ts --project=chromium`. Open `playwright-report/index.html` on your computer for the results. Failures include a Playwright trace.

The recorded cross-browser run passed **27 tests** across Chromium, Firefox, and WebKit. The screenshot capture test also passed separately in Chromium. PHPUnit passed **18 tests with 218 assertions**. Result summaries and captured page images are in [Project Screenshots](Project%20Screenshots/).

## AI assistance

I used OpenAI Codex to help clean up the repository by removing IDE files and generated caches from Git tracking. It also helped me document the shop’s features, write and run its PHPUnit and Playwright tests, and capture screenshots of its pages. A checkout test revealed that purchased items could remain in the cart after an order. Codex helped trace the issue to session handling, fix it, and verify that checkout cleared the cart.

## License
Developed by: **Saeed Doozandeh**<br>
Contact: **saeed.doozandehce91@gmail.com**<br>
Date: **November 2026**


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

PHPUnit is configured with a test bootstrap. PHPUnit unit and integration coverage and Playwright browser tests are planned.

# SaaS Subscription Billing API

Laravel REST API for SaaS subscriptions on Stripe: plans, checkout, plan changes, invoices and webhooks. I built it as a portfolio project. Business logic lives in services, webhooks are processed in queues, and the code is covered with PHPUnit tests.

## Tech Stack

- **PHP 8.4** + **Laravel 11**
- **Laravel Cashier** (Stripe) — subscriptions, checkout, invoices
- **Laravel Sanctum** — API token authentication
- **MySQL 8.0** — primary database
- **Redis** — queues and caching
- **Docker** + **docker-compose** — containerized development
- **PHPUnit** — unit and feature tests

## Architecture

```
app/
├── Services/
│   ├── PlanService.php           # Plan definitions, limits, features
│   ├── SubscriptionService.php   # Create, swap, cancel, resume subscriptions
│   └── BillingService.php        # Invoices, payment methods, portal
├── Http/
│   ├── Controllers/Api/          # REST API controllers
│   ├── Requests/                 # Form Request validation
│   ├── Resources/                # API Resource transformers
│   ├── Middleware/                # Subscription & plan limit checks
│   └── Responses/ApiResponse.php # Unified response format
├── Events/                       # Stripe webhook events
├── Listeners/                    # Async webhook handlers (queued)
└── Notifications/                # Email notifications
```

## Quick Start

```bash
# 1. Clone the repo
git clone <repo-url> && cd saas-billing-api

# 2. Run full setup (one command)
make setup
```

The API is running at `http://localhost:8000/api`.

`make setup` will: copy `.env.example` to `.env`, start Docker containers, install Composer dependencies, generate app key, run migrations with seeders.

### Manual Setup (without Make)

```bash
cp .env.example .env
docker-compose up -d
docker-compose exec app composer install
docker-compose exec app php artisan key:generate
docker-compose exec app php artisan migrate --seed
```

## Subscription Plans

| Plan    | Monthly | Yearly   | Projects | Analytics |
|---------|---------|----------|----------|-----------|
| Free    | $0      | —        | 3        | None      |
| Starter | $9/mo   | $90/yr   | 10       | Basic     |
| Pro     | $29/mo  | $290/yr  | Unlimited| Full      |

- 14-day trial on first Starter/Pro subscription
- Trial ending notification sent 3 days before expiry

## API Endpoints

### Authentication

```
POST   /api/auth/register     Register a new user
POST   /api/auth/login        Login and get token
POST   /api/auth/logout       Revoke current token (auth required)
GET    /api/auth/me           Current user + plan info (auth required)
```

### Plans

```
GET    /api/plans              List all plans with features and prices
```

### Checkout

```
POST   /api/checkout           Create Stripe Checkout Session (auth required)
       Body: { "plan": "starter", "interval": "monthly" }
       Response: { "data": { "checkout_url": "https://checkout.stripe.com/..." } }
```

### Subscription Management

```
GET    /api/subscription           Current subscription details
POST   /api/subscription/swap      Upgrade or downgrade plan
       Body: { "plan": "pro", "interval": "yearly" }
POST   /api/subscription/cancel    Cancel at end of billing period
POST   /api/subscription/resume    Resume a cancelled subscription
```

### Billing

```
GET    /api/billing                Current plan, payment method, next payment
GET    /api/billing/portal         Get Stripe Customer Portal URL
GET    /api/invoices               List all invoices
GET    /api/invoices/{id}/download  Download invoice PDF
```

### Projects (Demo Resource)

```
GET    /api/projects               List user's projects
POST   /api/projects               Create project (plan limit enforced)
       Body: { "name": "My Project" }
DELETE /api/projects/{id}          Delete a project
```

### Webhooks

```
POST   /api/webhooks/stripe        Stripe webhook endpoint (no auth, signature verified)
```

## Response Format

All responses follow a consistent format:

**Success:**
```json
{
  "success": true,
  "data": { ... },
  "message": "Operation successful"
}
```

**Error:**
```json
{
  "success": false,
  "message": "Error description",
  "errors": { ... }
}
```

## Stripe Setup

### 1. Create Products in Stripe Dashboard

Create two products (Starter, Pro) with prices:
- Starter Monthly: $9/mo
- Starter Yearly: $90/yr
- Pro Monthly: $29/mo
- Pro Yearly: $290/yr

### 2. Configure Price IDs

Copy the price IDs into your `.env`:

```
STRIPE_KEY=pk_test_...
STRIPE_SECRET=sk_test_...
STRIPE_STARTER_MONTHLY_PRICE_ID=price_...
STRIPE_STARTER_YEARLY_PRICE_ID=price_...
STRIPE_PRO_MONTHLY_PRICE_ID=price_...
STRIPE_PRO_YEARLY_PRICE_ID=price_...
```

### 3. Setup Webhooks

Configure a webhook endpoint in Stripe Dashboard pointing to:
```
https://your-domain.com/api/webhooks/stripe
```

Subscribe to these events:
- `customer.subscription.created`
- `customer.subscription.updated`
- `customer.subscription.deleted`
- `invoice.payment_succeeded`
- `invoice.payment_failed`
- `customer.subscription.trial_will_end`

For local development, use [Stripe CLI](https://stripe.com/docs/stripe-cli):
```bash
stripe listen --forward-to localhost:8000/api/webhooks/stripe
```

### Stripe Test Cards

| Card Number      | Scenario            |
|------------------|---------------------|
| 4242424242424242 | Successful payment  |
| 4000000000000341 | Attach fails        |
| 4000000000009995 | Payment fails       |
| 4000002500003155 | 3D Secure required  |

## Test Accounts (from seeder)

| Email               | Password | Plan    |
|---------------------|----------|---------|
| admin@example.com   | password | Pro     |
| starter@example.com | password | Starter |
| free@example.com    | password | Free    |

## Running Tests

```bash
make test              # All tests
make test-unit         # Unit tests only
make test-feature      # Feature tests only
make test-filter F=ProjectLimit   # Specific test by name
make test-coverage     # With coverage report (requires Xdebug)
```

Without Make:
```bash
docker-compose exec app php artisan test
```

## Handled Webhook Events

| Event | Action |
|-------|--------|
| `customer.subscription.created` | Activate subscription, send welcome email |
| `customer.subscription.updated` | Update plan in database |
| `customer.subscription.deleted` | Deactivate subscription, notify user |
| `invoice.payment_succeeded` | Log to webhook_logs |
| `invoice.payment_failed` | Notify user to update payment method |
| `customer.subscription.trial_will_end` | Send trial ending reminder |

All events are logged to the `webhook_logs` table and processed asynchronously via Redis queues.

## Available Make Commands

Run `make help` to see all commands:

```
  Docker:
    make up               Start all containers
    make down             Stop all containers
    make build            Build/rebuild containers
    make restart          Restart all containers
    make logs             Tail all container logs
    make logs-queue       Tail queue worker logs

  Setup:
    make install          Install composer dependencies
    make setup            Full project setup (first time)
    make migrate          Run migrations
    make seed             Run seeders
    make fresh            Drop all tables, re-migrate and seed

  Testing:
    make test             Run all tests
    make test-unit        Run unit tests only
    make test-feature     Run feature tests only
    make test-filter F=x  Run specific test
    make test-coverage    Run tests with coverage

  Development:
    make shell            Open bash in app container
    make tinker           Open Laravel Tinker
    make queue            Restart queue worker
    make queue-failed     List failed jobs
    make queue-retry      Retry all failed jobs

  Code Quality:
    make lint             PHP syntax check
    make format           Run Pint code formatter
    make cache            Cache config, routes, views
    make cache-clear      Clear all caches

  Stripe:
    make stripe-listen    Forward Stripe webhooks to local

  Database:
    make db-cli           Open MySQL CLI
    make redis-cli        Open Redis CLI
```

## License

MIT

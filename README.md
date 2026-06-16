# 🛍️ MarketPay — Stripe Connect Express Marketplace

A full-stack **Laravel 11** multi-vendor ecommerce marketplace with **Stripe Connect Express**, destination charges, application fees, and custom payout holds.

---

## ✨ Features

- 🏪 **Multi-vendor marketplace** — sellers onboard via Stripe Connect Express OAuth
- 💳 **Destination charges** — platform controls the charge; funds routed to sellers
- 💰 **Application fees** — configurable platform cut (default 10%) per transaction
- ⏳ **Custom payout hold** — 7-day delay before seller receives funds (fraud protection)
- 📦 **Product management** — sellers list, edit, delete products with images
- 🛒 **Buyer checkout** — Stripe-powered secure checkout
- 🔔 **Webhooks** — handles `payment_intent.succeeded`, `account.updated`, `payout.paid`
- 📊 **Seller dashboard** — earnings, payout history, Stripe account status
- 🛡️ **Admin panel** — manage sellers, view all transactions, override payout holds

---

## 🛠️ Tech Stack

| Layer       | Technology                        |
|-------------|-----------------------------------|
| Backend     | PHP 8.2 + Laravel 11              |
| Frontend    | Blade + Tailwind CSS + Alpine.js  |
| Payments    | Stripe Connect Express            |
| Database    | MySQL 8.0                         |
| Queue       | Laravel Queues (payout hold jobs) |
| Storage     | Laravel Filesystem (S3 ready)     |

---

## 🚀 Installation

```bash
# 1. Clone the repo
git clone https://github.com/YOUR_USERNAME/stripe-marketplace.git
cd stripe-marketplace

# 2. Install dependencies
composer install
npm install && npm run build

# 3. Environment setup
cp .env.example .env
php artisan key:generate

# 4. Configure your .env
# See Environment Variables section below

# 5. Run migrations & seed
php artisan migrate --seed

# 6. Start the server
php artisan serve

# 7. Start queue worker (for payout holds)
php artisan queue:work
```

---

## ⚙️ Environment Variables

```env
APP_NAME="MarketPay"
APP_URL=http://localhost:8000

DB_DATABASE=stripe_marketplace
DB_USERNAME=root
DB_PASSWORD=

# Stripe Keys
STRIPE_KEY=pk_test_xxxxxxxxxxxx
STRIPE_SECRET=sk_test_xxxxxxxxxxxx
STRIPE_WEBHOOK_SECRET=whsec_xxxxxxxxxxxx

# Stripe Connect Settings
STRIPE_CLIENT_ID=ca_xxxxxxxxxxxx        # From Stripe Connect settings
STRIPE_APPLICATION_FEE_PERCENT=10       # Platform cut (%)
STRIPE_PAYOUT_HOLD_DAYS=7              # Days before seller payout

# Queue
QUEUE_CONNECTION=database
```

---

## 💳 Stripe Setup

1. Go to [Stripe Dashboard](https://dashboard.stripe.com) → **Connect** → Settings
2. Set redirect URI to: `http://your-domain.com/seller/stripe/callback`
3. Copy your **Client ID** (`ca_xxx`) → `STRIPE_CLIENT_ID`
4. Create a webhook endpoint pointing to: `http://your-domain.com/webhook/stripe`
5. Enable these webhook events:
   - `payment_intent.succeeded`
   - `payment_intent.payment_failed`
   - `account.updated`
   - `payout.paid`
   - `payout.failed`

---

## 🏗️ Architecture

```
Buyer pays $100
    ↓
Stripe Charge (Destination Charge)
    ↓
Platform takes $10 (10% application fee)
    ↓
Seller gets $90 — held for 7 days
    ↓
Queue Job runs after 7 days → Payout released
```

### Key Files

```
app/
├── Http/Controllers/
│   ├── CheckoutController.php      # Buyer checkout + Stripe PaymentIntent
│   ├── SellerController.php        # Seller dashboard
│   ├── StripeConnectController.php # OAuth onboarding flow
│   ├── ProductController.php       # Product CRUD
│   ├── WebhookController.php       # Stripe webhook handler
│   └── Admin/TransactionController.php
├── Services/
│   ├── StripeConnectService.php    # All Stripe Connect logic
│   └── PayoutHoldService.php       # Payout hold/release logic
├── Models/
│   ├── User.php
│   ├── Seller.php                  # Stripe account data
│   ├── Product.php
│   ├── Order.php
│   └── Payout.php
├── Jobs/
│   └── ReleasePayout.php           # Queued job for payout hold
```

---

## 📸 Screenshots

> See `/docs/screenshots/` folder

---

## 🔒 Security

- Webhook signature verification (`Stripe-Signature` header)
- CSRF protection on all forms
- Seller isolation — sellers only see their own products/orders
- Payout hold prevents immediate fraud withdrawals

---

## 📄 License

MIT — free to use for client projects.
"# stripe-marketplace" 

<!-- ![Sarfy Logo](public/images/sarfy-logo.png) -->

# Sarfy — Multi-Currency Expense Tracker & FX Ledger

**Sarfy** (also referred to as **RateLedger**) is a multi-tenant SaaS personal and shared finance management platform. It bridges the speed of a **Telegram Bot** for frictionless daily expense logging with a **Laravel Web Dashboard** for historical exchange-rate tracking, multi-wallet management, and financial reporting.

---

## 🎯 Why Sarfy?

Managing expenses across multiple currencies introduces two major challenges:

1. **Logging Friction:** Opening a spreadsheet or web app for every small daily purchase leads to inconsistent tracking.
2. **Exchange Rate Volatility:** Recording expenses in different currencies without locking the exchange rate at the exact moment of purchase distorts historical monthly reports.

**Sarfy** solves both by allowing users to log expenses in seconds via Telegram (text, quick-reply buttons, voice notes, or receipt photos) while automatically capturing a historical exchange-rate snapshot (`USD` base + user's primary currency) for every transaction.

---

## ✨ Key Features

### 🤖 Telegram Bot Integration (`@SarfyBot`)

- **Deep-Link Account Binding:** Secure one-click account linking from the dashboard (`t.me/SarfyBot?start=TOKEN`).
- **Natural Text Parsing (Regex):** Log expenses in one line (e.g., `250 try lunch` or `500 egp internet bill`).
- **Interactive Keyboards:** Send just an amount (`250`) to trigger inline currency and category buttons, alongside pinned quick-category reply keyboards.
- **AI Receipt OCR & Voice-to-Expense _(Pro)_:** Snap a photo of any receipt (powered by Gemini Vision API) or send a voice note to automatically extract, categorize, and split multiple expenses.
- **Magic Link Login:** Generate a single-use, 5-minute dashboard login URL directly from chat using `/login`.

### 💱 Multi-Currency & Historical FX Engine

- **Automated Rate Sync:** Fetches live rates for 160+ currencies every 6 hours via `open.er-api.com` and caches them with `USD` as the intermediary base.
- **Historical Snapshots:** Every expense stores its original amount/currency alongside its exact equivalent in `USD` and the user's `base_currency` at transaction time (with manual override support for custom street/exchange rates).
- **FX Impact Analytics:** Separates real spending increases from currency fluctuation effects in monthly charts.

### 🏢 Multi-Tenant SaaS Architecture

- **Strict Data Isolation:** Powered by Laravel **Global Scopes** across all financial models (`expenses`, `wallets`, `categories`, `budgets`).
- **Timezone-Aware Reporting:** Per-user timezone configuration ensures end-of-month transactions never bleed into the wrong monthly statement.
- **Multi-Wallet & FX Transfers:** Track cash, bank accounts, and e-wallets separately, and log currency exchanges as balance transfers with weighted-average rate calculation.
- **Smart Automation & Alerts:** Scheduled recurring bills, monthly burn-rate alerts at 75% budget usage, and Splitwise-style shared expense tracking.

### 📊 Reporting & Exports

- **Excel-Safe Arabic CSV Exports:** Generates streamed monthly/annual CSV reports prefixed with **UTF-8 BOM (`\xEF\xBB\xBF`)** so Arabic notes and categories render cleanly in Microsoft Excel.
- **PDF Statements & Auto-Backups:** Export formatted monthly PDF summaries and receive automated weekly CSV backups directly in Telegram.

---

## 🛠️ Tech Stack

- **Backend:** PHP 8.2+, Laravel 11
- **Database:** MySQL / MariaDB
- **Frontend:** Blade, Tailwind CSS, Alpine.js (Laravel Breeze)
- **Integrations:** Telegram Bot API (Webhooks & Queues), ExchangeRate API (`open.er-api.com`), Gemini Vision API
- **Hosting Ready:** Optimized for both lightweight shared/PaaS environments (e.g., Alwaysdata) and VPS deployments with Supervisor.

---

## 💬 Bot Commands

| Command          | Description                                                       |
| :--------------- | :---------------------------------------------------------------- |
| `/start <token>` | Link your Telegram account to your Sarfy web profile              |
| `/summary`       | View current month spending breakdown by currency & unified total |
| `/rates`         | Check live USD exchange rates against your active currencies      |
| `/export`        | Receive the current month's CSV report directly in chat           |
| `/login`         | Generate a temporary one-click Magic Link to open the dashboard   |

---

## 🚀 Local Installation

1. **Clone the repository:**
    ```bash
    git clone [https://github.com/mohamadsaid79/sarfy.git](https://github.com/mohamadsaid79/sarfy.git)
    cd sarfy
    ```

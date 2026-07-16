# Financial Accounting & Corporate Carbon

A web-based learning platform for **carbon and financial accounting**. Students learn the basics of double-entry bookkeeping and corporate carbon accounting through interactive games; instructors and students can build their own exercises.

## Features

- **Build Your World** — a sandbox mode where users create companies with their own account structures, book business transactions and track both financial figures and CO₂ (scope 1/2/3). Worlds can be single-player or **multiplayer**: members join via invite code and send invoices between their companies.
- **Test Your Knowledge** — guided exercises where students fill in balance sheets and profit-and-loss accounts, with automatic grading, stars and a **multiplayer leaderboard** for published assessments.
- **Custom challenges** — instructors and students create their own challenge sheets, share them via short codes and **import Excel templates**.
- **FAQ** — built-in FAQ, extensible by admins.
- User accounts with registration, password reset by e-mail, profile management and an admin area.

## Tech stack

- **PHP** (8.0+) — no framework, plain PHP with PDO
- **MySQL** / MariaDB
- **PHPMailer** — password-reset e-mails via SMTP
- **Materialize CSS** + vanilla JavaScript on the frontend

## Prerequisites

- PHP 8.0 or newer with the `pdo_mysql` extension
- MySQL 5.7+ or MariaDB 10.2+
- [Composer](https://getcomposer.org/) (for installing PHPMailer)
- Optional: XAMPP/WAMP as an all-in-one local stack

## Getting started

1. **Clone the repository**

   ```bash
   git clone <repository-url>
   cd <repository-folder>
   ```

2. **Install dependencies**

   ```bash
   composer install
   ```

3. **Create the configuration**

   Copy `config.example.php` to `config.local.php` and fill in your database (and optionally SMTP) credentials:

   ```bash
   cp config.example.php config.local.php
   ```

   `config.local.php` is gitignored and must never be committed. Alternatively, all settings can be provided via environment variables (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `SMTP_HOST`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM`, `SMTP_PORT`, `ADMIN_RESET_PIN`).

4. **Initialize the database**

   Create an empty database, then import the schema:

   ```bash
   mysql -u <user> -p <database> < schema.sql
   ```

5. **Run the app**

   With the PHP built-in server:

   ```bash
   php -S localhost:8000
   ```

   Or with XAMPP: place the project folder inside `htdocs/` and open `http://localhost/<folder>/`.

   Then register a user at `/register.php`. To make a user an admin, set `is_admin = 1` for that user in the `users` table.

## Notes

- Password-reset e-mails require valid SMTP settings in `config.local.php`; everything else works without them.
- The application auto-creates/migrates several tables at runtime, so an out-of-date database usually heals itself on first use.

## Security notice

This software was built as a university team project for **teaching purposes** and has **not undergone a professional security audit**. Run it only in trusted environments (e.g. a local setup or a university intranet), do not store sensitive personal data in it, and use it in production at your own risk.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

This project is licensed under the MIT License — see the [LICENSE](LICENSE) file for details.

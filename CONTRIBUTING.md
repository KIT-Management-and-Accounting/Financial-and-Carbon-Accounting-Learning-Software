# Contributing

Thanks for your interest in improving this project!

## Setup

1. Fork the repository and clone your fork.
2. Run `composer install`.
3. Copy `config.example.php` to `config.local.php` and enter your local
   database credentials (`config.local.php` is gitignored).
4. Import `schema.sql` into an empty MySQL database.
5. Run the app with `php -S localhost:8000` or XAMPP.

## Pull requests

- Create a feature branch from `main`.
- Keep changes focused; one topic per PR.
- Never commit credentials, `config.local.php`, or local dev helpers
  (`dev_login.php`, `local_dev_auth.php`).
- Open your pull request against the `main` branch with a short
  description of what changed and why.

## Reporting issues

Please include steps to reproduce, the expected behavior, and what
happened instead.

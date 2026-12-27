# Security Policy

## Before publishing or deploying

Install [Gitleaks](https://github.com/gitleaks/gitleaks/releases) and run `git config --local core.hooksPath .githooks` in each clone. The hook scans staged changes with redacted output. CI also scans history, audits dependencies, builds assets and runs the Laravel suite. npm findings of moderate severity or higher block CI. Review low-severity findings separately.

1. Serve only `public/` over HTTPS. Keep the checkout, uploads containing private data, database files and backups outside the web root.
2. Review `git diff --cached` and rebuilt assets in `public/build/`. Treat every `VITE_*` value as public. Keep npm credentials in your user configuration, since the project tracks `.npmrc`.
3. Run `composer audit --locked`, `npm audit` and `php artisan test`. Review dependency alerts before deploying and rebuild assets after frontend updates.
4. In GitHub, enable secret scanning, push protection and Dependabot alerts. Require pull request review on `main`. Verify these settings separately from the checkout.
5. Use a real mail transport in production. The log mailer writes sign-in codes to disk. Set `GTASK_ALLOW_REGISTRATION=false` for invite-only deployments.

## If a credential reaches Git

Revoke or rotate the exposed credential immediately, update deployments and review access logs. Identify affected commits, releases, build artifacts and forks. Coordinate any history cleanup with maintainers and verify the result from a fresh clone. Adding an ignore rule does not remove tracked content.

## Credential Management

- **Never commit `.env`, SQLite database files (`database/*.sqlite`), or API keys** (`APP_KEY`, `GOOGLE_CLIENT_SECRET`, `GSEND_API_KEY`, `GTASK_SEED_PASSWORD`) to the repository.
- Always configure production secrets through `.env` or your hosting platform's secret manager.
- Keep `APP_DEBUG=false` and `GTASK_DEMO_MODE=false` in production deployments.
- Set `SESSION_SECURE_COOKIE=true` when serving over HTTPS.

## Built-in Security Controls

- All workspace and `/api/*` endpoints require authenticated active user sessions (`auth` + `active` middleware).
- Role-based access control is enforced server-side on every endpoint via `App\Services\RbacService`.
- Non-Google sign-ups, logins, and password resets require 6-digit Email OTP verification (`Hash::make` stored hashes, 10-minute TTL, 5 max attempts, 30-second resend cooldown).
- Authentication and API endpoints are protected by rate limiters (`throttle:auth` and `throttle:api`).
- Task descriptions submitted from the rich text editor are sanitized server-side via `App\Services\HtmlSanitizer`.
- Global security headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`) are applied to all HTTP responses.

## Reporting a Vulnerability

Use [GitHub private vulnerability reporting](https://github.com/glofora/gtask/security/advisories/new) to send maintainers reproduction steps and affected versions. Keep credentials, personal data and exploit details out of public issues.

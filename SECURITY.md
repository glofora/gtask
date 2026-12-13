# Security Policy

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

If you discover a security vulnerability, please do not open a public issue with exploit details. Contact the repository maintainers privately with reproduction steps so a fix can be prepared and released promptly.

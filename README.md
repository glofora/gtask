# gTask — Multi-Workspace Kanban & RBAC Task Suite

**gTask** is a production-ready, multi-workspace Kanban, Schedule & Calendar, and Role-Based Access Control (RBAC) task management application built with **Laravel 13**, **Tailwind CSS v4**, **Alpine.js**, and **Quill**.

[Open gTask](https://task.glofora.com/)

## Screenshots

The screenshots show a sample product launch workspace with fictional tasks and team members.

### Kanban board

![gTask Kanban board with Backlog, In progress, In review, and Done columns](docs/screenshots/kanban-board.webp)

### Schedule and calendar

![gTask monthly calendar with task deadlines and the selected day's tasks](docs/screenshots/schedule-calendar.webp)

### Task details

![An open gTask card with priority, due date, assignees, a rich-text brief, and a checklist](docs/screenshots/task-details.webp)

---

## Features

- **Multi-Workspace Kanban Boards**
  - Create and configure isolated workspaces with custom theme accents (`Emerald`, `Indigo`, `Violet`, `Sky`, `Amber`, `Rose`) and assigned team members.
  - Drag-and-drop cards across lists or use the quick-move list selector on each card.
  - Filter by search query (`title`, `description`, `tags`, `@users`), priority (`High`, `Medium`, `Low`), or member avatar.
- **Rich Text Task Descriptions (XSS-Sanitized)**
  - Integrated **Quill** rich text editor (`headings`, `bold/italic/underline/strike`, ordered & bullet lists, blockquotes, code blocks, links) in the card modal.
  - Server-side HTML allowlist sanitization via `App\Services\HtmlSanitizer` before persisting or importing cards.
  - Checklists with live completion percentage bars and threaded discussion comments.
- **Schedule & Calendar Views**
  - **Month Grid** and **Agenda** views scoped to either the **Current Workspace** or **All Workspaces**.
  - **Selected Date** inspector and **Unscheduled Tasks** panel.
- **4-Tier Role-Based Access Control (RBAC)**
  - **Super Admin (`admin`)**: Full control over workspaces, role assignments, lists, cards, account activation, and JSON backup import.
  - **Manager (`manager`)**: Create/edit workspaces, manage lists, create/edit/move/delete cards, assign members, invite non-admins, and edit non-admin roles.
  - **Member (`member`)**: Create/edit/move cards, manage checklists, and post discussion comments.
  - **Viewer (`viewer`)**: Read-only board & calendar access with ability to post review comments.
- **Authentication, Google OAuth & Mandatory Email OTP**
  - **Google Sign Up / Sign In** (`laravel/socialite`): Verified Google accounts sign in directly and automatically link to invited workspace accounts by email.
  - **Email + Password Sign Up & Login**: Non-Google authentication requires a **6-digit Email OTP** verification step (10-minute TTL, 5 max attempts, 30-second resend cooldown).
  - **Forgot Password**: Self-service password recovery via 6-digit Email OTP.
- **gSend Mail Transport (`glofora/gsend-transport`)**
  - Dispatches OTP verification codes, password reset OTPs, and team invitation emails through Laravel's native `Mail::to()->send()` using the `gsend` mail driver.
- **Data Portability & Theme Support**
  - Export full workspace snapshots (`gtask-backup-YYYY-MM-DD.json`) and restore backups as Super Admin.
  - Built-in Light / Dark theme toggle.

---

## Tech Stack

- **Backend:** PHP 8.3+, Laravel 13, Laravel Socialite (`^5.33`), gSend Transport (`glofora/gsend-transport`)
- **Frontend:** Vite 8, Tailwind CSS v4, Alpine.js, Quill
- **Database:** SQLite (default) — compatible with MySQL / PostgreSQL

---

## Quick Start

### 1. Clone & Install Dependencies

```bash
git clone <your-repository-url> gtask
cd gtask
composer install
npm install
```

### 2. Configure Environment (`.env`)

All credentials and sensitive settings are managed via `.env` (never commit `.env` to version control).

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` and fill in your credentials (see [Environment Variables](#environment-variables) below).

### 3. Database Migration & Build

```bash
# For SQLite (default):
touch database/database.sqlite

# Run migrations
php artisan migrate

# Optional: Seed demo workspaces & sample team (requires GTASK_SEED_PASSWORD in .env)
php artisan db:seed

# Build production frontend assets
npm run build
```

### 4. Start Local Server

```bash
php artisan serve
```

Open `http://127.0.0.1:8000` (or `http://localhost:8000`).

---

## Environment Variables

| Variable | Description | Example / Default |
| --- | --- | --- |
| `APP_NAME` | Application display name | `gTask` |
| `APP_ENV` | Environment (`local`, `production`) | `production` |
| `APP_DEBUG` | Debug mode (`false` in production) | `false` |
| `APP_URL` | Canonical application URL | `https://your-domain.com` |
| `DB_CONNECTION` | Database driver (`sqlite`, `mysql`, `pgsql`) | `sqlite` |
| `MAIL_MAILER` | Mail driver (`gsend`, `smtp`, `log`) | `gsend` |
| `GSEND_API_KEY` | Bearer API key from gSend | `gsend_...` |
| `GSEND_ENDPOINT` | gSend REST endpoint | `https://gsend.glofora.com/api/v1/send-mail` |
| `GSEND_FROM_NAME` | Sender display name | `${APP_NAME}` |
| `MAIL_FROM_ADDRESS` | Fallback sender address | `noreply@yourdomain.com` |
| `GOOGLE_CLIENT_ID` | Google Cloud OAuth 2.0 Web Client ID | `...apps.googleusercontent.com` |
| `GOOGLE_CLIENT_SECRET` | Google Cloud OAuth 2.0 Web Client Secret | `GOCSPX-...` |
| `GOOGLE_REDIRECT_URI` | Google OAuth callback URL | `${APP_URL}/auth/google/callback` |
| `GTASK_DEMO_MODE` | Enable demo reset & non-admin role preview (`false` in prod) | `false` |
| `GTASK_ALLOW_REGISTRATION` | Allow public self-service sign-ups (`false` for invite-only) | `true` |
| `GTASK_DEFAULT_SIGNUP_ROLE` | Default role for self-signups (`member` or `viewer`) | `member` |
| `GTASK_SEED_ADMIN_EMAIL` | Admin email used by `DemoDataSeeder` | `admin@yourdomain.com` |
| `GTASK_SEED_PASSWORD` | Password used by `DemoDataSeeder` (never hardcoded) | *(set in `.env`)* |

---

## Google OAuth Setup

1. Open [Google Cloud Console → Credentials](https://console.cloud.google.com/apis/credentials).
2. Configure the **OAuth consent screen** (External or Internal) and add test users if in Testing mode.
3. Create an **OAuth 2.0 Client ID** of type **Web application**.
4. Add **Authorized JavaScript origins** (e.g., `http://localhost:8000`, `http://127.0.0.1:8000`, or `https://your-domain.com`).
5. Add **Authorized redirect URIs**:
   - `http://localhost:8000/auth/google/callback`
   - `http://127.0.0.1:8000/auth/google/callback`
   - `https://your-domain.com/auth/google/callback`
6. Set `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, and `GOOGLE_REDIRECT_URI` in `.env`.

---

## gSend Mailer Setup

1. Create an API key at [gSend Documentation](https://gsend.glofora.com/#documentation).
2. Set `MAIL_MAILER=gsend` and `GSEND_API_KEY=<your-api-key>` in `.env`.
3. Run `php artisan config:clear` after updating `.env`.

---

## RBAC Permissions Summary

| Capability | Super Admin | Manager | Member | Viewer |
| --- | :---: | :---: | :---: | :---: |
| Create / Edit Workspaces | Yes | Yes | No | No |
| Delete Workspaces | Yes | No | No | No |
| Manage Board Lists | Yes | Yes | No | No |
| Create / Edit / Move Cards | Yes | Yes | Yes | No |
| Delete Cards | Yes | Yes | No | No |
| Assign Card Members | Yes | Yes | No | No |
| Manage Checklists | Yes | Yes | Yes | No |
| Post Review Comments | Yes | Yes | Yes | Yes |
| Invite & Manage Non-Admin Roles | Yes | Yes | No | No |
| Manage Admin Roles & Account Status | Yes | No | No | No |
| Import JSON Backups | Yes | No | No | No |

---

## Running Tests

```bash
php artisan test
```

The test suite covers RBAC authorization across all 4 roles, Google OAuth sign-up/sign-in, Email + Password OTP verification, Forgot Password OTP recovery, gSend mailer registration, HTML sanitization, and JSON backup export/import.

---

## Contributing & Security

- See [CONTRIBUTING.md](CONTRIBUTING.md) for development guidelines.
- See [SECURITY.md](SECURITY.md) for reporting security vulnerabilities and credential practices.
- Licensed under the [MIT License](LICENSE).

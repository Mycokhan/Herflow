# HERFLOW

HERFLOW is a PHP/MySQL menstrual-cycle tracking application. Its optional Python estimator is a local standard-library process, not a public HTTP service. Only a user's own dates are sent to it; no name, account ID, symptoms, or notes are included.

## Requirements

- PHP 8.1 or newer with PDO MySQL enabled.
- MySQL 8.0 or newer.
- Python 3.10 or newer for the Python estimator. If Python cannot be started, the PHP statistical fallback is used.
- Apache must allow the project `.htaccess` rules, or the web server must be configured equivalently to deny access to migration/test/source files.

## Configuration

Set these variables in the web server's environment; do not put credentials in PHP source:

- `HERFLOW_DB_HOST` (optional; defaults to `localhost`)
- `HERFLOW_DB_NAME` (optional; defaults to `herflow_db`)
- `HERFLOW_DB_USER` (required)
- `HERFLOW_DB_PASSWORD` (required)
- `HERFLOW_RATE_LIMIT_KEY` (recommended; generate a random secret of at least 32 bytes)
- `HERFLOW_PYTHON_COMMAND` (optional; defaults to `python`)
- `HERFLOW_AI_URL` (optional; defaults to `http://127.0.0.1:5000`)
- `HERFLOW_AI_BRIDGE_SECRET` (required for the integrated HERFLOW AI page; use the same random secret in both projects)

For local development, PHP reads optional HERFLOW AI settings from
`../.herflow-main.env` relative to the PHP project root, outside the served
document root. Operating-system environment variables take precedence. The AI
project reads its settings from its own `.env` file. Keep both files out of
version control.

Set real secrets through the operating system or hosting platform's secret
manager. Do not put credentials in PHP source or committed files. HTTPS is
required in production for session cookies and for non-loopback AI services.

## Database migration

The existing database tables and columns were inspected. The additive migration creates only the tables needed for announcements, general settings, and login throttling, plus repeatably adds query indexes. It does not drop tables, rewrite records, or change existing user data.

Back up the database before applying schema changes. From a MySQL client with permission to create tables and indexes, execute `migrations/001_announcements_and_settings.sql` against `herflow_db`. The script starts with `USE herflow_db`; change that line and the explicit schema names if your database has a different name. The script is designed to be repeatable.

The workspace database browser allowed schema inspection but did not persist DDL changes. Therefore the migration file must be run through MySQL Workbench, the MySQL command-line client, or the hosting provider's migration facility before using new announcements/settings or database-backed login throttling.

## Run locally

The following command is for the current recovery worktree, where the normal
root `index.php` is unavailable. It uses the ignored, development-only router
and recovered page:

```powershell
php -S localhost:8000 -t . dev_router.php
```

Open `http://localhost:8000`. The router and recovered page are local-only and
are not a production or clean-checkout replacement for `index.php`. Do not use
PHP's built-in server in production.

The cycle estimator in `prediction_engine.py` is started by PHP as a local
subprocess for prediction requests; it does not run as a network service and
needs no third-party packages. Set `HERFLOW_PYTHON_COMMAND` if Python is not
available as `python`.

### HERFLOW AI integration

The authenticated `herflow_ai.php` page embeds the separate HERFLOW AI Flask
service. Start it in a second terminal from the HERFLOW AI project root, using
the same `HERFLOW_AI_BRIDGE_SECRET` configured for PHP and the exact browser
origin used to open HERFLOW:

```powershell
$env:HERFLOW_AI_HOST = "127.0.0.1"
$env:HERFLOW_MAIN_ORIGIN = "http://localhost:8000"
.\venv\Scripts\python.exe -m pip install -r requirements.txt
.\venv\Scripts\python.exe app.py
```

Set the bridge secret through the environment or a secret manager in both
services; do not put its value in this command or in `.env` files that could be
committed. For development, `HERFLOW_AI_URL` may use `localhost`, `127.0.0.1`,
or `[::1]` over HTTP. Non-loopback AI URLs must use HTTPS. Use one canonical
browser hostname (`localhost` or `127.0.0.1`) for `HERFLOW_MAIN_ORIGIN`, and
keep its scheme and port aligned with the URL in the browser. The bridge issues
short-lived tokens only to authenticated PHP sessions. Embedded chat history
is kept in memory rather than shared browser storage. The standalone Flask root
page remains independently available.

## Testing

Run the dependency-free tests from the project directory:

```powershell
python -m unittest discover -s tests -v
php tests\php_prediction_test.php
php tests\php_prediction_integration_test.php
php tests\php_security_test.php
php tests\php_validation_test.php
php tests\php_logout_test.php
php tests\php_admin_auth_test.php
php tests\php_ai_auth_test.php
php tests\php_env_loading_test.php
```

## Current limitations

- Password reset email is not enabled because no email-delivery provider or credentials are configured. Users can change their password after signing in.
- Reminders are in-app only. No SMS, push, or email provider is configured.
- Ovulation/fertile-window dates are calendar estimates and are withheld when history is limited or cycle intervals vary beyond the estimator's rule. No dates are guaranteed safe or medically validated.
- The estimator uses a robust median baseline. The repository has no labeled outcome data for training or validating a machine-learning model, so ML is intentionally not used.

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

In PowerShell, environment variables can be set for a local development process with:

```powershell
$env:HERFLOW_DB_HOST = "localhost"
$env:HERFLOW_DB_NAME = "herflow_db"
$env:HERFLOW_DB_USER = "your_database_user"
$env:HERFLOW_DB_PASSWORD = "your_database_password"
$env:HERFLOW_RATE_LIMIT_KEY = "a-long-random-secret"
$env:HERFLOW_PYTHON_COMMAND = "python"
```

Set real secrets using the hosting platform's secret/environment-variable manager. Do not copy example values into a committed file. HTTPS is required in production so session cookies receive the `Secure` attribute.

## Database migration

The existing database tables and columns were inspected. The additive migration creates only the tables needed for announcements, general settings, and login throttling, plus repeatably adds query indexes. It does not drop tables, rewrite records, or change existing user data.

Back up the database before applying schema changes. From a MySQL client with permission to create tables and indexes, execute `migrations/001_announcements_and_settings.sql` against `herflow_db`. The script starts with `USE herflow_db`; change that line and the explicit schema names if your database has a different name. The script is designed to be repeatable.

The workspace database browser allowed schema inspection but did not persist DDL changes. Therefore the migration file must be run through MySQL Workbench, the MySQL command-line client, or the hosting provider's migration facility before using new announcements/settings or database-backed login throttling.

## Run locally

After setting the environment variables and applying the migration:

```powershell
php -S 127.0.0.1:8000 -t .
```

Open `http://127.0.0.1:8000`. Do not use PHP's development server in production.

The Python component is started locally by PHP for each prediction request. It exposes no network port and requires no third-party packages. Set `HERFLOW_PYTHON_COMMAND` if the Python executable is not named `python` on the server.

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
```

For database integration tests, configure the database variables and run:

```powershell
php tests\database_integration.php
```

The database test inserts uniquely named synthetic users and records inside a transaction, then rolls the transaction back. It does not read or alter existing user records.

## Current limitations

- Password reset email is not enabled because no email-delivery provider or credentials are configured. Users can change their password after signing in.
- Reminders are in-app only. No SMS, push, or email provider is configured.
- Ovulation/fertile-window dates are calendar estimates and are withheld when history is limited or cycle intervals vary beyond the estimator's rule. No dates are guaranteed safe or medically validated.
- The estimator uses a robust median baseline. The repository has no labeled outcome data for training or validating a machine-learning model, so ML is intentionally not used.

# Diaz Novi Portfolio

## Netlify deployment

Netlify serves the static frontend from `public/` and runs the API from `netlify/functions/`. The original PHP pages remain in the repository for local XAMPP use; Netlify does not execute them.

1. Import the repository into Netlify with the repository root as the base directory. `netlify.toml` configures the build command and publish directory.
2. In the TiDB Cloud console, use the existing `resume` database and import `resume.sql` if its tables are not already present. The script drops and recreates the tables, so run it only against an empty database or after backing up data.
3. In **Netlify Project configuration → Environment variables**, add the TiDB connection variables below. Set their scope to **Functions** (or all scopes):

   | Name | Value |
   | --- | --- |
   | `TIDB_HOST` | TiDB cluster hostname |
   | `TIDB_PORT` | TiDB cluster port (usually `4000`) |
   | `TIDB_USER` | TiDB username |
   | `TIDB_PASSWORD` | TiDB password |
   | `TIDB_DATABASE` | `resume` |
   | `ADMIN_USER` | A username for `/admin.html` |
   | `ADMIN_PASSWORD` | A strong, unique password for `/admin.html` |

   The function also accepts `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, and `DB_NAME`. TiDB connections use TLS 1.2 or newer. Do not commit credentials or paste them into chat.
4. Deploy the site. The profile image upload is stored in Netlify Blobs; no database or filesystem upload directory is needed for new uploads.
5. Visit `/` for the portfolio and `/admin.html` to sign in and manage content.

`npm run build` copies the shared stylesheet and existing images into the static publish directory. `npm test` checks the API's configuration and admin-access guards.

## Local XAMPP

The original `index.php` and `admin.php` remain available for local XAMPP development, using the `resume` database on `localhost`.

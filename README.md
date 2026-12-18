# Diaz Novi Portfolio

## Deploy on Vercel

This project uses PHP and MySQL. The root `Dockerfile` runs it with FrankenPHP on Vercel; the container configuration is included in this repository.

1. Create a hosted MySQL database that accepts connections from your Vercel deployment.
2. Import `resume.sql` into the empty database. It drops and recreates the portfolio tables, so do not import it into a database with data you need to keep. If your provider does not allow `CREATE DATABASE` or `USE`, remove those first two SQL statements before importing.
3. In Vercel, open **Project Settings → Environment Variables** and add:

   | Name | Value |
   | --- | --- |
   | `DB_HOST` | Database hostname from your provider |
   | `DB_PORT` | Database port (usually `3306`) |
   | `DB_NAME` | Database name |
   | `DB_USER` | Database username |
   | `DB_PASSWORD` | Database password |
   | `ADMIN_USER` | Username for `/admin.php` |
   | `ADMIN_PASSWORD` | A strong, unique password for `/admin.php` |

   Add these to the **Production** environment (and Preview if needed), then redeploy. Keep the database credentials private; do not put them in Git.
4. If Vercel does not detect the `Dockerfile` automatically, set the project's Framework Preset to **Container**. The Caddyfile listens on port 80 by default.
5. Visit the production domain. The portfolio should load from `/`; `/admin.php` asks for the admin credentials using the browser's sign-in prompt.

For local XAMPP use, the database settings still default to `localhost`, database `resume`, user `root`, and an empty password.

### Upload storage

The existing profile images are included in the container. New images uploaded through the admin page are written to the container filesystem, which Vercel does not guarantee to persist across instances or deployments. Configure durable object storage (for example Vercel Blob) before relying on profile-image uploads in production.

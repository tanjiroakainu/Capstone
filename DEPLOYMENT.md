# Render deployment

The PHP runtime stores records in `data/store.json`; the MySQL schema in `database/` is not used by the application. This service builds from the root `Dockerfile` and uses Render's Docker runtime.

## Deploy

1. Create a Render Web Service from the GitHub repository and select **Docker** as the runtime. Keep the Dockerfile path set to `./Dockerfile`.
2. The image defaults to `APP_ENV=demo`, so no admin environment variables are required for the shared demo setup. The first startup seeds the demo accounts and fictional farm records with the password `password`.
3. Set the health check path to `/health.php`.
4. Deploy the service and open its `onrender.com` URL.

Render supplies `PORT` automatically. The entrypoint configures Apache to listen on that port; do not set `PORT` yourself.

The shared demo accounts are intended only for demonstrations: anyone can use the Administrator demo account and modify or delete records. Do not enter real farm or customer data while demo mode is enabled. To run in production mode instead, set `APP_ENV=production` and configure `ADMIN_NAME`, `ADMIN_USERNAME`, `ADMIN_EMAIL`, and a unique `ADMIN_PASSWORD` of at least 12 characters before first startup.

## Data persistence

The application writes records and local backups under `/var/www/html/data`. Render services use an ephemeral filesystem by default. Free web services do not support persistent disks, and their local files are lost when the service restarts, redeploys, or spins down. Free instances are suitable for testing, not production farm records.

For persistent local-file storage, use a paid Render web service and attach a persistent disk mounted at `/var/www/html/data` before the first start. Keep the service to one instance; this JSON-file data store is not designed for multiple instances or concurrent database access.

## Run locally with Docker

```powershell
docker build -t capstonesystem .
docker volume create capstonesystem-data
docker run --rm -p 8080:8080 `
  -v capstonesystem-data:/var/www/html/data `
  capstonesystem
```

Open `http://localhost:8080` and choose one of the shared demo accounts.

## Existing data and database note

The Docker image intentionally excludes the local `data/store.json`, backups, SQL scripts, and `.env` files. This avoids shipping local records and credentials. To migrate existing farm records, export and review them before placing the data file on the persistent disk; remove demo accounts and change any default credentials first.

The SQL file is not used by this version of the PHP runtime. The JSON file and a single attached disk suit a single running service; using multiple instances or requiring database-level concurrent writes needs a separate migration of the PHP data layer to a managed database.

# Railway deployment

The application currently stores its runtime records in `data/store.json`; the MySQL schema in `database/` is not used by the PHP runtime. This Docker deployment keeps the existing JSON storage model and needs a Railway volume for persistence.

## Deploy

1. Push this project to a Git provider and create a Railway service from the repository. Railway detects the root `Dockerfile`.
2. Before the first deployment, add a Railway volume to the service with mount path `/var/www/html/data`.
3. Add these service variables before the first start:
   - `ADMIN_NAME`: initial administrator's display name
   - `ADMIN_USERNAME`: initial administrator's login name
   - `ADMIN_EMAIL`: initial administrator's email
   - `ADMIN_PASSWORD`: unique password of at least 12 characters
4. Set the service healthcheck path to `/health.php`.
5. Deploy, then generate a Railway domain. The container listens on Railway's injected `PORT` (and defaults to `8080` for local Docker use).

On a new, empty volume, startup creates an empty data store with only the administrator configured above. Create the remaining employee accounts through the application's role-management screen. Production mode hides the demo quick-access buttons. The initial administrator variables are only used when the data file does not exist; changing them later does not change an existing account.

Attach the volume before the first deployment. Without it, writes are stored only in the container and can be lost when Railway replaces that container. Keep the volume attached to this service; the app's local backup feature also writes under this volume.

## Run locally with Docker

```powershell
docker build -t capstonesystem .
docker volume create capstonesystem-data
docker run --rm -p 8080:8080 `
  -e ADMIN_NAME="System Administrator" `
  -e ADMIN_USERNAME="farmadmin" `
  -e ADMIN_EMAIL="admin@example.com" `
  -e ADMIN_PASSWORD="use-a-unique-password-of-at-least-12-characters" `
  -v capstonesystem-data:/var/www/html/data `
  capstonesystem
```

Open `http://localhost:8080`. Use an actual unique password and email instead of the example values.

## Existing data and database note

The container intentionally does not copy the local `data/store.json` or SQL scripts into the image. This avoids shipping demo login accounts and keeps local data out of deployment builds. If existing farm records must be migrated, export and review them before placing the data file on the Railway volume; remove demo accounts and change any default credentials first.

Railway's MySQL/PostgreSQL services are not used by this version of the application. The JSON file and a single attached volume are suitable for a single running service; using multiple replicas or requiring database-level concurrent writes needs a separate migration of the PHP data layer to a managed database.

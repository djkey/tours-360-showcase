# Dev Environment (3D Tours)

Requires Docker Desktop: https://www.docker.com/products/docker-desktop/

## Start

```powershell
cd docker-start
docker compose up -d
```

## Links

- WordPress: http://localhost:8090
- WP Admin: http://localhost:8090/wp-admin
- 3D Tours admin: http://localhost:8090/wp-admin/admin.php?page=t360-groups
- Adminer: http://localhost:8091

## Upload Notes

- One room can contain many panoramas (1..N).
- Docker dev PHP limit for files in one request: `max_file_uploads=50`.

## Commands

```powershell
# Stop
docker compose stop

# Restart
docker compose restart

# Live logs (WordPress)
docker compose logs -f wordpress

# Stop + remove containers
docker compose down
```

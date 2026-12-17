# php-sample

Three-service PHP demo: a "Cricket Legends" website with search and filters.

| Service  | Visibility | Port | Config |
|----------|-----------|------|--------|
| frontend | public    | 8081 (container 8080) | `API_URL` → api |
| api      | private   | 4000 | `DATABASE_URL` → db |
| db       | private   | 5432 | `postgres:17-alpine` |

## Run

```
docker compose up --build
```

Open http://localhost:8081.

The API exposes `GET /players` (optional `q`, `role`, `country`), `GET /players/{id}`, `GET /filters`, `GET /stats` and `GET /health`. It creates and seeds the `players` table on first connection.
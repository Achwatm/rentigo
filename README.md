# Rentigo API

Symfony 7.2 REST API with JWT authentication and role-based access control.

## Requirements

- Docker & Docker Compose

## Setup

```bash
cp .env.dist .env           # create env file from template (never committed)
touch .env.local            # local secret overrides
# Edit .env.local: set JWT_PASSPHRASE, POSTGRES_PASSWORD, APP_SECRET
make up                     # build and start containers
make migrate                # run database migrations
make jwt-keys               # generate JWT keypair (run once)
```

## JWT Authentication

### Generate keys

```bash
make jwt-keys
```

This runs `lexik:jwt:generate-keypair` inside the container and writes
`config/jwt/private.pem` and `config/jwt/public.pem` (both git-ignored).
`JWT_PASSPHRASE` must be set in `.env.local` — never committed.

### Obtain a token

```bash
curl -s -X POST http://localhost:8090/api/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"admin@example.com","password":"secret"}' \
  | jq .token
```

Response:

```json
{ "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9..." }
```

Tokens are valid for **1 hour**.

### Use a token

```bash
TOKEN="eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9..."

curl -s http://localhost:8090/api/me \
  -H "Authorization: Bearer $TOKEN"
```

## API Endpoints

| Method | Path                          | Role required     | Description                            |
| ------ | ----------------------------- | ----------------- | -------------------------------------- |
| POST   | `/api/login`                  | public            | Obtain JWT token                       |
| POST   | `/api/register`               | public            | Register a new user (always ROLE_USER) |
| GET    | `/api/me`                     | any authenticated | Current user profile                   |
| GET    | `/api/employee/me`            | ROLE_EMPLOYEE     | Employee profile with supervisor       |
| GET    | `/api/manager/employees`      | ROLE_MANAGER      | List own employees                     |
| POST   | `/api/manager/employees`      | ROLE_MANAGER      | Create employee                        |
| GET    | `/api/manager/employees/{id}` | ROLE_MANAGER      | Get own employee                       |
| PATCH  | `/api/manager/employees/{id}` | ROLE_MANAGER      | Update own employee                    |
| POST   | `/api/admin/managers`         | ROLE_ADMIN        | Create manager                         |
| GET    | `/api/doc`                    | public            | Swagger UI                             |
| GET    | `/api/doc.json`               | public            | OpenAPI spec                           |

## Role hierarchy

```
ROLE_ADMIN > ROLE_MANAGER > ROLE_EMPLOYEE > ROLE_USER
```

## Create the first admin

```bash
docker compose exec php php bin/console app:create-admin \
  --email=admin@example.com \
  --password=secret
```

Only one admin can exist. The command fails if one is already present.

## Development

```bash
make test       # run test suite
make phpstan    # static analysis (level 6)
make sh         # shell inside php container
```

## Deploy to Render

Render does not run docker compose, so production uses a single-container image
(`docker/prod/Dockerfile`, Apache + mod_php) defined in `render.yaml`.
The database is hosted on Supabase.

1. Push the repository to GitHub.
2. In Supabase: **Connect → Session pooler** and copy the URI. Use the session
   pooler (port 5432): the direct connection is IPv6-only, which Render cannot
   reach, and the transaction pooler (6543) breaks prepared statements.
   URL-encode special characters in the password and append `?sslmode=require`:
   ```
   postgresql://postgres.<ref>:<password>@aws-0-<region>.pooler.supabase.com:5432/postgres?sslmode=require
   ```
3. In Render: **New → Blueprint**, select the repository. When prompted, set
   `DATABASE_URL` (above), `JWT_PASSPHRASE`, `JWT_PRIVATE_KEY_BASE64`,
   `JWT_PUBLIC_KEY_BASE64` and `CORS_ALLOW_ORIGIN`
   (e.g. `^https://your-frontend\.example$`).
4. Generate a keypair locally with that passphrase and base64-encode it:
   ```bash
   openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:4096 \
     -aes256 -pass pass:YOUR_PASSPHRASE -out jwt_private.pem
   openssl pkey -in jwt_private.pem -passin pass:YOUR_PASSPHRASE -pubout -out jwt_public.pem
   base64 -i jwt_private.pem | tr -d '\n' | pbcopy   # paste as JWT_PRIVATE_KEY_BASE64
   base64 -i jwt_public.pem  | tr -d '\n' | pbcopy   # paste as JWT_PUBLIC_KEY_BASE64
   rm jwt_private.pem jwt_public.pem
   ```
   On startup the container writes them to `config/jwt/` and verifies the
   keypair against `JWT_PASSPHRASE`; the deploy fails with a clear message if
   anything is wrong.
5. Deploy. Migrations run automatically on container start.

Uploaded equipment images are stored on the container filesystem, which Render
resets on every deploy/restart unless a persistent disk (paid plans) is mounted
at `/var/www/public/equipment`.

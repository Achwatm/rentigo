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

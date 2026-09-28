.PHONY: up down sh migrate test phpstan jwt-keys

up:
	docker compose up -d --build

down:
	docker compose down

sh:
	docker compose exec php sh

migrate:
	docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction

test:
	docker compose exec php php bin/console doctrine:database:create --env=test --if-not-exists --no-interaction
	docker compose exec php php bin/console doctrine:migrations:migrate --env=test --no-interaction
	docker compose exec php php vendor/bin/phpunit

phpstan:
	docker compose exec php php bin/console cache:warmup --env=test --no-interaction
	docker compose exec php php vendor/bin/phpstan analyse --memory-limit=256M

jwt-keys:
	docker compose exec php php bin/console lexik:jwt:generate-keypair --overwrite --no-interaction

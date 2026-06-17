.PHONY: run test setup docker-up docker-test docker-setup

run:
	./scripts/run.sh

test:
	./scripts/test.sh

setup:
	composer install --no-interaction
	@test -f .env || cp .env.example .env
	php artisan key:generate --no-interaction
	php artisan migrate --force
	php artisan db:seed --force

docker-up:
	docker compose up --build -d

docker-setup:
	docker compose exec app php artisan key:generate --no-interaction || true
	docker compose exec app php artisan migrate --force
	docker compose exec app php artisan db:seed --force

docker-test:
	docker compose run --rm --no-deps app sh scripts/test-docker.sh

.PHONY: up down logs reset test dev image
up:       ## sobe MySQL + app em containers (http://localhost:8080)
	docker compose up --build -d
down:
	docker compose down
logs:
	docker compose logs -f app
reset:    ## apaga o banco local e recomeça
	docker compose down -v
test:     ## testes (precisa de MySQL; usa o banco alterarad_test)
	DB_NAME=alterarad_test php tests/run.php
dev:      ## sem container: servidor embutido do PHP (precisa de .env e MySQL)
	php bin/migrate.php && php -S 127.0.0.1:8080 -t public public/router.php
image:
	docker build -t alterarad:latest .

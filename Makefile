.PHONY: help install api dam web dash test test-api test-dam build demo-seed

help:
	@echo "Targets:"
	@echo "  make install     Install PHP/JS/Python dependencies"
	@echo "  make api         Run Mini-PIM API on :8080"
	@echo "  make dam         Run DAM service on :8090"
	@echo "  make web         Run Mini-PIM web on Vite"
	@echo "  make dash        Run orchestration dashboard on Vite"
	@echo "  make test        Run API + DAM tests"
	@echo "  make build       Build both frontends"
	@echo "  make demo-seed   Reset schema + load fixtures"

install:
	cd apps/mini-pim-api && composer config audit.block-insecure false && composer install
	cd apps/mini-pim-web && npm ci
	cd apps/orchestration-dashboard && npm ci
	python3 -m pip install -r apps/dam-service/requirements.txt

demo-seed:
	cd apps/mini-pim-api && php bin/console doctrine:schema:update --force && php bin/console doctrine:fixtures:load --no-interaction

api:
	cd apps/mini-pim-api && php -S 127.0.0.1:8080 -t public

dam:
	cd apps/dam-service && uvicorn app.main:app --reload --port 8090

web:
	cd apps/mini-pim-web && VITE_PIM_API_URL=http://127.0.0.1:8080 npm run dev -- --port 5173

dash:
	cd apps/orchestration-dashboard && VITE_PIM_API_URL=http://127.0.0.1:8080 VITE_DAM_API_URL=http://127.0.0.1:8090 npm run dev -- --port 5174

test-api:
	cd apps/mini-pim-api && php bin/console doctrine:schema:update --force --env=test && php bin/phpunit

test-dam:
	cd apps/dam-service && pytest -q

test: test-api test-dam

build:
	cd apps/mini-pim-web && npm run build
	cd apps/orchestration-dashboard && npm run build

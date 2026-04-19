IMAGE    = monster-database-app
STACK    = monster-db
TAG      = $(shell git rev-parse --short HEAD)
CONTEXT ?= production

.PHONY: dev up down logs shell migrate seed build deploy smoke release-public release-public-diff

## Local dev
dev: up migrate
	@echo "Running at http://localhost:8000"

up:
	docker compose up -d

down:
	docker compose down

logs:
	docker compose logs -f app

shell:
	docker compose exec app bash

migrate:
	docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction

seed:
	docker compose exec app php bin/console app:seed-monsters

## Tests / validation
smoke:
	./scripts/smoke-test.sh

## Production (runs against remote Docker via context; override CONTEXT env var)
build:
	docker --context $(CONTEXT) build -t $(IMAGE):$(TAG) -t $(IMAGE):latest .

deploy: build
	docker --context $(CONTEXT) stack deploy -c compose.production.yaml $(STACK)
	docker --context $(CONTEXT) service update --image $(IMAGE):$(TAG) $(STACK)_app
	@echo "Waiting for container to be ready..."
	@sleep 10
	docker --context $(CONTEXT) exec $$(docker --context $(CONTEXT) ps -q -f name=$(STACK)_app -f status=running | head -1) php bin/console doctrine:migrations:migrate --no-interaction

## Publish a clean squashed release of `main` to GitHub (`public-release` remote).
## Each run creates ONE new commit on `main-public` with main's tree, parented
## to the previous public release - GitHub sees a tidy linear release history.
## Only files tracked on `main` are included (CLAUDE.md and other untracked
## files are ignored automatically). Requires `main` to be committed.
## Usage: make release-public MSG="rename to your release summary"
DEV_BRANCH    = main
PUBLIC_BRANCH = main-public
PUBLIC_REMOTE = public-release
MSG          ?= stable snapshot

release-public-diff:
	@echo "Files changed since last public release:"
	@git diff --stat $(PUBLIC_BRANCH)..$(DEV_BRANCH) -- . ':(exclude)CLAUDE.md' || true

release-public:
	@git rev-parse --verify $(DEV_BRANCH) >/dev/null || (echo "error: branch '$(DEV_BRANCH)' not found"; exit 1)
	@git rev-parse --verify $(PUBLIC_BRANCH) >/dev/null || (echo "error: branch '$(PUBLIC_BRANCH)' not found - create it first with: git update-ref refs/heads/$(PUBLIC_BRANCH) \$$(git commit-tree $(DEV_BRANCH)^{tree} -m 'Public release')"; exit 1)
	@MAIN_TREE=$$(git rev-parse $(DEV_BRANCH)^{tree}); \
	 PUB_TREE=$$(git rev-parse $(PUBLIC_BRANCH)^{tree}); \
	 if [ "$$MAIN_TREE" = "$$PUB_TREE" ]; then \
	   echo "No changes between $(DEV_BRANCH) and $(PUBLIC_BRANCH) - nothing to release."; \
	   exit 0; \
	 fi; \
	 PARENT=$$(git rev-parse $(PUBLIC_BRANCH)); \
	 NEW_COMMIT=$$(git commit-tree "$$MAIN_TREE" -p "$$PARENT" -m "Release $$(date +%Y-%m-%d): $(MSG)"); \
	 git update-ref refs/heads/$(PUBLIC_BRANCH) "$$NEW_COMMIT"; \
	 echo "Built $(PUBLIC_BRANCH) commit $$NEW_COMMIT"; \
	 echo "Pushing to $(PUBLIC_REMOTE)..."; \
	 git push $(PUBLIC_REMOTE) $(PUBLIC_BRANCH):main

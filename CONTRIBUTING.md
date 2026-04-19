# Contributing

Thanks for wanting to contribute! This project is small and pragmatic - here's
what you need to know.

## Reporting bugs

Open a GitHub issue with:

- What you did (ideally a minimal repro)
- What you expected
- What actually happened (error message, screenshot, or API response)

## Reporting security issues

Please do **not** open a public issue. Email the maintainer at
`r.hartl@gruenhorn.de` with the subject `[monster-database security]` and a
description of the issue. We'll respond within a few days.

## Development setup

```bash
git clone <your-fork> monster-database
cd monster-database
cp .env.dist .env
docker compose up -d
docker compose exec app composer install
docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction
```

Optionally seed with Lufia 2 data:

```bash
docker compose exec app php bin/console app:seed-monsters
```

## Pull requests

1. Fork, branch off `main`, keep PRs focused (one feature or fix each).
2. Match existing code style - the project follows a few rules strictly:
   - `declare(strict_types=1);` in every PHP file.
   - PHP 8.4 features welcome: constructor promotion, readonly, `match`, enums.
   - Controllers stay thin - business logic belongs in a service.
   - API input validation via `#[MapRequestPayload]` DTOs or the Validator
     component, never ad-hoc `json_decode` checks.
   - No inline styles in Twig or Stimulus - use CSS design tokens from
     `assets/styles/` (`:root` custom properties).
   - Migrations are immutable once committed - add a new one rather than
     editing an old one.
3. Run `./scripts/smoke-test.sh` before opening the PR - it validates all
   routes, upload validators, and meta constraints in ~30 seconds. Requires
   `docker compose up -d`. All 20 checks must pass.
4. Write a clear PR description: what changed, why, how to test.

## Known follow-up items

- **DTO migration:** API controllers currently read `$request->toArray()` directly instead
  of using Symfony's `#[MapRequestPayload]` with dedicated DTOs. Converting
  them would improve type-safety and make OpenAPI schema generation cleaner
  (schemas could live on the DTOs instead of in `nelmio_api_doc.yaml`). A good
  first contribution if you're familiar with Symfony's input validation layer.

## Code of conduct

Be kind. Assume good faith. If someone's code or feedback bothers you, ask a
clarifying question before reacting.

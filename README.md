# Monster Database

A tool for creating, managing, and sharing RPG monsters with [RPG Maker MZ](https://www.rpgmakerweb.com/) stats. Built for the [rpg.actor](https://rpg.actor/) game jam, but useful for any project that needs a structured monster database with sprites.

## What it does

- **Monster management** -- Create, edit, and browse monsters with all 18 RMMZ stat fields (HP, MP, ATK, DEF, MAT, MDF, AGI, LUK, etc.) plus metadata like gold drops, items, locations, and special attacks.
- **Sprite system** -- Upload battle sprites, dungeon sprites, and animated sprite sheets with configurable grid dimensions and named animations (idle, attack, death, etc.).
- **Sprite map splitter** -- Upload a sprite map PNG, configure the grid, see a real-time preview, and split it into individual sprite files. Download individually, as a zip, or contribute to the shared sprite pool.
- **Sprite pool** -- Share sprites with other users under CC0 or CC-BY 4.0 licenses. Pick pool sprites directly from the monster edit form. Attribution is tracked and included in API responses.
- **REST API** -- Full CRUD, search/filter, pagination, sprite upload/download, bulk export/import. Use it to feed monster data into your game at runtime.
- **Stat guidance** -- Tooltip hints on every stat field explain typical RMMZ ranges (e.g. "Slimes: 20-100 HP, Bosses: 5000-50000 HP") so you can balance monsters without guessing.

## Who it's for

- **Game jam participants** who need monsters for their RPG project and don't want to build a database from scratch
- **RPG Maker developers** who want a web-based monster editor with sprite management
- **Game designers** who want a shareable monster API that other tools and games can consume

## Quick start

Requires Docker.

```bash
git clone <repo-url> monster-database
cd monster-database
cp .env.dist .env
docker compose up -d
docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction
```

Open http://localhost:8000 -- you'll see an empty gallery. Create your first monster or use the sprite splitter at http://localhost:8000/tools/sprite-splitter.

## Usage

### Web UI

| Page | URL |
|---|---|
| Monster gallery | `/` |
| Create monster | `/monsters/new` |
| View monster | `/monsters/{id}` |
| Edit monster | `/monsters/{id}/edit` |
| Sprite map splitter | `/tools/sprite-splitter` |

### API

The current stable API is mounted at `/api/v2/`. A deprecated `/api/v1/`
alias is kept for backwards compatibility and will sunset on **2026-11-01**;
migrate new integrations to `v2`.

**Interactive docs:** `http://localhost:8000/api/doc` (Swagger UI) -
`http://localhost:8000/api/doc.json` (OpenAPI 3.0 JSON spec).

All endpoints return JSON. Rate limited to 120 reads/min and 20 writes/min per IP.

**Monsters**

```
GET    /api/v2/monsters                          List (?search=&min_hp=&max_hp=&location=&limit=&offset=)
GET    /api/v2/monsters/{id}                     Single monster
POST   /api/v2/monsters                          Create (optional collection_id)
PUT    /api/v2/monsters/{id}                     Update
DELETE /api/v2/monsters/{id}                     Delete
GET    /api/v2/monsters/export                   Full JSON dump
POST   /api/v2/monsters/import                   Bulk import from export format
```

**Sprites**

```
GET    /api/v2/monsters/{id}/sprite/{type}       Download sprite (type: battle, dungeon, sheet)
POST   /api/v2/monsters/{id}/sprite/{type}       Upload sprite (multipart, field: "sprite")
PUT    /api/v2/monsters/{id}/sprite/meta         Update sprite sheet metadata
```

**Sprite pool**

```
GET    /api/v2/sprite-pool                       List available sprites
POST   /api/v2/sprite-pool                       Contribute sprites (multipart, field: "sprites[]")
POST   /api/v2/sprite-pool/{id}/claim            Assign a pool sprite to a monster
GET    /api/v2/sprite-pool/{id}/image            Serve pool sprite image
```

**Collections**

Group monsters together (e.g. a game, a module, a homebrew set) and tag them
with copyright/license/color metadata. Every monster can optionally belong to
one collection.

```
GET    /api/v2/collections                       List all collections
GET    /api/v2/collections/{id}                  Single collection
POST   /api/v2/collections                       Create
PUT    /api/v2/collections/{id}                  Update
DELETE /api/v2/collections/{id}                  Delete
```

**Encounters**

Build a random monster encounter by Difficulty Rating. Useful when you want a
live "what shows up in this dungeon?" feed for a game runtime.

```
GET    /api/v2/encounters                        Generate a random encounter
         ?dr=5&spread=2                          Target DR ± spread (default), or
         ?min_dr=3&max_dr=7                      Explicit DR window (overrides dr/spread)
         &count=4                                1-8 monsters (default 4)
```

**Tools**

Programmatic sprite-map splitter - same logic as the web UI at
`/tools/sprite-splitter`, but callable from a script or CI step.

```
POST   /api/v2/tools/split-sprite-map            multipart: sprite_map (file),
                                                 frame_width, frame_height,
                                                 columns, rows,
                                                 padding?, margin?, skip_empty?
```

The sprite pool is intentionally **unauthenticated** - during the rpg.actor game
jam anyone can contribute sprites without an API token. Uploads are validated
(MIME + `getimagesize`), size-capped at 5 MB per file, and rate-limited by the
global `/api/` limiter (20 writes/min per IP). If you host this publicly beyond
the jam, consider monitoring `public/uploads/pool/` for disk usage or requiring
the write token here too (see `ApiWriteProtectionListener`).

### Example: fetch a monster

```bash
curl http://localhost:8000/api/v2/monsters/1
```

```json
{
  "id": 1,
  "name": "Blue Jelly",
  "rmmz": {
    "level": 1, "hp": 26, "maxHp": 26, "mp": 0, "maxMp": 0,
    "atk": 28, "def": 24, "mat": 0, "mdf": 0, "agi": 1, "luk": 1,
    "hit": 95, "eva": 5, "cri": 4, "xp": 16, "class": "", "tp": 0, "maxTp": 100
  },
  "meta": {
    "gold": 20, "itemsDropped": [], "location": "World Map", "specialAttacks": []
  },
  "sprites": {
    "battle": "/api/monsters/1/sprite/battle",
    "dungeon": "/api/monsters/1/sprite/dungeon",
    "sheet": null,
    "meta": null,
    "credits": null
  }
}
```

When a sprite comes from the pool, `credits` includes attribution:

```json
"credits": {
  "battle": { "name": "PixelArtist42", "license": "cc-by-4.0" }
}
```

## Write protection

For public/hosted instances, set `API_WRITE_TOKEN` in your `.env` to require a Bearer token for write operations:

```env
API_WRITE_TOKEN=your-secret-token-here
```

```bash
# Reads work without a token
curl http://yourserver/api/v2/monsters

# Writes require the token
curl -X POST http://yourserver/api/v2/monsters \
  -H "Authorization: Bearer your-secret-token-here" \
  -H "Content-Type: application/json" \
  -d '{"name": "Goblin", "rmmz": {"hp": 50, "maxHp": 50, "atk": 15, "def": 10}}'
```

Leave `API_WRITE_TOKEN` empty for open access (self-hosted default).

## Sprite map splitter

The splitter at `/tools/sprite-splitter` lets you:

1. Upload a sprite map (PNG with multiple monsters in a grid)
2. Set frame size, padding, and margin -- or let it auto-detect common sizes (16, 32, 48, 64, 96, 128px)
3. See a real-time canvas preview with grid overlay
4. Download individual sprites (click a frame) or all at once (.zip)
5. Optionally contribute sprites to the shared pool under a CC license

There's also a CLI command for batch processing:

```bash
docker compose exec app php bin/console app:split-sprite-map /path/to/spritesheet.png \
  --frame-width=48 --frame-height=48 --padding=1 --skip-empty --preview
```

## Configuration

Copy `.env.dist` to `.env` and adjust:

| Variable | Purpose | Default |
|---|---|---|
| `APP_SECRET` | Symfony secret for CSRF/sessions | Must be set |
| `DATABASE_URL` | MariaDB connection string | Docker Compose default |
| `CORS_ALLOW_ORIGIN` | Allowed CORS origins (regex) | localhost only |
| `API_WRITE_TOKEN` | Bearer token for API writes | Empty (open) |

## Stack

Symfony 8, PHP 8.4, Doctrine ORM, MariaDB, Twig, Hotwired Turbo + Stimulus, AssetMapper.

## Production deploy

A Traefik-friendly template lives at `compose.production.yaml.dist`. Copy it to
`compose.production.yaml` (git-ignored), fill in `APP_HOST`, `APP_SECRET`,
`API_WRITE_TOKEN`, and the `MARIADB_*` credentials from your `.env`, then:

```bash
docker build -t monster-database-app:latest .
docker stack deploy -c compose.production.yaml monster-db
```

The app relies on stateless CSRF cookies (`__Host-` prefix), which require HTTPS
end-to-end. Terminate TLS at your reverse proxy - the template does this via
Let's Encrypt.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

MIT - see [LICENSE](LICENSE). Monster data and sprites you create are yours.

The optional seed command (`app:seed-monsters`) scrapes Lufia 2 data from
rpgclassics.com - that content is copyrighted by Natsume/Square Enix and is for
personal/educational use only. The command requires explicit confirmation
before running.

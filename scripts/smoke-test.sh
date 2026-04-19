#!/usr/bin/env bash
# Monster Database smoke-test - validates the full app surface end-to-end.
# Usage: ./scripts/smoke-test.sh
# Prerequisites: docker compose up -d must be running on port 8000.
# Exit 0 = all pass, exit 1 = something failed.

set -euo pipefail
trap 'echo ""; echo "FAILED at line $LINENO"; exit 1' ERR

BASE="http://localhost:8000"
API="$BASE/api/v2"
PASS=0
FAIL=0

ok() { echo "  ✔ $1"; PASS=$((PASS+1)); }
fail() { echo "  ✗ $1"; FAIL=$((FAIL+1)); }

http_code() { curl -s -o /dev/null -w "%{http_code}" "$@"; }
body() { curl -s "$@"; }

# ---------------------------------------------------------------------------
echo "=== Phase 1: Symfony lints ==="

docker compose exec -T app php bin/console lint:container > /dev/null 2>&1 && ok "lint:container" || fail "lint:container"
docker compose exec -T app php bin/console lint:yaml config/ > /dev/null 2>&1 && ok "lint:yaml" || fail "lint:yaml"
docker compose exec -T app php bin/console lint:twig templates/ > /dev/null 2>&1 && ok "lint:twig" || fail "lint:twig"
docker compose exec -T app php bin/console doctrine:schema:validate --skip-sync > /dev/null 2>&1 && ok "doctrine:schema:validate" || fail "doctrine:schema:validate"

# ---------------------------------------------------------------------------
echo "=== Phase 2: Web UI ==="

[[ "$(http_code "$BASE/")" == "200" ]] && ok "GET /" || fail "GET / expected 200"
[[ "$(http_code "$BASE/monsters/new")" == "200" ]] && ok "GET /monsters/new" || fail "GET /monsters/new expected 200"
[[ "$(http_code "$BASE/tools/sprite-splitter")" == "200" ]] && ok "GET /tools/sprite-splitter" || fail "GET /tools/sprite-splitter expected 200"

# ---------------------------------------------------------------------------
echo "=== Phase 3: API basics ==="

LIST=$(body "$API/monsters?limit=1")
[[ "$(echo "$LIST" | grep -c '"total"')" -ge 1 ]] && ok "GET /api/monsters returns total" || fail "GET /api/monsters missing total"

SPEC=$(body "$BASE/api/doc.json")
[[ "$(echo "$SPEC" | grep -c '"openapi"')" -ge 1 ]] && ok "GET /api/doc.json has openapi key" || fail "GET /api/doc.json missing openapi key"
[[ "$(http_code "$BASE/api/doc")" == "200" ]] && ok "GET /api/doc (Swagger UI)" || fail "GET /api/doc expected 200"

# ---------------------------------------------------------------------------
echo "=== Phase 4: Upload / meta validation (regression tests for previous fixes) ==="

# Create a throwaway monster
CREATE=$(body -X POST "$API/monsters" \
  -H "Content-Type: application/json" \
  -d '{"name":"__smoke_test__","rmmz":{"hp":1,"maxHp":1,"atk":1,"def":1}}')
MONSTER_ID=$(echo "$CREATE" | grep -o '"id":[0-9]*' | head -1 | grep -o '[0-9]*')
if [[ -z "$MONSTER_ID" ]]; then fail "Could not create test monster"; else ok "Create test monster (id=$MONSTER_ID)"; fi

# Embed a 1×1 transparent PNG as base64
TMPDIR=$(mktemp -d)
echo "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGNgYGBgAAAABQABXvMqOgAAAABJRU5ErkJggg==" \
  | base64 -d > "$TMPDIR/ok.png"
echo "not an image" > "$TMPDIR/fake.png"
dd if=/dev/urandom of="$TMPDIR/big.png" bs=1M count=6 2>/dev/null

# Bad MIME → 400
CODE=$(http_code -X POST "$API/monsters/$MONSTER_ID/sprite/battle" -F "sprite=@$TMPDIR/fake.png")
[[ "$CODE" == "400" ]] && ok "Non-image upload → 400" || fail "Non-image upload: expected 400, got $CODE"

# Oversized → 400
CODE=$(http_code -X POST "$API/monsters/$MONSTER_ID/sprite/battle" -F "sprite=@$TMPDIR/big.png")
[[ "$CODE" == "400" ]] && ok "Oversized upload → 400" || fail "Oversized upload: expected 400, got $CODE"

# Valid PNG → 200
CODE=$(http_code -X POST "$API/monsters/$MONSTER_ID/sprite/battle" -F "sprite=@$TMPDIR/ok.png")
[[ "$CODE" == "200" ]] && ok "Valid PNG upload → 200" || fail "Valid PNG upload: expected 200, got $CODE"

# Bad frameWidth type → 422
CODE=$(http_code -X PUT "$API/monsters/$MONSTER_ID/sprite/meta" \
  -H "Content-Type: application/json" -d '{"frameWidth":"nope"}')
[[ "$CODE" == "422" ]] && ok "Bad frameWidth → 422" || fail "Bad frameWidth: expected 422, got $CODE"

# Bad animation row → 422
CODE=$(http_code -X PUT "$API/monsters/$MONSTER_ID/sprite/meta" \
  -H "Content-Type: application/json" -d '{"animations":{"idle":{"row":99}}}')
[[ "$CODE" == "422" ]] && ok "Bad animation row (99) → 422" || fail "Bad animation row: expected 422, got $CODE"

# Valid meta → 200
CODE=$(http_code -X PUT "$API/monsters/$MONSTER_ID/sprite/meta" \
  -H "Content-Type: application/json" -d '{"frameWidth":48,"frameHeight":48,"columns":3,"rows":4,"animationSpeed":150}')
[[ "$CODE" == "200" ]] && ok "Valid meta PUT → 200" || fail "Valid meta PUT: expected 200, got $CODE"

# ---------------------------------------------------------------------------
echo "=== Phase 5: Sprite pool validation ==="

# Bad file → 400 with rejected[]
POOL_RESP=$(body -X POST "$API/sprite-pool" \
  -F "sprites[]=@$TMPDIR/fake.png" -F "license=cc0" -F "license_confirmed=1")
POOL_CODE=$(echo "$POOL_RESP" | grep -o '"added":[0-9]*' | grep -o '[0-9]*' || echo "")
POOL_REJ=$(echo "$POOL_RESP" | grep -c '"rejected"' || echo "0")
[[ "$POOL_REJ" -ge 1 && "${POOL_CODE:-}" == "0" ]] \
  && ok "Sprite pool rejects bad file with reason" \
  || fail "Sprite pool bad file: expected rejected[]"

# Valid file → 201
CODE=$(http_code -X POST "$API/sprite-pool" \
  -F "sprites[]=@$TMPDIR/ok.png" -F "license=cc0" -F "license_confirmed=1")
[[ "$CODE" == "201" ]] && ok "Sprite pool valid file → 201" || fail "Sprite pool valid file: expected 201, got $CODE"

# ---------------------------------------------------------------------------
echo "=== Phase 6: Cleanup ==="

CODE=$(http_code -X DELETE "$API/monsters/$MONSTER_ID")
[[ "$CODE" == "200" ]] && ok "Delete test monster → 200" || fail "Delete test monster: expected 200, got $CODE"
rm -rf "$TMPDIR"

# ---------------------------------------------------------------------------
echo ""
echo "Results: $PASS passed, $FAIL failed"
[[ "$FAIL" -eq 0 ]] && echo "All smoke tests PASSED" && exit 0 || exit 1

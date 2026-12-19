#!/usr/bin/env bash
# curl-based end-to-end checks against the running Compose stack.
# Usage: BASE_URL=http://localhost scripts/e2e-smoke.sh
# Exit code != 0 on the first failed assertion (blocks the deploy job in integration-e2e.yml).
set -euo pipefail
BASE_URL="${BASE_URL:-http://localhost}"
API_URL="${API_URL:-http://localhost:8080}"
PAYLOAD="${PAYLOAD:-backend-php/tests/fixtures_payload.json}"
pass=0
ok()   { pass=$((pass+1)); echo "  PASS  $*"; }
fail() { echo "  FAIL  $*" >&2; exit 1; }
expect() { # expect <name> <expected-status> <actual-status>
  [ "$2" = "$3" ] && ok "$1 (HTTP $3)" || fail "$1: expected HTTP $2, got $3"; }

echo "== E2E against $BASE_URL (UI + /api proxy) and $API_URL (PHP API direct)"

code=$(curl -s -o /tmp/ui.html -w '%{http_code}' "$BASE_URL/")
expect "Angular UI served by nginx" 200 "$code"
grep -q '<app-root' /tmp/ui.html && ok "index.html contains <app-root>" || fail "no <app-root> in UI"

curl -sf "$BASE_URL/api/health" > /tmp/h.json || fail "GET /api/health through nginx"
[ "$(jq -r .status /tmp/h.json)" = ok ] && ok "health status ok (php $(jq -r .php_version /tmp/h.json))" || fail "health not ok: $(cat /tmp/h.json)"
[ "$(jq -r .ml_service.status /tmp/h.json)" = ok ] && ok "PHP -> ml-service reachable over Docker network" || fail "ml-service not ok"

hdr=$(curl -s -D - -o /dev/null -X OPTIONS -H 'Origin: http://localhost:4200' \
      -H 'Access-Control-Request-Method: POST' "$API_URL/api/predict")
echo "$hdr" | grep -qi '^access-control-allow-origin: http://localhost:4200' && ok "CORS preflight allows http://localhost:4200" || fail "CORS header missing"

user="e2e_$RANDOM$RANDOM"
code=$(curl -s -o /tmp/reg.json -w '%{http_code}' -H 'Content-Type: application/json' \
  -d "{\"username\":\"$user\",\"email\":\"$user@example.com\",\"password\":\"E2eSecret123\"}" "$BASE_URL/api/auth/register")
expect "register $user" 201 "$code"
code=$(curl -s -o /tmp/login.json -w '%{http_code}' -H 'Content-Type: application/json' \
  -d "{\"username\":\"$user\",\"password\":\"E2eSecret123\"}" "$BASE_URL/api/auth/login")
expect "login" 200 "$code"
TOKEN=$(jq -r .token /tmp/login.json); AUTH="Authorization: Bearer $TOKEN"
code=$(curl -s -o /dev/null -w '%{http_code}' -H 'Content-Type: application/json' \
  -d "{\"username\":\"$user\",\"password\":\"wrong-password\"}" "$BASE_URL/api/auth/login")
expect "login with wrong password rejected" 401 "$code"

[ "$(curl -sf "$BASE_URL/api/models" | jq -r .count)" -ge 4 ] && ok "model catalog lists 4 models" || fail "catalog"
code=$(curl -s -o /dev/null -w '%{http_code}' "$BASE_URL/api/models/random_forest"); expect "catalog detail" 200 "$code"

for model in random_forest logistic_regression deep_ensemble mc_dropout; do
  code=$(curl -s -o /tmp/p.json -w '%{http_code}' -H 'Content-Type: application/json' -H "$AUTH" \
    --data @"$PAYLOAD" "$BASE_URL/api/predict?model=$model")
  expect "predict $model" 200 "$code"
  jq -e '.decision and (.fraud_probability >= 0) and (.fraud_probability <= 1) and (.record_id|type=="number")' /tmp/p.json >/dev/null \
    && ok "  $model -> $(jq -r .decision /tmp/p.json), p=$(jq -r '.fraud_probability*1000|round/1000' /tmp/p.json), record #$(jq -r .record_id /tmp/p.json)" \
    || fail "bad prediction body: $(cat /tmp/p.json)"
done
RID=$(jq -r .record_id /tmp/p.json)

code=$(curl -s -o /dev/null -w '%{http_code}' -H 'Content-Type: application/json' -d '{"income":1}' "$BASE_URL/api/predict")
expect "schema validation rejects incomplete input" 400 "$code"

[ "$(curl -sf -H "$AUTH" "$BASE_URL/api/records" | jq -r .total)" = 4 ] && ok "records list has the 4 submitted results" || fail "records list"
curl -sf -H "$AUTH" "$BASE_URL/api/records/$RID" | jq -e '.record.input.income != null and .record.result.uncertainty != null' >/dev/null \
  && ok "record detail stores input + model result" || fail "record detail"
code=$(curl -s -o /dev/null -w '%{http_code}' -H 'Content-Type: application/json' -H "$AUTH" -d '{"status":"confirmed_fraud"}' "$BASE_URL/api/records/$RID/status")
expect "update record status" 200 "$code"
code=$(curl -s -o /dev/null -w '%{http_code}' "$BASE_URL/api/records"); expect "records require auth" 401 "$code"

code=$(curl -s -o /tmp/d.json -w '%{http_code}' "$BASE_URL/api/drift/demo-batch?month=7&n=300")
expect "research: drift demo batch via PHP" 200 "$code"
jq '{records: .records, labels: .labels, month: .month}' /tmp/d.json > /tmp/batch.json
code=$(curl -s -o /tmp/db.json -w '%{http_code}' -H 'Content-Type: application/json' --data @/tmp/batch.json "$BASE_URL/api/drift/batch?model=random_forest")
expect "research: drift-aware threshold update (Novelty 1)" 200 "$code"
ok "  drift_detected=$(jq -r .report.drift_detected /tmp/db.json), threshold $(jq -r .update.threshold_before /tmp/db.json) -> $(jq -r .update.threshold_after /tmp/db.json)"
curl -sf -X POST "$BASE_URL/api/drift/reset?model=random_forest" >/dev/null && ok "drift reset" || fail "drift reset"

code=$(curl -s -o /dev/null -w '%{http_code}' -X POST -H "$AUTH" "$BASE_URL/api/auth/logout"); expect "logout" 200 "$code"
echo "== $pass E2E assertions passed"

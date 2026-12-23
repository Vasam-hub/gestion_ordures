#!/usr/bin/env bash
# Validation API Sprint 1 + Sprint 2 (20 etapes)
# Usage : bash scripts/validate_api.sh
# Prerequis : curl, php artisan serve en cours d'execution
set -u

BASE_URL="${BASE_URL:-http://localhost:8000/api}"
PASSWORD="password"
CITOYEN_EMAIL="citoyen1@test.com"
GESTIONNAIRE_EMAIL="admin@test.com"
COLLECTEUR_EMAIL="collecteur1@test.com"

TOKEN=""
TOKEN_GESTIONNAIRE=""
TOKEN_COLLECTEUR=""
ZONE_ID=""
SIGNALEMENT_ID=""
USER_ID=""

PASS=0
FAIL=0

GREEN='\033[0;32m'
RED='\033[0;31m'
NC='\033[0m'

check() {
  local name="$1" expected="$2" actual="$3" body="$4"
  if [ "$expected" = "$actual" ]; then
    echo -e "${GREEN}✓ PASS${NC} $name (HTTP $actual)"
    PASS=$((PASS+1))
  else
    echo -e "${RED}✗ FAIL${NC} $name — attendu HTTP $expected, obtenu HTTP $actual"
    echo "  Body: $body"
    FAIL=$((FAIL+1))
  fi
}

extract_string() {
  echo "$1" | grep -o "\"$2\":\"[^\"]*\"" | head -n1 | sed 's/.*:"\(.*\)"/\1/'
}

extract_number() {
  echo "$1" | grep -o "\"$2\":[0-9]*" | head -n1 | sed 's/.*:\([0-9]*\)/\1/'
}

post_json() {
  local method="$1" url="$2" token="$3" body="$4"
  local tmpfile
  tmpfile=$(mktemp)
  printf '%s' "$body" > "$tmpfile"
  local result
  if [ -n "$token" ]; then
    result=$(curl -s -w "\n%{http_code}" -X "$method" "$url" \
      -H "Accept: application/json" \
      -H "Content-Type: application/json" \
      -H "Authorization: Bearer $token" \
      --data-binary "@$tmpfile")
  else
    result=$(curl -s -w "\n%{http_code}" -X "$method" "$url" \
      -H "Accept: application/json" \
      -H "Content-Type: application/json" \
      --data-binary "@$tmpfile")
  fi
  rm -f "$tmpfile"
  echo "$result"
}

echo "=== Validation API Sprint 1 + Sprint 2 (20 etapes) ==="
echo "Base URL : $BASE_URL"
echo ""

# ─── SPRINT 1 ────────────────────────────────────────────────

# --- 01 Register ---
echo "--- 01 Register (citoyen) ---"
TIMESTAMP=$(date +%s)
REG_BODY="{\"name\":\"Citoyen Postman\",\"email\":\"citoyen_postman_${TIMESTAMP}@test.com\",\"password\":\"${PASSWORD}\",\"password_confirmation\":\"${PASSWORD}\"}"
RESP=$(post_json POST "$BASE_URL/register" "" "$REG_BODY")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "01 Register" "201" "$HTTP" "$BODY"
TOKEN=$(extract_string "$BODY" "token")

# --- 02 Login citoyen ---
echo "--- 02 Login (citoyen) ---"
LOGIN_C_BODY="{\"email\":\"${CITOYEN_EMAIL}\",\"password\":\"${PASSWORD}\"}"
RESP=$(post_json POST "$BASE_URL/login" "" "$LOGIN_C_BODY")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "02 Login citoyen" "200" "$HTTP" "$BODY"
TOKEN=$(extract_string "$BODY" "token")

# --- 03 Login gestionnaire ---
echo "--- 03 Login (gestionnaire) ---"
LOGIN_G_BODY="{\"email\":\"${GESTIONNAIRE_EMAIL}\",\"password\":\"${PASSWORD}\"}"
RESP=$(post_json POST "$BASE_URL/login" "" "$LOGIN_G_BODY")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "03 Login gestionnaire" "200" "$HTTP" "$BODY"
TOKEN_GESTIONNAIRE=$(extract_string "$BODY" "token")

# --- 04 Me ---
echo "--- 04 Me (citoyen) ---"
RESP=$(curl -s -w "\n%{http_code}" "$BASE_URL/me" \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "04 Me" "200" "$HTTP" "$BODY"

# --- 05 Logout ---
echo "--- 05 Logout ---"
RESP=$(curl -s -w "\n%{http_code}" -X POST "$BASE_URL/logout" \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "05 Logout" "204" "$HTTP" "$BODY"
TOKEN=""

# --- 06 Re-login citoyen ---
echo "--- 06 Re-login citoyen ---"
RESP=$(post_json POST "$BASE_URL/login" "" "$LOGIN_C_BODY")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "06 Re-login citoyen" "200" "$HTTP" "$BODY"
TOKEN=$(extract_string "$BODY" "token")

# --- 07 GET zones ---
echo "--- 07 GET zones (gestionnaire) ---"
RESP=$(curl -s -w "\n%{http_code}" "$BASE_URL/zones" \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN_GESTIONNAIRE")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "07 GET zones" "200" "$HTTP" "$BODY"

# --- 08 POST zone ---
echo "--- 08 POST zone (gestionnaire) ---"
ZONE_NAME="Zone Validation $(date +%s)"
ZONE_BODY="{\"nom\":\"${ZONE_NAME}\",\"description\":\"Zone creee par le script de validation\"}"
RESP=$(post_json POST "$BASE_URL/zones" "$TOKEN_GESTIONNAIRE" "$ZONE_BODY")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "08 POST zone" "201" "$HTTP" "$BODY"
ZONE_ID=$(extract_number "$BODY" "id")

# --- 09 PATCH zone ---
echo "--- 09 PATCH zone (gestionnaire) ---"
PATCH_BODY="{\"nom\":\"${ZONE_NAME} Modifiee\",\"description\":\"Description modifiee\"}"
RESP=$(post_json PATCH "$BASE_URL/zones/$ZONE_ID" "$TOKEN_GESTIONNAIRE" "$PATCH_BODY")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "09 PATCH zone" "200" "$HTTP" "$BODY"

# --- 10 DELETE zone ---
echo "--- 10 DELETE zone (gestionnaire) ---"
RESP=$(curl -s -w "\n%{http_code}" -X DELETE "$BASE_URL/zones/$ZONE_ID" \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN_GESTIONNAIRE")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "10 DELETE zone" "204" "$HTTP" "$BODY"
ZONE_ID=""

# --- 11 POST signalement (citoyen) ---
echo "--- 11 POST signalement (citoyen) ---"
ZONES_RESP=$(curl -s "$BASE_URL/zones" \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN_GESTIONNAIRE")
FIRST_ZONE_ID=$(extract_number "$ZONES_RESP" "id")
echo "  zone_id utilise : $FIRST_ZONE_ID"
SIG_BODY="{\"zone_id\":${FIRST_ZONE_ID},\"description\":\"Signalement cree par le script\",\"latitude\":6.3703,\"longitude\":2.3912}"
RESP=$(post_json POST "$BASE_URL/signalements" "$TOKEN" "$SIG_BODY")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "11 POST signalement" "201" "$HTTP" "$BODY"
SIGNALEMENT_ID=$(extract_number "$BODY" "id")

# --- 12 GET signalements (citoyen) ---
echo "--- 12 GET signalements (citoyen) ---"
RESP=$(curl -s -w "\n%{http_code}" "$BASE_URL/signalements" \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "12 GET signalements" "200" "$HTTP" "$BODY"

# --- 13 GET signalement/{id} (citoyen) ---
echo "--- 13 GET signalement/{id} (citoyen) ---"
if [ -z "$SIGNALEMENT_ID" ]; then
  echo -e "${RED}✗ FAIL${NC} 13 GET signalement/{id} — signalement_id vide"
  FAIL=$((FAIL+1))
else
  RESP=$(curl -s -w "\n%{http_code}" "$BASE_URL/signalements/$SIGNALEMENT_ID" \
    -H "Accept: application/json" -H "Authorization: Bearer $TOKEN")
  HTTP=$(echo "$RESP" | tail -n1)
  BODY=$(echo "$RESP" | sed '$d')
  check "13 GET signalement/{id}" "200" "$HTTP" "$BODY"
fi

# ─── SPRINT 2 ────────────────────────────────────────────────

# --- 14 Login collecteur ---
echo "--- 14 Login (collecteur) ---"
LOGIN_COL_BODY="{\"email\":\"${COLLECTEUR_EMAIL}\",\"password\":\"${PASSWORD}\"}"
RESP=$(post_json POST "$BASE_URL/login" "" "$LOGIN_COL_BODY")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "14 Login collecteur" "200" "$HTTP" "$BODY"
TOKEN_COLLECTEUR=$(extract_string "$BODY" "token")

# --- 15 PATCH statut en_cours (collecteur) ---
echo "--- 15 PATCH statut en_cours (collecteur) ---"
STATUT_BODY="{\"statut\":\"en_cours\"}"
RESP=$(post_json PATCH "$BASE_URL/signalements/$SIGNALEMENT_ID/statut" "$TOKEN_COLLECTEUR" "$STATUT_BODY")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "15 PATCH statut en_cours" "200" "$HTTP" "$BODY"

# --- 16 PATCH statut collecte (collecteur) ---
echo "--- 16 PATCH statut collecte (collecteur) ---"
COLLECTE_BODY="{\"statut\":\"collecte\"}"
RESP=$(post_json PATCH "$BASE_URL/signalements/$SIGNALEMENT_ID/statut" "$TOKEN_COLLECTEUR" "$COLLECTE_BODY")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "16 PATCH statut collecte" "200" "$HTTP" "$BODY"

# --- 17 GET users (gestionnaire) ---
echo "--- 17 GET users (gestionnaire) ---"
RESP=$(curl -s -w "\n%{http_code}" "$BASE_URL/users?role=collecteur" \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN_GESTIONNAIRE")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "17 GET users" "200" "$HTTP" "$BODY"

# --- 18 POST user collecteur (gestionnaire) ---
echo "--- 18 POST user collecteur (gestionnaire) ---"
USER_EMAIL="collecteur_postman_$(date +%s)@test.com"
USER_BODY="{\"name\":\"Collecteur Postman\",\"email\":\"${USER_EMAIL}\",\"password\":\"${PASSWORD}\",\"role\":\"collecteur\",\"zone_ids\":[${FIRST_ZONE_ID}]}"
RESP=$(post_json POST "$BASE_URL/users" "$TOKEN_GESTIONNAIRE" "$USER_BODY")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "18 POST user" "201" "$HTTP" "$BODY"
USER_ID=$(extract_number "$BODY" "id")

# --- 19 PATCH user (gestionnaire) ---
echo "--- 19 PATCH user (gestionnaire) ---"
USER_PATCH_BODY="{\"name\":\"Collecteur Postman Modifie\"}"
RESP=$(post_json PATCH "$BASE_URL/users/$USER_ID" "$TOKEN_GESTIONNAIRE" "$USER_PATCH_BODY")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "19 PATCH user" "200" "$HTTP" "$BODY"

# --- 20 DELETE user (gestionnaire) ---
echo "--- 20 DELETE user (gestionnaire) ---"
RESP=$(curl -s -w "\n%{http_code}" -X DELETE "$BASE_URL/users/$USER_ID" \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN_GESTIONNAIRE")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "20 DELETE user" "204" "$HTTP" "$BODY"

# --- 21 GET dashboard/stats (gestionnaire) ---
echo "--- 21 GET dashboard/stats (gestionnaire) ---"
RESP=$(curl -s -w "\n%{http_code}" "$BASE_URL/dashboard/stats" \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN_GESTIONNAIRE")
HTTP=$(echo "$RESP" | tail -n1)
BODY=$(echo "$RESP" | sed '$d')
check "21 GET dashboard/stats" "200" "$HTTP" "$BODY"

# --- Resume ---
echo ""
echo "=== Resume ==="
echo -e "${GREEN}PASS : $PASS${NC}"
echo -e "${RED}FAIL : $FAIL${NC}"
if [ "$FAIL" -eq 0 ]; then
  echo -e "${GREEN}Toutes les requetes sont passees. Sprint 2 valide.${NC}"
  exit 0
else
  echo -e "${RED}$FAIL requete(s) en echec.${NC}"
  exit 1
fi

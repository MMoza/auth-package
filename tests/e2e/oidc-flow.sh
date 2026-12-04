#!/usr/bin/env bash
#
# End to end check of the OpenID Connect flow of examples/native-php against the
# Keycloak realm of docker/keycloak/realm.json.
#
# It needs the application running on APP_URL, Keycloak reachable at the issuer
# configured in examples/native-php/config/config.php, and an empty
# php_auth_example database.
#
# Usage: bash tests/e2e/oidc-flow.sh
#
set -euo pipefail

APP_URL="${APP_URL:-http://127.0.0.1:8081}"
KEYCLOAK_USER="${KEYCLOAK_USER:-demo}"
KEYCLOAK_PASSWORD="${KEYCLOAK_PASSWORD:-demo-password-123}"
EMAIL="${EMAIL:-demo@example.com}"
LOCAL_PASSWORD="${LOCAL_PASSWORD:-correct horse battery staple}"

workdir="$(mktemp -d)"
trap 'rm -rf "$workdir"' EXIT

failures=0

check() {
    if [ "$2" = "$3" ]; then
        printf 'ok   %s\n' "$1"
    else
        printf 'FAIL %s (expected "%s", got "%s")\n' "$1" "$2" "$3"
        failures=$((failures + 1))
    fi
}

csrf_token() {
    grep -o 'name="_csrf" value="[^"]*"' "$1" | head -1 | sed 's/.*value="//; s/"$//'
}

location_of() {
    grep -i '^location' "$1" | tail -1 | sed 's/^[Ll]ocation: //' | tr -d '\r'
}

# Follows the authorization URL, submits the Keycloak credentials and prints the
# URL of the callback of the application.
keycloak_login() {
    local jar="$1" url="$2" page="$workdir/keycloak.html" action

    curl -sS -c "$jar" -b "$jar" -L -o "$page" "$url" > /dev/null
    action="$(grep -o '<form id="kc-form-login"[^>]*action="[^"]*"' "$page" \
        | sed 's/.*action="//; s/"$//' | sed 's/&amp;/\&/g')"

    if [ -z "$action" ]; then
        printf 'The Keycloak login form was not found\n' >&2

        return 1
    fi

    curl -sS -c "$jar" -b "$jar" -D "$workdir/keycloak-post.txt" -o /dev/null \
        --data-urlencode "username=$KEYCLOAK_USER" \
        --data-urlencode "password=$KEYCLOAK_PASSWORD" \
        --data-urlencode "credentialId=" "$action"

    location_of "$workdir/keycloak-post.txt"
}

# Starts a flow in the application and prints the authorization URL.
start_flow() {
    local jar="$1" path="$2"

    curl -sS -c "$jar" -b "$jar" -D "$workdir/start.txt" -o /dev/null "$APP_URL$path"
    location_of "$workdir/start.txt"
}

printf '== 1. Local account with the email of the Keycloak user ==\n'
jar1="$workdir/jar1.txt"
curl -sS -c "$jar1" -o "$workdir/register.html" "$APP_URL/register"
status="$(curl -sS -b "$jar1" -c "$jar1" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/register.html")" \
    --data-urlencode "email=$EMAIL" \
    --data-urlencode "password=$LOCAL_PASSWORD" \
    "$APP_URL/register")"
check "local registration" "303" "$status"

printf '== 2. Federated login with an email that already exists ==\n'
authorization_url="$(start_flow "$jar1" /oidc/keycloak)"
case "$authorization_url" in
    *code_challenge_method=S256*) check "the authorization URL uses PKCE" "yes" "yes" ;;
    *) check "the authorization URL uses PKCE" "yes" "no" ;;
esac
callback_url="$(keycloak_login "$jar1" "$authorization_url")"
status="$(curl -sS -b "$jar1" -c "$jar1" -o /dev/null -w '%{http_code}' "$callback_url")"
check "the callback asks for linking instead of linking by email" "409" "$status"

printf '== 3. Local login and link of the provider ==\n'
jar2="$workdir/jar2.txt"
curl -sS -c "$jar2" -o "$workdir/login.html" "$APP_URL/login"
status="$(curl -sS -b "$jar2" -c "$jar2" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/login.html")" \
    --data-urlencode "email=$EMAIL" \
    --data-urlencode "password=$LOCAL_PASSWORD" \
    "$APP_URL/login")"
check "local login" "303" "$status"

curl -sS -b "$jar2" -c "$jar2" -o "$workdir/profile.html" "$APP_URL/profile"
curl -sS -b "$jar2" -c "$jar2" -D "$workdir/link.txt" -o /dev/null \
    --data-urlencode "_csrf=$(csrf_token "$workdir/profile.html")" \
    --data-urlencode "provider=keycloak" \
    --data-urlencode "current_password=$LOCAL_PASSWORD" \
    "$APP_URL/profile/identities/link"
authorization_url="$(location_of "$workdir/link.txt")"
callback_url="$(keycloak_login "$jar2" "$authorization_url")"
status="$(curl -sS -b "$jar2" -c "$jar2" -D "$workdir/link-callback.txt" -o /dev/null -w '%{http_code}' "$callback_url")"
check "the linking callback succeeds" "303" "$status"
check "the linking callback returns to the profile" "/profile?linked=1" "$(location_of "$workdir/link-callback.txt")"

printf '== 4. Federated login of the linked identity ==\n'
jar3="$workdir/jar3.txt"
authorization_url="$(start_flow "$jar3" /oidc/keycloak)"
callback_url="$(keycloak_login "$jar3" "$authorization_url")"
status="$(curl -sS -b "$jar3" -c "$jar3" -D "$workdir/login-callback.txt" -o /dev/null -w '%{http_code}' "$callback_url")"
check "the federated login creates a session" "303" "$status"
check "the federated login returns to the profile" "/profile" "$(location_of "$workdir/login-callback.txt")"

printf '== 5. Unlink with the password ==\n'
curl -sS -b "$jar2" -c "$jar2" -o "$workdir/profile-linked.html" "$APP_URL/profile"
status="$(curl -sS -b "$jar2" -c "$jar2" -D "$workdir/unlink.txt" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/profile-linked.html")" \
    --data-urlencode "provider=keycloak" \
    --data-urlencode "current_password=$LOCAL_PASSWORD" \
    "$APP_URL/profile/identities/unlink")"
check "unlink succeeds" "303" "$status"
check "unlink returns to the login" "/login?identity-unlinked=1" "$(location_of "$workdir/unlink.txt")"
status="$(curl -sS -b "$jar2" -o /dev/null -w '%{http_code}' "$APP_URL/profile")"
check "every session is revoked after unlinking" "303" "$status"

if [ "$failures" -ne 0 ]; then
    printf '%d check(s) failed\n' "$failures" >&2

    exit 1
fi

printf 'All checks passed\n'

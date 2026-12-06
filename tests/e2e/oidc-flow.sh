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
NEW_PASSWORD="${NEW_PASSWORD:-another correct horse battery}"
RESET_PASSWORD="${RESET_PASSWORD:-a third correct horse battery}"
MAIL_DIR="${MAIL_DIR:-examples/native-php/var/mail}"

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

hidden_value() {
    grep -o "name=\"$2\" value=\"[^\"]*\"" "$1" | head -1 | sed 's/.*value="//; s/"$//'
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

printf '== 1. Federated login provisions an account without a password ==\n'
jar1="$workdir/jar1.txt"
authorization_url="$(start_flow "$jar1" /oidc/keycloak)"
case "$authorization_url" in
    *code_challenge_method=S256*) check "the authorization URL uses PKCE" "yes" "yes" ;;
    *) check "the authorization URL uses PKCE" "yes" "no" ;;
esac
callback_url="$(keycloak_login "$jar1" "$authorization_url")"
status="$(curl -sS -b "$jar1" -c "$jar1" -D "$workdir/callback1.txt" -o /dev/null -w '%{http_code}' "$callback_url")"
check "the callback creates a session" "303" "$status"
check "the callback returns to the profile" "/profile" "$(location_of "$workdir/callback1.txt")"
status="$(curl -sS -b "$jar1" -c "$jar1" -o "$workdir/profile1.html" -w '%{http_code}' "$APP_URL/profile")"
check "the profile is reachable" "200" "$status"
grep -q 'action="/profile/password/setup"' "$workdir/profile1.html" \
    && check "the profile offers to set a password" "yes" "yes" \
    || check "the profile offers to set a password" "yes" "no"

printf '== 2. Setting a password with a fresh provider authentication ==\n'
curl -sS -b "$jar1" -c "$jar1" -D "$workdir/setup.txt" -o /dev/null \
    --data-urlencode "_csrf=$(csrf_token "$workdir/profile1.html")" \
    --data-urlencode "provider=keycloak" \
    "$APP_URL/profile/password/setup"
authorization_url="$(location_of "$workdir/setup.txt")"
case "$authorization_url" in
    *max_age=0*prompt=login*) check "the setup flow asks the provider to authenticate again" "yes" "yes" ;;
    *) check "the setup flow asks the provider to authenticate again" "yes" "no" ;;
esac
callback_url="$(keycloak_login "$jar1" "$authorization_url")"
status="$(curl -sS -b "$jar1" -c "$jar1" -o "$workdir/set-password.html" -w '%{http_code}' "$callback_url")"
check "the callback asks for the new password" "200" "$status"
proof="$(hidden_value "$workdir/set-password.html" proof)"
status="$(curl -sS -b "$jar1" -c "$jar1" -D "$workdir/set.txt" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/set-password.html")" \
    --data-urlencode "proof=$proof" \
    --data-urlencode "new_password=$NEW_PASSWORD" \
    "$APP_URL/profile/password/set")"
check "the password is set" "303" "$status"
check "the password setup returns to the profile" "/profile?password-set=1" "$(location_of "$workdir/set.txt")"

printf '== 3. Local login with the new password ==\n'
curl -sS -b "$jar1" -c "$jar1" -o /dev/null \
    --data-urlencode "_csrf=$(csrf_token "$workdir/set-password.html")" \
    "$APP_URL/logout"
jar2="$workdir/jar2.txt"
curl -sS -c "$jar2" -o "$workdir/login.html" "$APP_URL/login"
status="$(curl -sS -b "$jar2" -c "$jar2" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/login.html")" \
    --data-urlencode "email=demo@example.com" \
    --data-urlencode "password=$NEW_PASSWORD" \
    "$APP_URL/login")"
check "local login with the new password" "303" "$status"

printf '== 4. Unlink with the password ==\n'
curl -sS -b "$jar2" -c "$jar2" -o "$workdir/profile2.html" "$APP_URL/profile"
status="$(curl -sS -b "$jar2" -c "$jar2" -D "$workdir/unlink.txt" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/profile2.html")" \
    --data-urlencode "provider=keycloak" \
    --data-urlencode "current_password=$NEW_PASSWORD" \
    "$APP_URL/profile/identities/unlink")"
check "unlink succeeds" "303" "$status"
check "unlink returns to the login" "/login?identity-unlinked=1" "$(location_of "$workdir/unlink.txt")"
status="$(curl -sS -b "$jar2" -o /dev/null -w '%{http_code}' "$APP_URL/profile")"
check "every session is revoked after unlinking" "303" "$status"

printf '== 5. Federated login with an email that already exists ==\n'
jar3="$workdir/jar3.txt"
authorization_url="$(start_flow "$jar3" /oidc/keycloak)"
callback_url="$(keycloak_login "$jar3" "$authorization_url")"
status="$(curl -sS -b "$jar3" -c "$jar3" -o /dev/null -w '%{http_code}' "$callback_url")"
check "the callback asks for linking instead of linking by email" "409" "$status"

printf '== 6. Local login and link of the provider ==\n'
jar4="$workdir/jar4.txt"
curl -sS -c "$jar4" -o "$workdir/login2.html" "$APP_URL/login"
status="$(curl -sS -b "$jar4" -c "$jar4" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/login2.html")" \
    --data-urlencode "email=demo@example.com" \
    --data-urlencode "password=$NEW_PASSWORD" \
    "$APP_URL/login")"
check "local login" "303" "$status"
curl -sS -b "$jar4" -c "$jar4" -o "$workdir/profile3.html" "$APP_URL/profile"
curl -sS -b "$jar4" -c "$jar4" -D "$workdir/link.txt" -o /dev/null \
    --data-urlencode "_csrf=$(csrf_token "$workdir/profile3.html")" \
    --data-urlencode "provider=keycloak" \
    --data-urlencode "current_password=$NEW_PASSWORD" \
    "$APP_URL/profile/identities/link"
authorization_url="$(location_of "$workdir/link.txt")"
callback_url="$(keycloak_login "$jar4" "$authorization_url")"
status="$(curl -sS -b "$jar4" -c "$jar4" -D "$workdir/link-callback.txt" -o /dev/null -w '%{http_code}' "$callback_url")"
check "the linking callback succeeds" "303" "$status"
check "the linking callback returns to the profile" "/profile?linked=1" "$(location_of "$workdir/link-callback.txt")"

printf '== 7. Federated login of the linked identity ==\n'
jar5="$workdir/jar5.txt"
authorization_url="$(start_flow "$jar5" /oidc/keycloak)"
callback_url="$(keycloak_login "$jar5" "$authorization_url")"
status="$(curl -sS -b "$jar5" -c "$jar5" -D "$workdir/login-callback.txt" -o /dev/null -w '%{http_code}' "$callback_url")"
check "the federated login creates a session" "303" "$status"
check "the federated login returns to the profile" "/profile" "$(location_of "$workdir/login-callback.txt")"

printf '== 8. Password reset ==\n'
rm -rf "$MAIL_DIR"
jar6="$workdir/jar6.txt"
curl -sS -c "$jar6" -o "$workdir/reset.html" "$APP_URL/password-reset"
status="$(curl -sS -b "$jar6" -c "$jar6" -D "$workdir/reset-post.txt" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/reset.html")" \
    --data-urlencode "email=demo@example.com" \
    "$APP_URL/password-reset")"
check "the reset request is accepted" "303" "$status"
check "the reset request returns to the login" "/login?reset-requested=1" "$(location_of "$workdir/reset-post.txt")"

mail="$(ls -t "$MAIL_DIR"/*.txt 2>/dev/null | head -1)"
token="$(grep -o 'token=[A-Za-z0-9_-]*' "$mail" 2>/dev/null | head -1 | cut -d= -f2)"
if [ -n "$token" ]; then
    check "a message with a token is delivered" "yes" "yes"
else
    check "a message with a token is delivered" "yes" "no"
fi

curl -sS -b "$jar6" -c "$jar6" -o "$workdir/complete.html" "$APP_URL/password-reset/complete?token=$token"
status="$(curl -sS -b "$jar6" -c "$jar6" -D "$workdir/complete-post.txt" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/complete.html")" \
    --data-urlencode "token=$token" \
    --data-urlencode "new_password=$RESET_PASSWORD" \
    "$APP_URL/password-reset/complete")"
check "the password is reset" "303" "$status"
check "the reset returns to the login" "/login?password-reset=1" "$(location_of "$workdir/complete-post.txt")"

status="$(curl -sS -b "$jar6" -c "$jar6" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/complete.html")" \
    --data-urlencode "token=$token" \
    --data-urlencode "new_password=$RESET_PASSWORD" \
    "$APP_URL/password-reset/complete")"
check "the token cannot be used twice" "200" "$status"

jar7="$workdir/jar7.txt"
curl -sS -c "$jar7" -o "$workdir/login3.html" "$APP_URL/login"
status="$(curl -sS -b "$jar7" -c "$jar7" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/login3.html")" \
    --data-urlencode "email=demo@example.com" \
    --data-urlencode "password=$RESET_PASSWORD" \
    "$APP_URL/login")"
check "local login with the reset password" "303" "$status"

before="$(ls "$MAIL_DIR"/*.txt 2>/dev/null | wc -l | tr -d ' ')"
curl -sS -b "$jar6" -c "$jar6" -o "$workdir/reset2.html" "$APP_URL/password-reset"
status="$(curl -sS -b "$jar6" -c "$jar6" -D "$workdir/reset2-post.txt" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/reset2.html")" \
    --data-urlencode "email=unknown@example.com" \
    "$APP_URL/password-reset")"
check "an unknown email gets the same answer" "/login?reset-requested=1" "$(location_of "$workdir/reset2-post.txt")"
after="$(ls "$MAIL_DIR"/*.txt 2>/dev/null | wc -l | tr -d ' ')"
check "an unknown email gets no message" "$before" "$after"

printf '== 9. Registration with email verification ==\n'
VERIFY_EMAIL="${VERIFY_EMAIL:-verified@example.com}"
VERIFY_PASSWORD="${VERIFY_PASSWORD:-a fourth correct horse battery}"
rm -rf "$MAIL_DIR"
jar8="$workdir/jar8.txt"
curl -sS -c "$jar8" -o "$workdir/register.html" "$APP_URL/register"
status="$(curl -sS -b "$jar8" -c "$jar8" -D "$workdir/register-post.txt" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/register.html")" \
    --data-urlencode "email=$VERIFY_EMAIL" \
    "$APP_URL/register")"
check "the registration request is accepted" "303" "$status"
check "the registration request returns to the login" "/login?verification-sent=1" "$(location_of "$workdir/register-post.txt")"

mail="$(ls -t "$MAIL_DIR"/email-verification-*.txt 2>/dev/null | head -1)"
verify_token="$(grep -o 'token=[A-Za-z0-9_-]*' "$mail" 2>/dev/null | head -1 | cut -d= -f2)"
if [ -n "$verify_token" ]; then
    check "a verification message with a token is delivered" "yes" "yes"
else
    check "a verification message with a token is delivered" "yes" "no"
fi

jar9="$workdir/jar9.txt"
curl -sS -c "$jar9" -o "$workdir/login-pending.html" "$APP_URL/login"
status="$(curl -sS -b "$jar9" -c "$jar9" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/login-pending.html")" \
    --data-urlencode "email=$VERIFY_EMAIL" \
    --data-urlencode "password=$VERIFY_PASSWORD" \
    "$APP_URL/login")"
check "a pending account cannot log in" "200" "$status"

status="$(curl -sS -b "$jar8" -c "$jar8" -o "$workdir/activate.html" -w '%{http_code}' \
    "$APP_URL/register/complete?token=$verify_token")"
check "the activation form is reachable" "200" "$status"

status="$(curl -sS -b "$jar8" -c "$jar8" -D "$workdir/activate-post.txt" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/activate.html")" \
    --data-urlencode "token=$verify_token" \
    --data-urlencode "password=$VERIFY_PASSWORD" \
    "$APP_URL/register/complete")"
check "the account is activated" "303" "$status"
check "the activation returns to the login" "/login?registration-complete=1" "$(location_of "$workdir/activate-post.txt")"

status="$(curl -sS -b "$jar8" -c "$jar8" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/activate.html")" \
    --data-urlencode "token=$verify_token" \
    --data-urlencode "password=$VERIFY_PASSWORD" \
    "$APP_URL/register/complete")"
check "the verification token cannot be used twice" "200" "$status"

jar10="$workdir/jar10.txt"
curl -sS -c "$jar10" -o "$workdir/login-verified.html" "$APP_URL/login"
status="$(curl -sS -b "$jar10" -c "$jar10" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/login-verified.html")" \
    --data-urlencode "email=$VERIFY_EMAIL" \
    --data-urlencode "password=$VERIFY_PASSWORD" \
    "$APP_URL/login")"
check "the verified account can log in" "303" "$status"

before="$(ls "$MAIL_DIR"/email-verification-*.txt 2>/dev/null | wc -l | tr -d ' ')"
curl -sS -b "$jar8" -c "$jar8" -o "$workdir/register2.html" "$APP_URL/register"
status="$(curl -sS -b "$jar8" -c "$jar8" -D "$workdir/register2-post.txt" -o /dev/null -w '%{http_code}' \
    --data-urlencode "_csrf=$(csrf_token "$workdir/register2.html")" \
    --data-urlencode "email=demo@example.com" \
    "$APP_URL/register")"
check "an existing email gets the same answer" "/login?verification-sent=1" "$(location_of "$workdir/register2-post.txt")"
after="$(ls "$MAIL_DIR"/email-verification-*.txt 2>/dev/null | wc -l | tr -d ' ')"
check "an existing email gets no verification message" "$before" "$after"

if [ "$failures" -ne 0 ]; then
    printf '%d check(s) failed\n' "$failures" >&2

    exit 1
fi

printf 'All checks passed\n'

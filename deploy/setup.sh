#!/usr/bin/env bash
# Sets up the shop on a new server. Run it once: bash deploy/setup.sh
# It asks for the database, the mailbox and your email, and does the rest. Safe to run again if it stops.
set -Eeuo pipefail

ask() { local answer=''; while [ -z "$answer" ]; do read -rp "$1: " answer || exit 1; done; printf '%s' "$answer"; }
ask_secret() { local answer=''; read -rsp "$1: " answer || exit 1; echo >&2; printf '%s' "$answer"; }

# Writes one setting. PHP does it, so every sign in a password is kept as it is.
put() {
    KEY="$1" VALUE="$2" php -r '
        $line = getenv("KEY")."=\"".addcslashes(getenv("VALUE"), "\\\"\$")."\"";
        $file = preg_replace_callback("/^".getenv("KEY")."=.*$/m", fn () => $line, file_get_contents(".env"));
        exit(file_put_contents(".env", $file) ? 0 : 1);'
}

database_opens() {
    DB_NAME="$1" DB_USER="$2" DB_PASS="$3" php -r '
        try { new PDO("mysql:host=localhost;dbname=".getenv("DB_NAME"), getenv("DB_USER"), getenv("DB_PASS")); }
        catch (Throwable $e) { fwrite(STDERR, $e->getMessage()."\n"); exit(1); }'
}

# Asks the live address itself, because a wrong document root in hPanel cannot be seen from here.
check_live() {
    local code
    code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 20 "https://$domain/up") || true
    if [ "$code" = 200 ]; then echo "Visitors can open the shop."; return; fi
    echo "The address does not open the shop yet (answer: $code). In hPanel, the document root must be:"
    echo "  $site/public_html"
    echo "without /public at the end. Then wait a few minutes and try again."
}

main() {
    cd "$(dirname "${BASH_SOURCE[0]}")/.."
    . deploy/php.sh
    site=$(cd .. && pwd)
    domain=$(basename "$site")

    if [ ! -f .env ]; then
        echo "Setting up https://$domain"
        echo
        echo "The database, from hPanel > Databases:"
        while true; do
            name=$(ask "Database name"); user=$(ask "Database user"); password=$(ask_secret "Database password (it stays hidden)")
            if database_opens "$name" "$user" "$password"; then echo "The database works."; break; fi
            echo "That did not work. Try again."
        done
        echo
        mail_password=$(ask_secret "Password of the mailbox no-reply@$domain (press Enter to do this later)")

        # The real name comes last, so a half-filled file is never used.
        umask 077
        cp .env.hostinger.example .env.new
        mv .env.new .env
        put APP_URL "https://$domain"
        put DB_DATABASE "$name"; put DB_USERNAME "$user"; put DB_PASSWORD "$password"
        put MAIL_USERNAME "no-reply@$domain"; put MAIL_FROM_ADDRESS "no-reply@$domain"
        if [ -n "$mail_password" ]; then put MAIL_PASSWORD "$mail_password"; else put MAIL_MAILER log; fi
        umask 022
    fi

    bash deploy/update.sh
    php artisan db:seed --force

    # Visitors may only reach the "public" folder. What was there before is kept.
    if [ ! -L "$site/public_html" ]; then
        if [ -e "$site/public_html" ]; then mv "$site/public_html" "$site/public_html_old_$(date +%Y%m%d%H%M%S)"; fi
        ln -s "$(basename "$PWD")/public" "$site/public_html"
    fi

    echo
    php artisan shop:owner "$(ask "Your own email, to sign in to the admin")" --name="$(ask "Your name")"
    echo
    echo "The shop is at https://$domain and the admin at https://$domain/admin"
    check_live
}

main "$@"; exit

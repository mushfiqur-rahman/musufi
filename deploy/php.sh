# Shared by setup.sh and update.sh: makes "php" a version the shop can use.
new_enough() { command -v php >/dev/null && php -r 'exit(PHP_VERSION_ID >= 80401 ? 0 : 1);'; }

if ! new_enough; then
    # Hosting companies often keep newer PHP versions here, while "php" is an old one.
    for dir in /opt/alt/php85/usr/bin /opt/alt/php84/usr/bin; do
        if [ -x "$dir/php" ]; then PATH="$dir:$PATH"; break; fi
    done
fi
if ! new_enough; then
    echo "The shop needs PHP 8.4.1 or newer. Choose PHP 8.5 in hPanel > PHP Configuration, then try again." >&2
    exit 1
fi

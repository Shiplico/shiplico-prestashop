#!/bin/sh
# Installs the module in a running PrestaShop container, reads the points and buys with a delivery mode: tests/check.sh <container>
set -eu
container=$1
cd "$(dirname "$0")/.."

console() { docker exec -u www-data "$container" php -d memory_limit=512M bin/console "$@" 2>/dev/null; }
# PrestaShop 9 writes the numbers without quotes.
read_points() { docker exec "$container" curl -s -g -L -u "$key:" "http://localhost/api/$1&output_format=JSON" -H "Host: $host" | tr -d '"'; }
expect() {
    case "$2" in
        *"$3"*) echo "ok: $1" ;;
        *) echo "failed: $1"; echo "$2"; exit 1 ;;
    esac
}

docker exec "$container" rm -rf modules/shiplico
git archive --prefix=shiplico/ HEAD | docker exec -i "$container" tar -x -C modules
docker cp -q tests/fixtures/mondialrelay "$container":/var/www/html/modules/
docker cp -q tests/fixtures/colissimo "$container":/var/www/html/modules/
docker cp -q tests/create-key.php "$container":/tmp/create-key.php
docker cp -q tests/checkout.php "$container":/tmp/checkout.php
docker cp -q tests/fixtures/api.php "$container":/tmp/shiplico-api.php
docker exec "$container" chown -R www-data: modules/shiplico modules/mondialrelay modules/colissimo

console prestashop:module install mondialrelay >/dev/null
console prestashop:module install colissimo >/dev/null
expect 'the module installs' "$(console prestashop:module install shiplico)" 'succe'

host=$(docker exec "$container" printenv PS_DOMAIN)
key=$(docker exec -u www-data "$container" php /tmp/create-key.php)
expect 'the points of Mondial Relay are readable' "$(read_points 'shiplico_mondial_relay?display=[id_order,selected_relay_num]')" 'selected_relay_num:012345'
expect 'the orders of Colissimo are readable' "$(read_points 'shiplico_colissimo_orders?display=[id_order,id_colissimo_pickup_point]&filter[id_order]=[2]')" 'id_colissimo_pickup_point:1'
expect 'the points of Colissimo are readable' "$(read_points 'shiplico_colissimo_points?display=[id,colissimo_id]&filter[id]=[1]')" 'colissimo_id:767600'
expect 'the points cannot be changed' "$(docker exec "$container" curl -s -o /dev/null -w '%{http_code}' -X PUT -d '<prestashop/>' -u "$key:" "http://localhost/api/shiplico_mondial_relay/1" -H "Host: $host")" '405'
checkout() { docker exec -u www-data "$container" php -d memory_limit=512M /tmp/checkout.php "$@" 2>/dev/null; }
secret=whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw
docker exec "$container" sh -c 'rm -f /tmp/shiplico-*.json; echo "<?php define(\"SHIPLICO_API_URL\", \"http://localhost:8123\");" > config/defines_custom.inc.php'
docker exec -d -u www-data "$container" php -S localhost:8123 /tmp/shiplico-api.php
sleep 1
connection=$(checkout connect)
expect 'a wrong key is explained' "$connection" 'The API key is unknown.'
expect 'the key connects the shop' "$connection" 'The shop is connected to Shiplico.'
expect 'Shiplico tells the changes to the shop' "$connection" '"events":["delivery_modes.updated"]'
prices=$(checkout prices)
expect 'the checkout shows the price of the cart' "$prices" '1: Tracked delivery 9.90 / 9.90'
expect 'the price follows the weight' "$prices" '2: Tracked delivery 14.90 / 14.90'
expect 'a mode that does not fit is hidden' "$prices" '9: nothing'
expect 'the price contains the taxes' "$(checkout taxes)" '1: Tracked delivery 9.90 / 8.25'
expect 'the buyer can pay with this carrier' "$(checkout payments)" 'same'
checkout rename
expect 'a wrong signature is refused' "$(checkout webhook whsec_d3Jvbmc= "$host")" '401'
expect 'the webhook is received' "$(checkout webhook $secret "$host")" '204'
prices=$(checkout prices)
expect 'the carrier has the new name' "$prices" 'Fast delivery 9.90'
expect 'a new mode has its carrier' "$prices" 'Second 9.90'
checkout delete
expect 'an old copy is read again' "$(checkout expire)" '1: Fast delivery 9.90 / 8.25'
expect 'a deleted mode loses its carrier' "$(checkout left)" 'carriers: 1'

expect 'the module uninstalls' "$(console prestashop:module uninstall shiplico)" 'succe'
expect 'the uninstallation leaves nothing' "$(checkout left)" 'carriers: 0, settings: 0'

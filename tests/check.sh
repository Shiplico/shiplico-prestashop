#!/bin/sh
# Installs the module in a running PrestaShop container, then reads the points: tests/check.sh <container>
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
expect 'the module uninstalls' "$(console prestashop:module uninstall shiplico)" 'succe'

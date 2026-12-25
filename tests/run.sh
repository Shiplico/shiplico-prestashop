#!/bin/sh
# Starts a new PrestaShop, checks the module in it, then removes it: tests/run.sh 8.2
set -eu
version=$1
name=shiplico-prestashop-test
cd "$(dirname "$0")"

clean() { docker rm -f $name $name-db >/dev/null 2>&1 || true; docker network rm $name >/dev/null 2>&1 || true; }
trap clean EXIT
clean

docker network create $name >/dev/null
docker run -d --name $name-db --network $name -e MARIADB_ROOT_PASSWORD=root -e MARIADB_DATABASE=prestashop mariadb:10.6 >/dev/null
docker run -d --name $name --network $name -e DB_SERVER=$name-db -e DB_PASSWD=root -e PS_INSTALL_AUTO=1 -e PS_DOMAIN=localhost \
    -e PS_FOLDER_ADMIN=admin-dev -e PS_FOLDER_INSTALL=installed "prestashop/prestashop:$version-apache" >/dev/null

echo "Installing PrestaShop $version"
i=0
until docker exec $name curl -sf -o /dev/null http://localhost/; do
    i=$((i + 1))
    if [ $i -gt 120 ]; then docker logs $name | tail -n 30; exit 1; fi
    sleep 5
done
./check.sh $name

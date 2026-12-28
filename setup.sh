#!/usr/bin/env bash
# First-time setup of the project on a new computer. Run once: bash setup.sh
# Local development only. See README.md.
set -euo pipefail
cd "$(dirname "$0")"

DB_BACKUP=backup/db.sql.gz
MEDIA_BACKUP=backup/media.tar.gz

step() { printf '\n==> %s\n' "$1"; }
fail() { printf '\nERROR: %s\n' "$1" >&2; exit 1; }
random_hex() { od -An -N16 -tx1 /dev/urandom | tr -d ' \n'; }
db_query() { docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -N -uroot "$MYSQL_DATABASE"'; }
magento() { docker compose exec -T -u www-data web php bin/magento "$@"; }

step "1/7 Checking"
docker compose version >/dev/null 2>&1 || fail "Install Docker with Docker Compose first."
docker info >/dev/null 2>&1 || fail "Docker is not running, or your user cannot use it."
[ ! -f app/etc/env.php ] || fail "This project is already set up. Start it with: docker compose up -d (if setup stopped halfway, see Problems in README.md)"
[ -f "$DB_BACKUP" ] || fail "Missing $DB_BACKUP. Ask the project owner for it."
[ -f "$MEDIA_BACKUP" ] || fail "Missing $MEDIA_BACKUP. Ask the project owner for it."

step "2/7 Creating .env"
if [ ! -f .env ]; then
    sed -e "s/^HOST_UID=.*/HOST_UID=$(id -u)/" \
        -e "s/^HOST_GID=.*/HOST_GID=$(id -g)/" \
        -e "s/^DB_PASSWORD=.*/DB_PASSWORD=$(random_hex)/" \
        -e "s/^DB_ROOT_PASSWORD=.*/DB_ROOT_PASSWORD=$(random_hex)/" \
        .env.example > .env
fi
. ./.env

# The same project name in another folder would share, and overwrite, its database.
other_folder=$(docker ps -a --filter "label=com.docker.compose.project=$COMPOSE_PROJECT_NAME" \
    --format '{{.Label "com.docker.compose.project.working_dir"}}' | grep -vxF "$PWD" | head -n 1 || true)
[ -z "$other_folder" ] || fail "Docker already runs this project from $other_folder. Change COMPOSE_PROJECT_NAME and the ports in .env."

step "3/7 Magento keys"
if [ ! -f auth.json ]; then
    echo "Get free keys at https://commercemarketplace.adobe.com > My Profile > Access Keys"
    read -rp "Public key: " public_key
    read -rsp "Private key (hidden while you type): " private_key
    echo
    [[ "$public_key" =~ ^[0-9a-f]{32}$ && "$private_key" =~ ^[0-9a-f]{32}$ ]] || fail "Each key must be 32 letters and numbers."
    (umask 077 && printf '{"http-basic":{"repo.magento.com":{"username":"%s","password":"%s"}}}\n' \
        "$public_key" "$private_key" > auth.json)
fi

step "4/7 Building Docker and downloading Magento (this can take a while)"
docker compose build
docker compose run --rm --no-deps -T -u www-data -e COMPOSER_HOME=/tmp/composer web \
    composer install --no-interaction --no-progress

step "5/7 Loading the database and images"
docker compose up -d --wait db opensearch mailpit web
table_count=$(echo "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE();" | db_query)
[ "$table_count" = 0 ] || fail "The database is not empty. To delete it and start again: docker compose down -v, then bash setup.sh"
gunzip -c "$DB_BACKUP" | db_query
tar xzf "$MEDIA_BACKUP"

step "6/7 Connecting Magento to Docker"
db_query <<SQL
UPDATE core_config_data SET value = 'http://localhost:${WEB_PORT}/'
 WHERE path IN ('web/unsecure/base_url', 'web/secure/base_url') AND scope = 'default';
UPDATE core_config_data SET value = 'http://wholesale.localhost:${WEB_PORT}/'
 WHERE path IN ('web/unsecure/base_url', 'web/secure/base_url') AND scope = 'websites'
   AND scope_id = (SELECT website_id FROM store_website WHERE code = 'wholesale');
INSERT INTO core_config_data (scope, scope_id, path, value) VALUES
 ('default', 0, 'catalog/search/opensearch_server_hostname', 'opensearch'),
 ('default', 0, 'system/smtp/host', 'mailpit')
 ON DUPLICATE KEY UPDATE value = VALUES(value);
SQL

cat > app/etc/env.php <<PHP
<?php
return [
    'backend' => ['frontName' => 'admin_b2b'],
    'crypt' => ['key' => '$(random_hex)'],
    'db' => [
        'table_prefix' => '',
        'connection' => [
            'default' => [
                'host' => 'db',
                'dbname' => '${DB_NAME}',
                'username' => '${DB_USER}',
                'password' => '${DB_PASSWORD}',
                'model' => 'mysql4',
                'engine' => 'innodb',
                'initStatements' => 'SET NAMES utf8;',
                'active' => '1',
            ],
        ],
    ],
    'resource' => ['default_setup' => ['connection' => 'default']],
    'x-frame-options' => 'SAMEORIGIN',
    'MAGE_MODE' => 'default',
    'session' => ['save' => 'files'],
    'lock' => ['provider' => 'db'],
    'directories' => ['document_root_is_pub' => true],
    'cache_types' => [
        'config' => 1,
        'layout' => 1,
        'block_html' => 1,
        'collections' => 1,
        'reflection' => 1,
        'db_ddl' => 1,
        'compiled_config' => 1,
        'eav' => 1,
        'customer_notification' => 1,
        'config_integration' => 1,
        'config_integration_api' => 1,
        'full_page' => 1,
        'config_webservice' => 1,
        'translate' => 1,
    ],
    'downloadable_domains' => ['localhost'],
    'install' => ['date' => '$(LC_ALL=C date -u '+%a, %d %b %Y %H:%M:%S +0000')'],
];
PHP

step "7/7 Preparing the shop"
magento setup:upgrade
magento indexer:reindex
magento cache:flush
docker compose up -d

cat <<DONE

Done. The first page load can take a few minutes.
  Retail:     http://localhost:${WEB_PORT}
  Wholesale:  http://wholesale.localhost:${WEB_PORT}
  Admin:      http://localhost:${WEB_PORT}/admin_b2b
  Emails:     http://localhost:${MAILPIT_PORT}

Next time, start it with: docker compose up -d
DONE

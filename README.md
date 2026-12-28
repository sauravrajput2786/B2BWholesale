# B2BWholesale

A Magento 2.4.6 shop that sells laptops and computer accessories, with two websites and one admin:

- **Retail:** for normal customers
- **Wholesale:** for approved businesses, with 30% off when they buy 10 or more of a product

Everything runs in Docker. This setup is for local development only.

## What you need

- Git
- Docker with Docker Compose
- Your own free Magento keys: sign in at [Adobe Commerce Marketplace](https://commercemarketplace.adobe.com), then **My Profile > Access Keys**
- Two files from the project owner:
  - `db.sql.gz`: products, pages and settings
  - `media.tar.gz`: images

On Windows, run all commands inside WSL 2.

## First-time setup

**1. Download the code**

```bash
git clone https://github.com/sauravrajput2786/B2BWholesale.git
cd B2BWholesale
```

**2. Add the two files**

```bash
mkdir -p backup
```

Copy the two files into the `backup` folder. Git ignores them.

**3. Run the setup script**

```bash
bash setup.sh
```

It asks for your Magento public and private key, runs `composer install` to download Magento, and does the rest. Run it only once.

## Open the shop

| Page | Link |
|---|---|
| Retail | http://localhost:8002 |
| Wholesale | http://wholesale.localhost:8002 |
| Admin | http://localhost:8002/admin_b2b |
| Test emails (Mailpit) | http://localhost:8026 |

To create your own admin login (choose your own values):

```bash
docker compose exec -u www-data web php bin/magento admin:user:create
```

## Daily use

```bash
docker compose up -d      # start
docker compose stop       # stop
docker compose logs cron  # see the scheduled jobs
```

After you pull new code (if `composer.lock` changed, first run `docker compose exec -u www-data web composer install`):

```bash
docker compose exec -u www-data web php bin/magento setup:upgrade
docker compose exec -u www-data web php bin/magento cache:flush
```

**Careful:** `docker compose down -v` deletes the database.

## Problems

- **"port is already allocated":** change `WEB_PORT`, `DB_PORT` or `MAILPIT_PORT` in `.env`. If setup already finished, keep `WEB_PORT` as it is, because the shop links are saved in the database.
- **The keys are refused:** delete `auth.json` and run `bash setup.sh` again.
- **Setup stopped halfway:** run `docker compose down -v`, delete `app/etc/env.php` if it exists, then run `bash setup.sh` again. This deletes the local database and loads the backup again.
- **`wholesale.localhost` does not open:** add `127.0.0.1 wholesale.localhost` to your hosts file.

## For the project owner: make the backup files

```bash
mkdir -p backup
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --no-tablespaces "$MYSQL_DATABASE"' | gzip > backup/db.sql.gz
tar czf backup/media.tar.gz --exclude=pub/media/catalog/product/cache --exclude=pub/media/tmp pub/media
```

The database and images contain customer data. Send the files privately and never add them to Git.

## Custom code

- `app/code/B2B/WholesaleCustomer`: wholesale sign-up, approval and header location
- `app/code/B2B/WholesalePricing`: wholesale price and minimum quantity
- `app/code/B2B/HomeWidgets`: home page sections
- `app/code/B2B/ReviewAutoApprove`: customer reviews
- `app/design/frontend/B2B`: Retail and Wholesale themes

Project plans and status are in `docs/`.

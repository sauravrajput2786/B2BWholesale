#!/bin/sh
# Calls Magento cron every minute.
# Catalog rule prices are saved only up to tomorrow, and Magento renews them at 1 AM.
# A laptop is often off at that time, so also renew them once per day and on start.
last_day=""
while true; do
    today=$(date +%F)
    if [ "$today" != "$last_day" ]; then
        php bin/magento indexer:reindex catalogrule_rule && last_day="$today"
    fi
    php bin/magento cron:run
    sleep 60
done

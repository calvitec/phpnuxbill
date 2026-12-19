#!/bin/sh
# Run PHPNuxBill cron every minute in the background, then start Apache.
(
  cd /var/www/html/system || exit 1
  n=0
  while true; do
    su -s /bin/sh www-data -c "php cron.php" >/dev/null 2>&1
    n=$((n+1))
    if [ $((n % 60)) -eq 0 ]; then
      su -s /bin/sh www-data -c "php cron_reminder.php" >/dev/null 2>&1
    fi
    sleep 60
  done
) &
exec apache2-foreground

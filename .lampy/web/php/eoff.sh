#!/bin/sh

sed -i "s/display_errors = On/display_errors = Off/" /usr/local/etc/php/php.ini

[ -e /eon ] && rm /eon
pkill -USR2 php-fpm
touch /eoff

echo "PHP error display is off. 🌑"


#!/bin/sh

sed -i "s/display_errors = Off/display_errors = On/" /usr/local/etc/php/php.ini

[ -e /eoff ] && rm /eoff
pkill -USR2 php-fpm
touch /eon

echo "PHP error display is on. 🌕"


#!/bin/sh

xdebug_ini="/usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini"
xdebug_version=$(php --ri xdebug | grep -i version | awk '{print $3}')
xdebug_major_version=$(echo $xdebug_version | cut -d '.' -f 1)

if [ "$xdebug_major_version" -eq 3 ]; then
    sed -i 's/xdebug.start_with_request=.*/xdebug.start_with_request=no/' $xdebug_ini
elif [ "$xdebug_major_version" -eq 2 ]; then
    sed -i 's/xdebug.remote_enable=.*/xdebug.remote_enable=Off/' $xdebug_ini
    sed -i 's/xdebug.remote_autostart=.*/xdebug.remote_autostart=Off/' $xdebug_ini
else
    echo 'Xdebug version not supported.'
    exit 1
fi

[ -e /xon ] && rm /xon
pkill -USR2 php-fpm
touch /xoff
echo "Xdebug(${xdebug_version}) is off. 🌑"


#!/bin/sh

xdebug_ini="/usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini"
xdebug_version=$(php --ri xdebug | grep -i version | awk '{print $3}')
xdebug_major_version=$(echo $xdebug_version | cut -d '.' -f 1)

if [ "$xdebug_major_version" -eq 3 ]; then
  sed -i 's/xdebug.start_with_request=.*/xdebug.start_with_request=yes/' $xdebug_ini
elif [ "$xdebug_major_version" -eq 2 ]; then
  if ! grep -q 'xdebug.remote_enable' $xdebug_ini; then echo 'xdebug.remote_enable=' >> $xdebug_ini; fi
  if ! grep -q 'xdebug.remote_autostart' $xdebug_ini; then echo 'xdebug.remote_autostart=' >> $xdebug_ini; fi
  if ! grep -q 'xdebug.remote_host' $xdebug_ini; then echo 'xdebug.remote_host=host.docker.internal' >> $xdebug_ini; fi
  if ! grep -q 'xdebug.remote_port' $xdebug_ini; then echo 'xdebug.remote_port=9003' >> $xdebug_ini; fi
  sed -i 's/xdebug.remote_enable=.*/xdebug.remote_enable=On/' $xdebug_ini
  sed -i 's/xdebug.remote_autostart=.*/xdebug.remote_autostart=On/' $xdebug_ini
else
  echo 'Xdebug version not supported.'
  exit 1
fi

[ -e /xoff ] && rm /xoff
pkill -USR2 php-fpm
touch /xon
echo "Xdebug(${xdebug_version}) is on. 🌕"


#!/bin/sh

# port fowarding for mysql
  if [ -n "$PORT_FORWARD_MYSQL" ]; then
  local_port=$(echo $PORT_FORWARD_MYSQL | cut -d':' -f1)
  remote_dest=$(echo $PORT_FORWARD_MYSQL | cut -d':' -f2)
  socat TCP-LISTEN:$local_port,reuseaddr,fork TCP:$remote_dest:$local_port &
fi

# port fowarding for postgres
  if [ -n "$PORT_FORWARD_POSTGRES" ]; then
  local_port=$(echo $PORT_FORWARD_POSTGRES | cut -d':' -f1)
  remote_dest=$(echo $PORT_FORWARD_POSTGRES | cut -d':' -f2)
  socat TCP-LISTEN:$local_port,reuseaddr,fork TCP:$remote_dest:$local_port &
fi

# MySQL socket link
ln -s /var/run/mysqld/mysqld.sock /tmp/mysql.sock

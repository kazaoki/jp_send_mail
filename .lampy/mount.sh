#!/bin/sh

# Symbolic link for /WORKING
if [ -n "$MOUNTS" ]; then
  IFS=';'
  for mount in $MOUNTS; do
    src=$(echo "$mount" | cut -d':' -f1)
    dest=$(echo "$mount" | cut -d':' -f2)
    new_src=$(echo "$src" | sed 's|^\.\./|/WORKING/|') # ../ → /WORKING/ に置き換え
    mkdir -p $(dirname "$dest")
    if [ -e "$dest" ]; then
      mv "$dest" "$dest.org"
    fi
    ln -s "$new_src" "$dest"
  done
fi


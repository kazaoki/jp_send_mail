#!/bin/bash

# Remote directory
REMOTE_DIRECTORY=/html

# Local directory (as httpd container mount volumes)
LOCAL_DIRECTORY=/WORKING/html

# Options
COMMON_OPT=" \
    --parallel=3 \
    --no-perms \
    --verbose=0 \
    --exclude-glob='.editorconfig' \
    --exclude-glob='.git/' \
    --exclude-glob='.github/' \
    --exclude-glob='.git*' \
    --exclude-glob='.DS_Store' \
    --exclude-glob='Thumbs.db' \
    --exclude-glob='*.wpress' \
    --exclude-glob='*.core' \
    --exclude='^.well-known/' \
"
    # --exclude-glob='uploads/' \
    # --exclude='^pre/' \

# information show
echo ''
if [ "${DRYRUN:-0}" == "1" ]; then
  DRYRUN="--dry-run"
  echo -e '\033[1;33m=== ドライラン ===\033[0m\n'
fi
echo -e "FTP remote host: \033[1m$MIRROR_FTP_HOST\033[0m\n"
echo -e "[LOCAL]$LOCAL_DIRECTORY ⬅️  [REMOTE]$REMOTE_DIRECTORY\n"

# -- normal FTP connection
lftp -u "$MIRROR_FTP_USER","$MIRROR_FTP_PASS" $MIRROR_FTP_HOST -e "
    set ftp:charset UTF-8;
    set file:charset UTF-8;
    set sftp:connect-program 'ssh -o StrictHostKeyChecking=no -o UserKnownHostsFile=/dev/null';
    set ftp:list-options -a;
    set ssl:verify-certificate no;
    mirror $DRYRUN --delete $COMMON_OPT $REMOTE_DIRECTORY $LOCAL_DIRECTORY;
    close;
    exit;
"

# # -- with key (need ppk->pem by PuTTYgen:Export OpenSSH key)
# lftp $MIRROR_FTP_HOST -e "
#     # set ftp:charset sjis;
#     set ftp:list-options -a;
#     set ssl:verify-certificate no;
#     set sftp:connect-program 'ssh -a -x -i $MIRROR_FTP_KEY';
#     mirror $DRYRUN --delete $COMMON_OPT $REMOTE_DIRECTORY $LOCAL_DIRECTORY;
#     close;
#     exit;
# "

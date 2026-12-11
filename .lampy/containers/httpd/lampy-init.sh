#!/bin/sh

# Document root change
sed -i 's|DocumentRoot "/usr/local/apache2/htdocs"|DocumentRoot "/var/www/html"|' /usr/local/apache2/conf/httpd.conf
sed -i 's|DocumentRoot "/usr/local/apache2/htdocs"|DocumentRoot "/var/www/html"|' /usr/local/apache2/conf/extra/httpd-ssl.conf
sed -i 's|<Directory "/usr/local/apache2/htdocs">|<Directory "/var/www/html">|' /usr/local/apache2/conf/httpd.conf

# Logging settings
sed -i 's|^\(TransferLog .*\)|#\1|' /usr/local/apache2/conf/extra/httpd-ssl.conf
echo "SetEnvIfNoCase Request_URI \"\.(gif|jpg|jpeg|jpe|png|webp|css|js|ico|woff|woff2|map|svg)$\" resourcefiles" >> /usr/local/apache2/conf/httpd.conf
sed -i "s|CustomLog /proc/self/fd/1 common.*$|CustomLog /proc/self/fd/1 combined env\=\!resourcefiles|" /usr/local/apache2/conf/httpd.conf
sed -i 's|^\(.*"%t %h %{SSL_PROTOCOL}x %{SSL_CIPHER}x \\"%r\\" %b".*\)|combined env\=\!resourcefiles|' /usr/local/apache2/conf/extra/httpd-ssl.conf

# Enable SSI
if [ -n "$ENABLE_SSI" ]; then
echo 'LoadModule include_module modules/mod_include.so' >> /usr/local/apache2/conf/httpd.conf
fi

# Enable mod_actions
echo 'LoadModule actions_module modules/mod_actions.so' >> /usr/local/apache2/conf/httpd.conf

# Base setting
cat <<EOL >> /usr/local/apache2/conf/httpd.conf

LoadModule cgi_module modules/mod_cgi.so

<IfModule mod_env.c>
  PassEnv LAMPY_MODE
  PassEnv LAMPMAN_MODE
</IfModule>

<Directory "/var/www/html">
  Options -Indexes +ExecCGI
  DirectoryIndex index.php index.cgi index.html
  Header set X-Lampy-Mode "%{LAMPY_MODE}e"
  AddHandler cgi-script .cgi

  # // for SSI
  # Options +Includes
  # AddOutputFilter INCLUDES .html

</Directory>
EOL

if [ -n "$RUN_ON_HTML" ]; then
  cat <<EOL >> /usr/local/apache2/conf/httpd.conf
  # fpr PHP-FPM
  <FilesMatch \.(php|html)$>
    SetHandler "proxy:fcgi://php:9000"
  </FilesMatch>
EOL
else
  cat <<EOL >> /usr/local/apache2/conf/httpd.conf
  # fpr PHP-FPM
  <FilesMatch \.php$>
    SetHandler "proxy:fcgi://php:9000"
  </FilesMatch>
EOL
fi

# run Maildev
if [ "$START_MAILDEV" = "1" ]; then
  cat <<EOL >> /usr/local/apache2/conf/httpd.conf
# for Maildev
Listen 9981
<VirtualHost *:9981>
  ServerName localhost
  SSLEngine on
  SSLCertificateFile /usr/local/apache2/conf/server.crt
  SSLCertificateKeyFile /usr/local/apache2/conf/server.key
  ProxyRequests Off
  ProxyPass / http://maildev:1080/
  ProxyPassReverse / http://maildev:1080/
  <Proxy *>
      Require all granted
  </Proxy>
  CustomLog /dev/null common
</VirtualHost>
EOL
fi

# run Adminer
if [ "$START_ADMINER" = "1" ]; then
  cat <<EOL >> /usr/local/apache2/conf/httpd.conf
# for Adminer
Listen 8864
<VirtualHost *:8864>
  ServerName localhost
  SSLEngine on
  SSLCertificateFile /usr/local/apache2/conf/server.crt
  SSLCertificateKeyFile /usr/local/apache2/conf/server.key
  ProxyRequests Off
  ProxyPass / http://adminer:8080/
  ProxyPassReverse / http://adminer:8080/
  <Proxy *>
    Require all granted
  </Proxy>
  CustomLog /dev/null common
</VirtualHost>
EOL
fi

# sendmail relay for CGI/Perl
cat <<EOL >> /etc/msmtprc
defaults
auth           off
tls            off
logfile        /var/log/msmtp.log

account default
host maildev
port 1025
from sender@example.com
EOL
chmod 644 /etc/msmtprc
ln -sf $(which msmtp) /usr/sbin/sendmail

# Dummy module load
cp /lampy/containers/httpd/mod_dummy.so /usr/local/apache2/modules/
echo 'LoadModule dummy_module modules/mod_dummy.so' >> /usr/local/apache2/conf/httpd.conf

# 環境変数HTTPS=on にする
echo 'SetEnvIf Request_URI ".*" HTTPS=on' >> /usr/local/apache2/conf/httpd.conf

# https://test.localhost の設定
# cat <<EOL >> /usr/local/apache2/conf/httpd.conf
# <VirtualHost *:80>
#     ServerName test.localhost
#     DocumentRoot /var/test/html
#     # HTTPSへ自動転送したい場合は以下を追記（任意）
#     # RewriteEngine On
#     # RewriteCond %{HTTPS} off
#     # RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [R=301,L]
#     <Directory "/var/test/html">
#         Options Indexes FollowSymLinks
#         AllowOverride All
#         Require all granted
#         DirectoryIndex index.php index.html
#     </Directory>
# </VirtualHost>
# <VirtualHost *:443>
#     ServerName test.localhost
#     DocumentRoot /var/test/html
#     SSLEngine on
#     # httpd.conf内の既存設定に合わせたパス
#     SSLCertificateFile /usr/local/apache2/conf/server.crt
#     SSLCertificateKeyFile /usr/local/apache2/conf/server.key
#     <Directory "/var/test/html">
#         Options Indexes FollowSymLinks
#         AllowOverride All
#         Require all granted
#         DirectoryIndex index.php index.html
#     </Directory>
# </VirtualHost>
# EOL

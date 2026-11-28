FROM httpd:alpine

RUN apk add --update --no-cache sed openssl perl-cgi perl-dbi perl-dbd-mysql perl-dbd-pg tzdata msmtp
RUN cp /usr/share/zoneinfo/Asia/Tokyo /etc/localtime && echo "Asia/Tokyo" > /etc/timezone
RUN openssl req -x509 -nodes -days 365 -newkey rsa:2048 -keyout /usr/local/apache2/conf/server.key -out /usr/local/apache2/conf/server.crt -subj "/CN=localhost"

RUN sed -i \
    -e 's/^#\(Include .*httpd-ssl.conf\)/\1/' \
    -e 's/^#\(LoadModule .*mod_ssl.so\)/\1/' \
    -e 's/^#\(LoadModule .*mod_socache_shmcb.so\)/\1/' \
    -e 's/^#\(LoadModule .*mod_proxy.so\)/\1/' \
    -e 's/^#\(LoadModule .*mod_rewrite.so\)/\1/' \
    -e 's/^#\(LoadModule .*mod_proxy_fcgi.so\)/\1/' \
    -e 's/^#\(LoadModule .*mod_proxy_http.so\)/\1/' \
    -e 's/^#\(ServerName www\.example\.com\:80\)/\1/' \
    -e 's/Options Indexes FollowSymLinks/Options FollowSymLinks/' \
    -e 's/AllowOverride None/AllowOverride All/' \
    -e 's/^[[:space:]]*ScriptAlias[[:space:]]*\/cgi-bin\/.*/#&/' \
    -e '/<Directory "\/usr\/local\/apache2\/cgi-bin">/,/<\/Directory>/s/^/#/' \
    /usr/local/apache2/conf/httpd.conf

WORKDIR /var/www/html


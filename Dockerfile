FROM alpine:3.24 AS runtime

RUN apk add --no-cache apache2 ca-certificates \
    php84 php84-apache2 php84-ctype php84-mbstring php84-opcache \
    php84-openssl php84-pdo_pgsql php84-session

FROM runtime AS dependencies

RUN apk add --no-cache composer php84-curl php84-iconv php84-phar php84-tokenizer unzip
WORKDIR /build
COPY composer.json composer.lock ./
RUN php84 /usr/bin/composer.phar install --no-dev --no-interaction --no-progress --prefer-dist --no-autoloader
COPY app/ app/
RUN php84 /usr/bin/composer.phar dump-autoload --no-dev --optimize

FROM runtime

# libpq also looks under HOME for optional client certificates after Apache drops privileges.
ENV APP_ENV=production \
    HOME=/var/www/farmtech \
    PORT=10000 \
    PGSSLROOTCERT=/etc/ssl/certs/ca-certificates.crt
WORKDIR /var/www/farmtech

COPY docker/apache.conf /etc/apache2/conf.d/farmtech.conf
COPY docker/php.ini /etc/php84/conf.d/99-farmtech.ini
RUN sed -i \
        -e 's/^Listen 80$/Listen 0.0.0.0:${PORT}/' \
        -e 's/^#LoadModule rewrite_module/LoadModule rewrite_module/' \
        -e 's|^DocumentRoot .*|DocumentRoot /var/www/farmtech/public|' \
        -e '/^[[:space:]]*ScriptAlias /d' \
        -e 's|^ErrorLog .*|ErrorLog /dev/stderr|' \
        -e 's|CustomLog logs/access.log combined|CustomLog /dev/stdout combined|' \
        /etc/apache2/httpd.conf \
    && rm /etc/apache2/conf.d/info.conf /etc/apache2/conf.d/userdir.conf \
    && mkdir -p public /run/apache2 \
    && install -d -m 0700 -o apache -g apache storage/private storage/sessions \
    && httpd -t

COPY --from=dependencies /build/vendor/ vendor/
COPY app/ app/
COPY bootstrap/ bootstrap/
COPY config/ config/
COPY public/ public/
COPY resources/ resources/
COPY routes/ routes/

EXPOSE 10000
CMD ["httpd", "-D", "FOREGROUND"]

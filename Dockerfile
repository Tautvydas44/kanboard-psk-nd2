FROM kanboard/kanboard:v1.2.54
ENTRYPOINT []
HEALTHCHECK NONE
RUN apk add --no-cache --upgrade php84 php84-common php84-tokenizer php84-xmlreader php84-phar php84-pecl-pcov php84-fileinfo php84-intl php84-sodium && printf 'opcache.jit=off\npcov.enabled=0\n' > /etc/php84/conf.d/zz-nd.ini
COPY tools/composer.phar /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
WORKDIR /work
COPY kanboard/composer.* ./
RUN mkdir -p app && php /usr/local/bin/composer install --no-plugins --no-scripts --no-progress --prefer-dist
WORKDIR /tools
COPY tools/composer.* ./
RUN php /usr/local/bin/composer install --no-plugins --no-scripts --no-progress --prefer-dist
WORKDIR /work

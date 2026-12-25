FROM node:current-alpine AS frontend
WORKDIR /app

RUN apk update && apk add yarn && mkdir public

COPY package.json yarn.lock webpack.config.js ./
COPY assets assets

RUN yarn install && yarn build

# Dockerfile
FROM php:8.5-alpine

COPY --from=ghcr.io/mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/

RUN install-php-extensions bcmath intl opcache zip sockets && \
    apk del --no-cache ${PHPIZE_DEPS} ${BUILD_DEPENDS}

WORKDIR /app

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
COPY --from=ghcr.io/roadrunner-server/roadrunner:3.5.1 /usr/bin/rr /usr/local/bin/rr

COPY composer.json composer.lock ./

RUN composer install --no-dev --no-scripts --prefer-dist --no-progress --no-interaction

COPY . .

COPY --from=frontend /app/public/build /app/public/build

ENV APP_ENV=prod \
    APP_TZ=UTC \
    DATABASE_FILE=/data/data.db

VOLUME /data

RUN chmod +x entrypoint.sh && \
    composer dump-autoload --optimize && \
    composer check-platform-reqs

RUN ln -s  /app/entrypoint.sh /entrypoint.sh # backwards compat


LABEL org.opencontainers.image.source=https://github.com/chazzbg/adguardhome-schedule

HEALTHCHECK CMD curl -f http://localhost:2114/health?plugin=http || exit 1

ENTRYPOINT ["ash","/app/entrypoint.sh"]

EXPOSE 8080

CMD ["rr", "serve",".rr.yaml"]
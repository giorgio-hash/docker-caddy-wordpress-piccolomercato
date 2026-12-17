ARG WORDPRESS_VERSION=7.2.0

FROM node:24-alpine AS theme-css
WORKDIR /theme
COPY theme/piccolo-mercato/package.json theme/piccolo-mercato/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY theme/piccolo-mercato/ ./
RUN npm run build

FROM wordpress:${WORDPRESS_VERSION}-php8.2-apache AS theme-php
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /theme
COPY theme/piccolo-mercato/composer.json theme/piccolo-mercato/composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader

FROM wordpress:${WORDPRESS_VERSION}-php8.2-apache
ARG WORDPRESS_VERSION
ARG WOOCOMMERCE_VERSION=11.3.1
ARG WP_CLI_VERSION=2.12.0

WORKDIR /usr/src/wordpress

# Use the packaged application as the document root, with uploads on their own volume.
RUN set -eux; \
    find /etc/apache2 -name '*.conf' -type f -exec sed -ri 's!/var/www/html!/usr/src/wordpress!g' {} +; \
    printf '%s\n' '<Directory /usr/src/wordpress>' '    AllowOverride All' '    Require all granted' '</Directory>' > /etc/apache2/conf-available/piccolomercato.conf; \
    a2enmod rewrite; \
    a2enconf piccolomercato; \
    install -d -o www-data -g www-data wp-content/uploads wp-content/languages/plugins; \
    curl -fsSL "https://downloads.wordpress.org/plugin/woocommerce.${WOOCOMMERCE_VERSION}.zip" -o /tmp/woocommerce.zip; \
    php -r '$zip = new ZipArchive(); if ($zip->open("/tmp/woocommerce.zip") !== true || !$zip->extractTo("wp-content/plugins")) { exit(1); }'; \
    rm /tmp/woocommerce.zip; \
    chown -R www-data:www-data wp-content/plugins/woocommerce; \
    curl -fsSL "https://github.com/wp-cli/wp-cli/releases/download/v${WP_CLI_VERSION}/wp-cli-${WP_CLI_VERSION}.phar" -o /usr/local/bin/wp; \
    chmod 0755 /usr/local/bin/wp; \
    curl -fsSL "https://downloads.wordpress.org/translation/core/${WORDPRESS_VERSION%.*}/it_IT.zip" -o /tmp/core-it.zip; \
    curl -fsSL "https://downloads.wordpress.org/translation/plugin/woocommerce/${WOOCOMMERCE_VERSION}/it_IT.zip" -o /tmp/woocommerce-it.zip; \
    php -r 'foreach (["/tmp/core-it.zip" => "wp-content/languages", "/tmp/woocommerce-it.zip" => "wp-content/languages/plugins"] as $file => $dir) { $zip = new ZipArchive(); if ($zip->open($file) !== true || !$zip->extractTo($dir)) { exit(1); } }'; \
    rm /tmp/core-it.zip /tmp/woocommerce-it.zip

COPY --chown=www-data:www-data theme/piccolo-mercato/ wp-content/themes/piccolo-mercato/
COPY --from=theme-css --chown=www-data:www-data /theme/assets/theme.css wp-content/themes/piccolo-mercato/assets/theme.css
COPY --from=theme-php --chown=www-data:www-data /theme/vendor/ wp-content/themes/piccolo-mercato/vendor/
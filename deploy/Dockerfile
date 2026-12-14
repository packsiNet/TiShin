# syntax=docker/dockerfile:1
FROM wordpress:7.2-php8.5-apache

ARG WOOCOMMERCE_VERSION=11.3.1
ARG ELEMENTOR_VERSION=4.4.0
ARG WP_CLI_VERSION=2.12.0
ARG RELEASE_SHA=local

RUN set -eux; \
    php -r 'exit(extension_loaded("intl") && class_exists("ZipArchive") ? 0 : 1);'; \
    mkdir -p /srv/wordpress /srv/wordpress/wp-content/languages/plugins; \
    cp -a /usr/src/wordpress/. /srv/wordpress/; \
    cp /usr/src/wordpress/wp-config-docker.php /srv/wordpress/wp-config.php; \
    rm -f /srv/wordpress/wp-content/plugins/hello.php; \
    curl --fail --silent --show-error --location --retry 3 -o /tmp/woocommerce.zip \
        "https://downloads.wordpress.org/plugin/woocommerce.${WOOCOMMERCE_VERSION}.zip"; \
    curl --fail --silent --show-error --location --retry 3 -o /tmp/elementor.zip \
        "https://downloads.wordpress.org/plugin/elementor.${ELEMENTOR_VERSION}.zip"; \
    curl --fail --silent --show-error --location --retry 3 -o /tmp/fa-core.zip \
        https://downloads.wordpress.org/translation/core/7.2/fa_IR.zip; \
    curl --fail --silent --show-error --location --retry 3 -o /tmp/fa-woocommerce.zip \
        "https://downloads.wordpress.org/translation/plugin/woocommerce/${WOOCOMMERCE_VERSION}/fa_IR.zip"; \
    php -r 'for ($i = 1; $i < count($argv); $i += 2) { $zip = new ZipArchive(); if (true !== $zip->open($argv[$i]) || !$zip->extractTo($argv[$i + 1])) { exit(1); } $zip->close(); }' \
        /tmp/woocommerce.zip /srv/wordpress/wp-content/plugins \
        /tmp/elementor.zip /srv/wordpress/wp-content/plugins \
        /tmp/fa-core.zip /srv/wordpress/wp-content/languages \
        /tmp/fa-woocommerce.zip /srv/wordpress/wp-content/languages/plugins; \
    rm -f /tmp/woocommerce.zip /tmp/elementor.zip /tmp/fa-core.zip /tmp/fa-woocommerce.zip; \
    curl --fail --silent --show-error --location --retry 3 -o /usr/local/bin/wp \
        "https://github.com/wp-cli/wp-cli/releases/download/v${WP_CLI_VERSION}/wp-cli-${WP_CLI_VERSION}.phar"; \
    chmod 0755 /usr/local/bin/wp; \
    wp --allow-root --version; \
    install -d -o www-data -g www-data /srv/wordpress/wp-content/uploads; \
    mkdir -p /srv/wordpress/.well-known; \
    chown -R root:root /srv/wordpress; \
    chown www-data:www-data /srv/wordpress/wp-content/uploads; \
    printf '%s\n' "$RELEASE_SHA" > /srv/wordpress/.well-known/tishin-release

RUN set -eux; \
    case "$(uname -m)" in \
        x86_64) loader_arch=x86-64 ;; \
        aarch64) loader_arch=aarch64 ;; \
        *) echo "No Rokhsar ionCube loader for $(uname -m)" >&2; exit 1 ;; \
    esac; \
    curl --fail --silent --show-error --location --retry 3 -o /tmp/ioncube.tar.gz \
        "https://downloads.ioncube.com/loader_downloads/ioncube_loaders_lin_${loader_arch}.tar.gz"; \
    loader="ioncube_loader_lin_$(php -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;').so"; \
    install -d /usr/local/lib/ioncube; \
    tar -xzf /tmp/ioncube.tar.gz -C /usr/local/lib/ioncube --strip-components=1 "ioncube/$loader"; \
    printf 'zend_extension=/usr/local/lib/ioncube/%s\n' "$loader" > /usr/local/etc/php/conf.d/00-ioncube.ini; \
    rm /tmp/ioncube.tar.gz; \
    php -r 'exit(function_exists("ioncube_loader_version") ? 0 : 1);'

COPY deploy/php.ini /usr/local/etc/php/conf.d/tishin.ini
COPY deploy/wordpress.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/wordpress.htaccess /srv/wordpress/.htaccess
COPY --chmod=755 deploy/initialize.sh /usr/local/bin/tishin-initialize
COPY deploy/provision.php /usr/local/share/tishin/provision.php
COPY wp-content/ /srv/wordpress/wp-content/

WORKDIR /srv/wordpress

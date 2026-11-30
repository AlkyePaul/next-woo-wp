FROM wordpress:latest

# Labels for GitHub Container Registry
LABEL org.opencontainers.image.source="https://github.com/AlkyePaul/next-woo-wp"
LABEL org.opencontainers.image.description="WordPress with WooCommerce for headless Next.js"
LABEL org.opencontainers.image.licenses="MIT"

# Install WP-CLI
RUN curl -O https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar \
    && chmod +x wp-cli.phar \
    && mv wp-cli.phar /usr/local/bin/wp

# Copy the suite plugins and theme to a staging location (the volume overwrites
# /var/www/html). Build context: the repo root (docker build -f docker/Dockerfile .)
COPY plugins /usr/src/next-woo/plugins
COPY themes /usr/src/next-woo/themes

# Copy the setup scripts
COPY docker/setup.sh /usr/local/bin/setup-wordpress.sh
COPY docker/entrypoint.sh /usr/local/bin/custom-entrypoint.sh
COPY docker/apache2-foreground-wrapper.sh /usr/local/bin/apache2-foreground-wrapper.sh
RUN chmod +x /usr/local/bin/setup-wordpress.sh /usr/local/bin/custom-entrypoint.sh /usr/local/bin/apache2-foreground-wrapper.sh

ENTRYPOINT ["/usr/local/bin/custom-entrypoint.sh"]
CMD ["apache2-foreground-wrapper.sh"]

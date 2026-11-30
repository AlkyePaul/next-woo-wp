#!/bin/bash

# Copy plugin and theme from staging to WordPress (after volume is mounted)
copy_custom_files() {
    # Wait for WordPress files to be ready
    while [ ! -d /var/www/html/wp-content/plugins ]; do
        sleep 2
    done

    # Copy the suite plugins and theme if not already present (later versions
    # arrive through the Next Woo updater, from GitHub Releases)
    for src in /usr/src/next-woo/plugins/* /usr/src/next-woo/themes/*; do
        kind=$(basename "$(dirname "$src")")
        dest="/var/www/html/wp-content/$kind/$(basename "$src")"
        if [ ! -d "$dest" ]; then
            echo "Installing $(basename "$src") ($kind)..."
            cp -r "$src" "$dest"
            chown -R www-data:www-data "$dest"
        fi
    done

    # Create robots.txt to block all crawlers (Next.js is the public site)
    echo "Creating robots.txt..."
    cat > /var/www/html/robots.txt << 'EOF'
User-agent: *
Disallow: /
EOF
    chown www-data:www-data /var/www/html/robots.txt

    # Run the setup script
    /usr/local/bin/setup-wordpress.sh
}

# Run copy and setup in background after a delay
(sleep 10 && copy_custom_files) &

# Run the original WordPress entrypoint
exec docker-entrypoint.sh "$@"

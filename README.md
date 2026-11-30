# next-woo-wp

The WordPress/WooCommerce side of every **next-woo** storefront (`wine-travel-next-woo`, `open-travel-next-woo`, …): one set of plugins and one theme, released together.

**Rule: every backend runs the same code. Only data differs between projects.**
If a project needs something different, make it a setting, a WordPress filter or content. Don't fork a plugin.

## Contents

| Folder | What it does |
|---|---|
| `plugins/next-woo` | Core. Updates the whole suite from GitHub Releases. `GET /wp-json/next-woo/v1/info` returns the installed versions. |
| `plugins/next-tours` | Product type `tour`: departures/open dates, pricing models, bookings, on-request orders, multilingual e-mails, digital tours with access codes, destinations. |
| `plugins/next-i18n` | Translations (DeepL) of posts, products and tour texts for the storefront locales. |
| `plugins/next-faq` | FAQ post type with the `home` / `product` lists. |
| `plugins/next-revalidate` | Webhook to the storefront's `/api/revalidate` on content changes. |
| `plugins/next-headless-admin` | Simpler wp-admin sidebar for a headless shop (admins only). |
| `themes/nextjs-headless` | Redirects the WordPress front end to the storefront. |
| `docker/` | WordPress + WooCommerce image with the suite preinstalled (local dev / Railway). |

## What differs per project (data only)

- **WooCommerce:** products, categories (experience categories, `destinazioni/{iso}`), shipping/tax/payment settings
- **Next Tours settings, destination content, FAQs**
- **Next i18n:** DeepL key and target languages
- **Next Revalidate:** storefront URL and webhook secret
- **`wp-config.php`:** `NEXT_WOO_UPDATE_REPO` / `NEXT_WOO_GITHUB_TOKEN` if needed

Project-specific *wording* in wp-admin goes through filters, e.g. `next_tours_destination_labels`, `next_tours_destinations_root`, `next_tours_admin_menu_parent`, `next_headless_siteground_menus`. The storefront's own copy lives in the storefront repo (`messages/*.json`).

## Versions and releases

All plugins and the theme share **one version**, the one in `VERSION`. A release ships them all, even the ones that didn't change. This way "backend 2.3.0" always means the same code everywhere.

```bash
node scripts/version.mjs 2.1.0   # sets VERSION, plugin headers, *_VERSION constants, theme
# add a "## [2.1.0]" section to CHANGELOG.md
git commit -am "Release 2.1.0" && git tag v2.1.0 && git push --follow-tags
```

When the tag is pushed, `.github/workflows/release.yml` checks the PHP syntax and that every file has the tag's version. It then builds `dist/{slug}.zip` and publishes the GitHub Release. Sites with **Next Woo** active see it as a normal WordPress update within 6 hours, or straight away with Dashboard → Updates → *Check again*.

Semver applies to what the storefronts consume (REST fields, Store API params, webhook payload):
- **patch:** fixes
- **minor:** new fields/features; old ones keep working
- **major:** something removed or renamed. Keep a deprecated alias for at least one minor version first (example: `destination.grapes` → `destination.highlights` in 2.0).

## New site

1. Install WooCommerce.
2. Upload the zips from the latest release. Activate `next-woo` first, then the others, then the `nextjs-headless` theme.
3. Enter the data listed above.
4. Storefront `.env`: `WORDPRESS_URL`, WooCommerce keys, `WORDPRESS_WEBHOOK_SECRET`.

From then on, updates come through wp-admin. No FTP, no copying plugin folders between projects.

Local/Docker: `docker build -f docker/Dockerfile -t next-woo-wordpress .`

## Development

Edit only here, never in a storefront repo. Without local PHP, check syntax with `npx php-parser` or push and let CI run `php -l` on PHP 7.4 and 8.3.

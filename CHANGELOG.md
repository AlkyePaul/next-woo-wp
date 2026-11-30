# Changelog

One version for the whole suite. See README → "Versions and releases".

## [2.1.0] - 2026-11-30

### Added
- **next-i18n:** source language is a setting (Settings → Next i18n → *Lingua sorgente*, default `it`), plus the `next_i18n_source_locale` filter. A project can write its WordPress content in Spanish or English, and DeepL translates from that language.

### Changed
- **next-i18n:** admin text says "source text" instead of "Italian". `Next_I18n::SOURCE_LOCALE` is deprecated; use `Next_I18n::source_locale()`.

## [2.0.0] - 2026-11-30

First release as a standalone suite. Before this, each plugin was copied into its storefront repo with its own version.

### Added
- **next-woo** (core): updates all suite plugins and the theme from GitHub Releases; `GET /wp-json/next-woo/v1/info` returns the installed versions.
- `next_tours_destination_labels` filter for the destination edit-screen labels.
- Release workflow (zips per plugin/theme), CI (PHP 7.4/8.3 syntax, version check), Docker image with the whole suite.

### Changed
- **One version** for all plugins and the theme (2.0.0).
- **next-tours:** destination field `grapes` → `highlights`, with generic labels. Old term meta is read transparently. REST writes still accept `grapes`, and REST reads still return `grapes` as a **deprecated alias** (to be removed in 3.0).
- **next-tours:** the admin menu parent defaults to WooCommerce. Next Headless Admin moves it through `next_tours_admin_menu_parent`.
- **headless-admin-menu → next-headless-admin:** new folder and name, `l7s_` prefix → `next_ham_`. The SiteGround filter is now `next_headless_siteground_menus`. Admin page slugs changed from `l7s-…` to `next-ham-…`.
- **Docker:** installs and activates the whole suite. Revalidate settings now use the plugin's real option (`next_revalidation_settings`).

### Removed
- The old upstream copy of next-revalidate (it sent a different payload than the storefronts expect).

### Upgrading an existing site
1. Upload and activate `next-woo`, then update the other plugins from the 2.0.0 zips.
2. **Deactivate and delete `headless-admin-menu`**, then install and activate `next-headless-admin`. Both active at once would rearrange the menu twice.

# Changelog

One version for the whole suite. See README → "Versions and releases".

## [2.3.0] - 2026-11-30

### Added
- **next-tours:** optional **"Prezzo pieno (barrato)"** in the pricing tab (`pricing.compare_price`). When it is above the "from" price, the product's regular price becomes the full price and its sale price the "from" price, so listings show the discount. It is never charged: bookings are still priced by the pricing model. Exposed as `tour.pricing.compare_price` (empty when there is no discount).

## [2.2.0] - 2026-11-30

### Added
- **next-tours: digital tours.** New tour kind `digital` (*Tour digitale*) with an "Accesso" section on the product: game key, play link (`{lang}`, `{code}`), send time.
  - When the order is paid, each digital line gets one access code. The code is valid **only for that product, only on the booked day**, on any number of devices.
  - The code is e-mailed on the booked day at the send time (immediately if that time has passed), in the customer's language. It goes through Action Scheduler.
  - Cancelled, refunded or failed orders revoke their codes. The order box lists the codes and has buttons to send now, re-send, revoke or restore each one.
  - `POST /wp-json/next-tours/v1/access/verify` lets the game app check a code server-to-server. It needs the `X-Next-Access-Key` header; the key is in WooCommerce → Settings → Products → Tour.
- **next-tours: multilingual e-mails.** Customer e-mails go out in the language the customer used on the storefront.
  - The storefront sends the language as order meta `_next_locale`.
  - Subject, heading and text of every booking e-mail can be edited per language on the new **Testi email** screen. Built-in defaults exist in it/en/es, and DeepL can fill the empty languages.
- **next-tours:** new **booked** e-mail, sent when payment is received. It replaces WooCommerce's processing/completed/on-hold customer e-mails for orders with bookings.
- **next-tours:** every customer e-mail lists the bookings in one layout, with these details translated:
  - date, participants, units, extras
  - meeting point, what to bring
  - the product's new **"Testo nell’email di conferma"** field (translatable)
  - for digital tours, when the code will arrive

### Changed
- **next-tours:** booking e-mails no longer use WooCommerce's subject/heading/additional-content fields; those settings keep only on/off, format and recipients.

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

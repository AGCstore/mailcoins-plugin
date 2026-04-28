# MailCoins Plugin

A WordPress plugin for MailCoins (AGC Store) that powers:

- **Mail-in coin appraisal flow** — a shortcode-driven form (`[mailcoins_mail_in_form]`) with AJAX submit, honeypot, email notification, and per-submission tracking IDs.
- **Mail-in submissions** — every submission is stored as an admin-only `mc_mailin_submission` post with a printable label / QR page for staff.
- **Store locations** — a `mc_location` custom post type with address / hours / contact metadata, archive + single templates, and `LocalBusiness`/`CoinDealer` JSON-LD.
- **Learning Center** — a `mc_coin_guide` CPT with a `mc_coin_topic` taxonomy, archive + single templates, and `Article` JSON-LD.
- **FAQ blocks** — `[mailcoins_faq]` / `[mailcoins_faq_item]` shortcodes that render accessible Q&A with `FAQPage` JSON-LD.
- **Settings screen** — top-level admin page for notification email, business name, tracking URL pattern, and QR endpoint.
- **SEO module** — meta description, canonical, and JSON-LD for the post types above.
- **Nav module** — registers a `mailcoins_primary` menu location and provides a `[mailcoins_breadcrumbs]` shortcode.
- **Assets module** — enqueues `assets/css/mailcoins.css` and `assets/js/mailcoins.js` only on pages that need them.

## File layout

```
mailcoins-plugin.php
includes/
  class-mailcoins-plugin.php
  class-mailcoins-mail-in.php
  class-mailcoins-locations.php
  class-mailcoins-learning-center.php
  class-mailcoins-seo.php
  class-mailcoins-nav.php
  class-mailcoins-assets.php
  class-mailcoins-settings.php
  class-mailcoins-faq.php
  class-mailcoins-submissions.php
templates/
  page-mail-in.php
  single-mc_location.php
  archive-mc_location.php
  single-mc_coin_guide.php
  archive-mc_coin_guide.php
assets/
  css/mailcoins.css
  js/mailcoins.js
data/
  locations.json
  coin-guides-sample.json
```

## Installation

1. Copy this directory into `wp-content/plugins/` and activate **MailCoins** in the WordPress admin.
2. Activation registers the `mc_location` and `mc_coin_guide` CPTs and flushes rewrite rules.

## Mail-in form

Drop the shortcode anywhere on a page or post:

```
[mailcoins_mail_in_form]
```

Or flag a page as the dedicated mail-in landing page by setting the post meta `_mailcoins_mail_in_page` to `1`. The plugin will use `templates/page-mail-in.php` for that page.

Recipient is filterable:

```php
add_filter( 'mailcoins_mail_in_recipient', function() {
    return 'appraisals@mailcoins.com';
} );
```

## Templates

Themes can override any template by placing a file with the same name under `mailcoins/` in the theme (e.g. `your-theme/mailcoins/single-mc_location.php`).

## Seed data

`data/locations.json` and `data/coin-guides-sample.json` ship with sample content (Alpharetta + Johns Creek; the 1932 Washington Quarter and a bullion-vs-numismatic primer). Admin-only, nonce-protected importers exist:

- `admin-post.php?action=mailcoins_seed_locations` (with `_wpnonce` for `mailcoins_seed_locations`)
- `admin-post.php?action=mailcoins_seed_guides` (with `_wpnonce` for `mailcoins_seed_guides`)

## FAQ shortcodes

```
[mailcoins_faq heading="Common questions"]
  [mailcoins_faq_item q="How long does an appraisal take?"]
    Most mail-in submissions are appraised within 3-5 business days.
  [/mailcoins_faq_item]
  [mailcoins_faq_item q="Do you pay for return shipping?"]
    Yes — if you decline our offer, we return your coins free of charge.
  [/mailcoins_faq_item]
[/mailcoins_faq]
```

The plugin emits `FAQPage` JSON-LD in the page footer for any FAQ items rendered on the current view.

## Settings

`MailCoins → Settings` exposes:

- **Business name** — used in JSON-LD output and label headers.
- **Mail-in notification email** — overrides the `mailcoins_mail_in_recipient` filter.
- **Tracking URL pattern** — `{code}` placeholder; controls what the QR points to.
- **QR code image endpoint** — `{code}` placeholder; defaults to `api.qrserver.com`.

## Mail-in tracking & labels

Each successful mail-in submission creates a private `mc_mailin_submission` post with a unique tracking ID (`MC-XXXXXXX`). The customer-facing success message and the staff notification email both include the ID. From the submission edit screen, **Print label** opens a printable page with the tracking ID and a QR code.

## Status

v0.2.0. Next up: deeper customer-facing tracking page, additional CPT REST endpoints, and Gutenberg block versions of the existing shortcodes.

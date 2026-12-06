# Supplied Helanak logos — theme 0.7.14

Update in theme 0.7.17: the Persian footer uses the unchanged name-only SVG plus the editable Persian slogan «برای شروع قشنگ‌ترین قصه زندگی». The default English footer retains the original full SVG with “Life's Sweetest Beginning”. A custom English slogan uses the name-only SVG and real text. Homepage kicker defaults are «برای شروع قشنگ‌ترین قصه زندگی...» and “Life's Sweetest Beginning...”. Both text fields are available in WooCommerce → Bilingual content. Release `helanak-release-20261206-175340-cd1fc6` verified 109 theme files and unchanged production content/settings; Persian/English checks passed at 1440, 390 and 320px. Original logo artwork remains unchanged. The sections below document the original 0.7.14 branding release.

## Scope and choices

Use the six supplied SVG/PNG files, without redesigning the approved artwork. Original copies and SHA-256 hashes are in `assets/brand/originals/` and `assets/brand/manifest.json`. The Persian handoff guide is `assets/brand/README.md`.

| Placement | Variant | CSS size |
|---|---|---|
| Desktop header | Symbol, beside the configured name for the current language | 50px wide, natural ratio |
| Header at 1024px and narrower | Symbol, beside the configured localized name | 44px wide, natural ratio; home link at least 44px tall |
| Desktop footer | Original symbol + name + slogan | 280px wide, natural ratio |
| Footer at 782px and narrower | Same complete logo | 260px wide, natural ratio; wraps independently of E-Namad |
| WordPress login | Original symbol + name, without slogan | 190 × 132px containing box |
| WooCommerce email fallback | Symbol + name, without slogan | 180px wide; transparent 360 × 250px PNG |
| Browser/device icons | Symbol centered on a cream square | SVG; ICO with 16/32/48px frames; PNG 16/32/48/180/192/270/512px |

The original stacked wordmark would be too small in the low header. The footer has room for the original slogan. Email uses PNG for compatibility. SVG artwork remains byte-identical to the supplied SVGs; only the square favicon adds a background and surrounding space. The logo remains orange `#FF4E00`; the square canvas is `#FAF1DE`.

## Implementation

`Helanak_Theme_Branding` owns presentation fallbacks for site icons, the login logo and WooCommerce email logos. Explicit custom-logo, site-icon and email-logo settings retain priority. No option updates or database migrations are required. The header uses the appropriate part of the existing bilingual configured site name, without introducing translation strings.

The theme footer retains the E-Namad link and image attributes. Existing animation assets and scripts, gallery behavior and commerce logic remain unchanged. Core stays at 0.3.5.

`tools/prepare-brand-assets.py` preserves sources, checks the SVG element/attribute set and renders web PNGs through the existing owned browser CLI. It writes the transparent logo fallbacks and square icon exports, then builds an ICO container. This is format conversion of approved artwork, without image generation or external uploads.

## Validation

- PHP lint passed for `functions.php`, `header.php`, `footer.php` and the new branding class; `git diff --check` passed.
- Local browser checks passed: Persian at 1440/1024/768/390/320px, English at 1440/390/320px, plus login at 1440/390px. Natural image ratios, loaded images, readable site names, minimum link height, icon links and absence of horizontal overflow were checked. Mobile menus retain product category links and close with Escape.
- Local WordPress/WooCommerce checks passed for all icon URLs, preservation of a configured custom icon/email logo, both localized names, and a rendered email preview without sending mail. The email logo rendered at 180 × 125px from a 360 × 250px PNG.
- Original file hashes and all raster dimensions were verified; the ICO contains 16/32/48px frames. Header, footer, login, email and square-icon screenshots were visually inspected.

Private screenshots and runtime reports are in `.local/audit/brand-2026-12-06/`. The reusable handoff is `.local/artifacts/helanak-brand-kit-20261206.zip`, with originals, web exports, manifest and Persian usage guide.

## Production

Theme 0.7.14 was deployed in `helanak-release-20261205-205041-c32395` after a fresh production database/configuration/theme backup. Two preceding preparation attempts stopped on hosting connection errors before replacing production code. The successful staged copy matched the reviewed package; only five existing theme files changed and seventeen branding files were added. There were no removed files.

Production verification passed for all 108 theme files plus all 19 unchanged Core files. The ten character SVGs, all existing JavaScript and all WooCommerce overrides remained byte-identical. `wp-config.php` and `.htaccess` matched the fresh backup. Production posts, terms, metadata, comments, prices and 248 existing store settings were unchanged; no preview or test data was imported.

Public browser checks passed for the same eight Persian/English viewport cases and two login cases used locally. Additional mobile checks passed on product, category, shop and empty-cart pages, using links discovered from the live homepage. All fifteen public branding assets returned HTTP 200 through normal HTTPS certificate validation and matched the local SHA-256 hashes. Raster dimensions and image content types were checked. Private evidence is in `.local/audit/brand-2026-12-06/` and `.local/deployments/helanak-release-20261205-205041-c32395/`. The prior live theme is retained in the private server release backup for rollback.

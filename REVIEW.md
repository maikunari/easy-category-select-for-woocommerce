# Review: wordpress.org submission prep (branch arjuna/easy-category-select-org-rename-headers)

Reviewed the three rename/header/readme commits (7dde893, 320c6c6, 8cf8e90) against the brief, via
independent correctness, security, and spec-adherence passes plus direct verification. Per the
reviewer role, no fixes were applied — findings only.

## What is solid (verified)

- Display name is "Easy Category Select for WooCommerce"; main file, slug, and Text Domain are all
  byte-identical `easy-category-select-for-woocommerce` (`easy-category-select-for-woocommerce.php:3,11`).
  Slug no longer begins with "woo" — Guideline 17 satisfied.
- Both user-facing strings are gettext-wrapped with the correct domain
  (`easy-category-select-for-woocommerce.php:60-61`); no untranslated user-facing strings remain
  (the rest of the inline JS is selectors/CSS only).
- License / License URI headers present in the plugin header (lines 9-10) and readme (lines 8-9).
- The plugin persists nothing (no options, transients, or meta — grep confirms zero writes), so no
  stored keys could have been broken by the rename.
- `README.txt` → `readme.txt` was a clean `git mv` (R100 in 7dde893); readme starts with
  `=== Easy Category Select for WooCommerce ===`, all required headers appear in order, the short
  description is 100 chars, and Description/Installation/FAQ/Screenshots/Changelog sections exist.
- Readme claims match the actual code; `json_encode` → `wp_json_encode`, ABSPATH guard, and
  `is_wp_error` guards are correct hardening. JS behavior is byte-identical to the original apart
  from the i18n substitutions. Braces/quotes/PHP tags balance (no PHP binary available; verified by
  reading). Version 1.0 matches Stable tag 1.0.
- Nothing was pushed; all three commits are local-only and the tree was clean.
- Remaining `woocommerce-easy-category-select` hits are only the GitHub URLs
  (`easy-category-select-for-woocommerce.php:4`, `readme.txt:23`) — intentional, since the repo
  directory could not be renamed.

## MUST-FIX

1. **Stale `Tested up to: 6.0`** — `readme.txt:5`. Carried over from the 2022-era readme; for an
   August 2026 first submission wordpress.org will show "untested with your version" and the review
   team will bounce it. Fix: actually test on the current WordPress release and set that version
   (requires a human with a test site — do not just bump the number).
2. **Plugin Check will reject the escaping pattern** — `easy-category-select-for-woocommerce.php:67`
   (`echo $search_placeholder;`) and `:105` (`echo $path_label;`). The values ARE escaped at
   assignment (lines 60-61), but PCP's `WordPress.Security.EscapeOutput` sniff cannot trace variable
   assignments and flags any bare-variable echo as an ERROR on submission. Fix: move the escaping
   inline into each echo, e.g.
   `echo esc_js( esc_attr__( 'Search categories...', 'easy-category-select-for-woocommerce' ) );`
   and `echo esc_js( __( 'Path:', 'easy-category-select-for-woocommerce' ) );`. Note the
   placeholder additionally sits inside a JS single-quoted string, so it needs `esc_js` on top of
   `esc_attr` anyway (a translation containing a backslash would corrupt the JS string today).
3. **Declared WP range contradicts the dependency header** — `Requires at least: 5.0`
   (`easy-category-select-for-woocommerce.php:12`, `readme.txt:4`) vs `Requires Plugins: woocommerce`
   (line 14), which only works on WP 6.5+. On 5.0-6.4 the WooCommerce dependency is silently
   unenforced. Fix: raise `Requires at least` to 6.5 in both files (simplest), or keep 5.0 and add a
   runtime WooCommerce check.

## SHOULD-FIX

4. **Malformed Screenshots section** — `readme.txt:45-47` contains prose ("No screenshots are
   included in this release.") where the wp.org parser expects a numbered `1. Caption` list matched
   to `assets/screenshot-N.png`. Fix: delete the section until real screenshots exist (screenshots
   would also materially help a first-time review of a UI plugin).
5. **Inline `<script>` via `admin_footer`** — `easy-category-select-for-woocommerce.php:63-111`.
   PCP warns on printed inline scripts; reviewers frequently request
   `wp_enqueue_script()` + `wp_add_inline_script()` (data via `wp_json_encode` as now). Not a hard
   reject for a snippet this small, but cheap goodwill.
6. **Imprecise readme claim** — `readme.txt:21` says the plugin "only loads on the product edit
   screen", but the `$post_type === 'product'` gate (php:27-29) also matches the products list table
   and add-new screens (harmless — the target elements don't exist there). Soften the wording or
   gate on `get_current_screen()`.
7. **`wp_json_encode()` failure hardening** — `easy-category-select-for-woocommerce.php:86` would
   render `var categoryPaths = ;` (JS syntax error) if encoding ever failed. Pre-existing, trivial
   fix: `echo wp_json_encode( $category_paths ) ?: '{}';`.

## Needs the human

- Confirm `Contributors: maikunari` (`readme.txt:2`) is the exact wordpress.org username that will
  own the submission — a mismatch breaks the contributor link.
- The real "Tested up to" value (item 1) requires testing on a live current-WP + WooCommerce site;
  no PHP/WP exists on this machine.
- Optional: rename the GitHub repo to match the new slug for consistency (the old-slug URLs are
  otherwise fine; GitHub redirects renamed repos).

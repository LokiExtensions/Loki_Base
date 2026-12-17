# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.4.1] - 17 December 2026
### Fixed
- Align Loki form keys with MageCookies
- Declare the PCRE runtime dependency
- Discover Loki Base tests on PHPUnit 9 and 10 (#5)
- Always pass store scope to scopeConfig reads
- Bump container template version to 1.4.0

## [1.4.0] - 01 December 2026
### Changed
- BREAKING: `css_classes` of an ancestor block are no longer copied to child blocks rendered via `ChildRenderer`, `BlockRenderer` or `TemplateRenderer`, because CSS classes of a parent template ended up in the child template (and replaced the own `css_classes` of the child). A child block can opt in to inherit them with the `inherit_css_classes` argument (requires `loki/magento2-css-utils` with support for `inherit_css_classes`)

## [1.3.4] - 01 December 2026
### Security
- Messages rendered via `x-safe-html` no longer execute Alpine directives (`x-init`, `@click`, ...): only `href` and `title` on links are kept, and content is inserted via `Alpine.mutateDom()`
- Links in messages only keep `http:`, `https:`, `mailto:` and `tel:` URLs and always get `rel="noopener noreferrer nofollow"`
- `LOKI_FORM_KEY` is taken from the `form_key` cookie (or generated) instead of being stored in full-page-cached HTML
- Exception messages (`lokiComponentException`) are only rendered in developer mode
- The Message store ignores messages with an unknown type or an invalid structure
- A cookie named `__proto__` can no longer inject values into `MageCookies.getAll()` / `get()`
- `MageCookies.set()` and `MageCookies.remove()` reject invalid cookie names
- The `localStorageUpdate` event is only dispatched for the `mage-cache-storage` key

### Fixed
- Global JS variables are escaped with `escapeJs` instead of `escapeUrl`/`escapeHtml`
- The messages timeout is validated in the admin configuration
- Failed responses are ignored when refreshing customer sections
- The Loki_Base ACL resource now appears under Stores > Configuration in the role editor instead of as a top-level node (module now depends on `Magento_Config`)

### Removed
- Global `localStorageTestMerge()` test helper

## [1.3.3] - 13 November 2026
### Fixed
- Cover the live region and the close button name of the messages
- Announce Loki messages to screen readers

## [1.3.2] - 29 October 2026
### Fixed
- Use own block name as uniq ID for non-child blocks

## [1.3.1] - 24 October 2026
### Added
- Add `$ancestorViewModel` to block rendered via `BlockRenderer`, `ChildRenderer` or `TemplateRenderer` (if available)

### Fixed
- Pressing Escape only removed the first of multiple messages, because the unkeyed `x-for` of the messages component removed the Escape listeners of the remaining messages while re-rendering
- ACL resource `Loki_Base::config` is now a child of `Magento_Backend::admin` instead of a top-level sibling of it, which broke integration ACL resolution and hid it from restricted admin roles
- `MageCookies.getAll()` no longer truncates cookie values containing `=` (e.g. Cookiebot `CookieConsent`)
- Playwright test no longer depends on a checkout or catalog product (fails in CI)
- `script-container.phtml` fatal "Undefined variable $childRenderer" when `Loki_Components` is not installed: `LokiScript` now assigns its own `ChildRenderer`
- Message store argument `skip_cookies` was ignored, because `fetchCookies` was based on `skip_local_storage`
- Invalid (non-array) `mage-messages` cookie was not ignored, due to a wrong `instanceof Array` check
- `MageCookies.remove()` did not remove cookies set with a cookie domain (the default, when no domain is configured Magento uses the current host)
- Loki Alpine.js was loaded a second time on Hyvä pages with only `Loki_Base`, breaking the Alpine components of the theme
- `AbstractRenderer::populateBlock()` fatal when no ancestor block was set
- `MageCookies.set()` added the `secure` flag based on the HttpOnly setting, so browsers silently dropped every cookie on non-HTTPS pages. The `secure` flag is now only added on secure connections
- `ChildRenderer::any()` and `ChildRenderer::all()` skipped group children and containers that have an alias (`as`), because the layout name was passed to `getChildHtml()` as alias
- `ChildRenderer::get()` did not transfer ancestor properties (like `css_classes`) to the child block
- `AbstractRenderer::populateBlock()` ignored the given ancestor block for the ancestor block, ancestor view model and uniq ID, and used a stale ancestor of a previous call instead
- Messages in the `messages` localStorage section (including those stored with `saveMessage()`) were never shown, because the `LocalStorage` store was initialized before the `Message` store listened to its init event
- LocalStorage sections invalidated by the server via the `section_data_ids` cookie were not purged
- LocalStorage store crashed on invalid stored JSON
- One malformed URI-encoded cookie broke all of `MageCookies`
- `MageCookies.set()` deleted cookies immediately with a cookie lifetime of 0 (browser session)
- `x-safe-html` allowed `javascript:` links with different casing or whitespace, as well as `vbscript:` and `data:` links
- `defer` argument of the Loki Alpine.js block had no effect (the script is still deferred by default)
- Messages data ID was set in the future, doubling the section lifetime

## [1.3.0] - 28 August 2026
### Fixed
- Render containers via `ChildRenderer::html()` as well

### Added
- Add new `ChildRenderer::any()` to allow for both `as` and `group` child references

## [1.2.2] - 12 August 2026
### Fixed
- Rename `alpine-csp.js` to `alpine-csp.min.js` to avoid `jshrink` issue
- Add Loki icon to store configuration
- Change `Text` factory to constructor method
- Guard `MageCookies.getAll()` against non-JSON cookies @Maksold

## [1.2.1] - 08 August 2026
### Security
- Rewrite `x-html` to `x-text` because of CSP

## [1.2.0] - 06 August 2026
### Fixed
- Add new container `loki.script.post`
- Add message CSS class that is compatible with admin panel

## [1.1.29] - 21 May 2026
### Fixed
- Make sure multiple calls to `refresh()` do not trigger multiple AJAX calls

## [1.1.28] - 08 May 2026
### Fixed
- Fix bug in Alpine localStorage when it is out of sync

## [1.1.27] - 06 May 2026
### Fixed
- Move data-child-name attribute to `LokiCheckout_Core` observer

## [1.1.26] - 06 May 2026
### Fixed
- Add `data-child-name` attribute to blocks rendered via ChildRenderer

## [1.1.25] - 06 May 2026
### Fixed
- Do not reset sortOrder because of other mechanisms using previous values
- Reset sortOrder of childRenderer to avoid negatives

## [1.1.24] - 28 March 2026
- Move TransferableAncestorBlockProperties from components to base

## [1.1.23] - 27 March 2026
### Fixed
- Allow properties of ancestor block to populate child block

## [1.1.22] - 02 March 2026
### Fixed
- Fix infinite loop and page freeze caused by async Alpine.effect
- Messages with timeout 0 were removed right away, instead of kept forever

## [1.1.21] - 25 February 2026
### Fixed
- Make call to LocalStorage.get async

## [1.1.20] - 19 February 2026
### Fixed
- Better way of rendering containers via ChildRenderer::all()
- Remove trailing slash from `customer/section/load` URL

## [1.1.19] - 16 February 2026
### Fixed
- Make `Alpine.store('LocalStorage').get()` and `refresh()` asynchronous

## [1.1.18] - 12 February 2026
### Fixed
- Allow PHP Config to read from current store level
- Allow filtering of child blocks by prefix
- Add ancestor block to children

## [1.1.17] - 23 January 2026
### Fixed
- Prevent empty cookie from causing JS error

## [1.1.16] - 12 January 2026
### Fixed
- Remove debugging console log
- Add new GitHub Action workflows
- Copy generic CI/CD files
- Copy generic CI/CD files

## [1.1.15] - 06 January 2026
### Fixed
- Disable messages if `MageOS_AlpineMessages` is enabled

## [1.1.14] - 19 December 2025
### Fixed
- Upgrade tests
- Cleanup duplicates in CHANGELOG

## [1.1.13] - 11 December 2025
### Fixed
- Move dependency ComponentViewModelInterface from `Loki_Base` to `Loki_Components`

## [1.1.12] - 11 December 2025
### Fixed
- Rename `LOKI_BASE_URL` to `BASE_URL`

## [1.1.11] - 21 November 2025
### Fixed
- Add compatibility with `MageOS_AlpineLoader`
- Replace `$block->getChildHtml()` with `$childRenderer->all()` including better sorting
- Automatically sync localStorage.setItem to Alpine store

## [1.1.10] - 12 November 2025
### Fixed
- Make sure component scripts are loaded after all other scripts

## [1.1.9] - 12 November 2025
### Fixed
- Rename LokiMessageStore to Message
- Only load MageCookies if `MageOS_AlpineLocalStorage` is not enabled
- Fix wrong template variable
- Rename LokiLocalStorage to LocalStorage
- Check for duplicate `MageOS_AlpineLocalStorage`
- Move layout that is duplicate to Mage-OS Alpine to separate handles
- Remove temporarily Tailwind LESS attempt

## [1.1.8] - 03 November 2025
### Fixed
- Change z-index for messages from 100 to 5
- Update composer keywords

## [1.1.7] - 22 October 2025
### Fixed
- Do not escape `$css()` with `escapeHtmlAttr()` but `escapeHtml()`

## [1.1.6] - 09 October 2025
### Fixed
- Adjust messages under Luma from z-index:300 to 100 to prevent clash with minicart

## [1.1.5] - 08 October 2025
### Fixed
- Remove cookies by stripping all non-relevant cookie parts
- Change messages to position:sticky in Luma

## [1.1.4] - 07 October 2025
### Fixed
- Allow for JS translations of dates

## [1.1.3] - 30 September 2025
### Fixed
- Use new LOKI_THEME_URL variable in JS

## [1.1.2] - 30 September 2025
### Fixed
- Remove block cache lifetime

## [1.1.1] - 29 September 2025
### Fixed
- When removing cookies, ignore the domain-value

## [1.1.0] - 23 September 2025
### Added
- Add Loki Component exception as complex message
- Move messages timeout configuration from `Loki_Components` to `Loki_Base`
- Add custom Block class that adds layout-name to cache key info
- Move frontend assets to base to allow for admin features
- Add custom event "loki:init:localstorage-store"

### Fixed
- Remove redundant CSS classes from icon containers
- Reset message timeout to 5000
- Rename `loki.script` from container to block to allow caching
- Skip handling messages via cookies and localStorage under Hyva
- Rewrite transfer of global messages from components to be a lot simpler
- Rename loki-directive to loki.script.directive
- Rename loki-store to loki.script.store
- Rename loki-components to loki.script.component
- Rename loki-component-types to loki.script.component-type
- Rename loki-component-partials to loki.script.component-partial
- Cleanup duplicate containers, move to `Loki_Base`

## [1.0.4] - 17 September 2025
### Fixed
- Re-add styling of buttons

## [1.0.3] - 17 September 2025
### Fixed
- Really move all LESS away from CSS folder

## [1.0.2] - 17 September 2025
### Fixed
- Move experimental LESS sources away from compilation
- Remove console.log message
- Remove dep with `Loki_Components`

## [1.0.1] - 17 September 2025
### Fixed
- Disable Tailwind for LESS for now (experimental)

## [1.0.0] - 17 September 2025
### Fixed
- Add LESS sources
- Prevent weird mage-messages cookie value from breaking things
- New ViewModel
- Properly implement section invalidation from Luma customerData JS
- Always use get('messages') when retrieving message section from store
- Remove expired sections in localStorage
- Remove messages with ESC
- Add box shadow to messages
- Sef long lifetime on `user_allowed_save_cookie` cookie
- Fix CSP compliance of message timeout
- Better notice colors under Luma
- Better API for cookies and messaging
- Fix mobile menu
- Correct padding of message close button under Luma
- Set timeout to 10000
- Move LokiComponents global messages to regular messages template
- Add to both Hyva and Luma
- Add SVG and click button to remove message
- Add close X
- Autoremove messages or double-click to remove
- Copy generic CI/CD files
- Adding all files to git via Yireo Command

## [0.0.1] - 13 September 2025
### Added
- Initial release

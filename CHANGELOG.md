# Changelog

## [Unreleased]

## [1.32.2] - 2026-12-23

### Fixed

- PDF invoices, credit memos and shipments: a discount label too wide for the page (a long cart rule label) is no longer cut off on the left; it wraps onto as many lines as it needs, with the amount on the last line. A label that fits stays on one line.
- The HTTP client's User-Agent carries 1.32.2.

## [1.32.1] - 2026-12-09

### Changed

- Author identity and contact details (name Mihai-Călin SIMION, smcstylus@gmail.com, www.smcstylus.com); single author.
- The About pages and the SMCstylus Modules page show one author: the second card "SMCstylus Dev Team" is removed, together with its translation key in the ten `i18n` files.
- The HTTP client's User-Agent carries 1.32.1; the version assertions in the module checks follow.

### Registry

- Registry: a module that is not public is no longer listed.
- Registry: Product Search 1.2.0 (suggestions while typing with a limit on "Load more", "Search in" per field, word-start matching, restrictions by attribute or category, optional price, image and blog posts).
- Registry: SEO Lite 1.11.0 (content template modes, dynamic values in AI templates, visible feedback on the AI result buttons) and Product Shortcodes 1.4.0 (`smc-sc--var_CODE` spans for Custom Variable values).
- Registry: Google Tag Manager 1.5.0 (the Product identifier setting: `item_id` as the numeric product ID or the SKU).
- Registry: Mail Manager 1.0.3 (listed under Marketing & Traffic, every page also in Marketing > Communications).
- Registry: Dashboard 1.16.2 (a Customers to help page with an automatic check of each alert, and an Unassigned tab in the Traffic card).
- Registry: every public module is listed at its identity patch release (version and release date of each, MainCore 1.32.1 included).

### Fixed

- `composer.json` gave 2026-11-16 (the date of 1.30.6) as the release date of 1.32.0; it now gives 2026-11-24, the date in this changelog, so the About page shows the right date.

## [1.32.0] - 2026-11-24

### Added

- The "Admin Redesign" group in the SMCstylus Tools menu (`redesign`, between Security and Development). Admin Studio and Dashboard move there from "Other": both are in the built-in list, and a module that declares `menu_group: other` no longer overrides that list, so released versions of the two land in the new group too. Check: `Test/check-menu-groups.php`.

### Changed

- The HTTP client's User-Agent carries 1.32.0; the version assertions in `check-alert-mailer.php` and `check-static-asset.php` follow.

### Registry

- Registry: Dashboard 1.15.0 (customers to help alerts and the card redesign; requires Main Core 1.28.0).

- Registry: Product Shortcodes 1.3.0 (a span with a fallback text, and shortcodes processed also in the description tab, the meta description and the structured data).

- Registry: Shop Filters 1.1.0 (wishlist hearts with their state on every page, AJAX add/remove), Newsletter Coupon 1.8.1 (no popup for signed-in customers already subscribed).

- Registry: Newsletter Coupon 1.8.0, Reviews 1.2.0, Contact Subjects 1.2.0 (storefront URL keys per store view; require Main Core 1.31.0), Product Attachments 1.5.1.

- Registry: Contact Subjects 1.1.0 (settings per Store View, Help and About pages).

- Registry: Contact Subjects 1.0.1 (subject translation in the email template's store context).

- Registry: Contact Subjects 1.0.0 (required contact subject and customer telephone); RMA 1.3.0 (native pagination of customer requests).

- Registry: SMCstylus Product Icons 1.2.0 (icon size setting; requires Main Core 1.30.6).

- Registry: SMCstylus RMA 1.2.1 (storefront URLs in the language of each store view since 1.2.0, admin tab bar; requires Main Core 1.30.5).

- Registry: SMCstylus Product Add-ons 1.1.0, Product Attachments 1.5.0, Product Icons 1.1.0, Product Feed 1.5.0, Reviews 1.1.0, Newsletter Coupon 1.7.0, CSP Manager 1.3.0, Cron Manager 1.2.0 (admin tab bar; require Main Core 1.30.5).

- Registry: SMCstylus Cron Manager 1.1.2.

- Registry: SMCstylus Gallery 1.1.0; SMCstylus SeoLite up to 1.7.1 (requires Main Core 1.30.2).

- Registry: SMCstylus Gallery 1.0.0 (new, icon `ri-gallery-line`).

- Registry: SMCstylus Mail Manager 1.0.0 (new, icon `ri-mail-settings-line`), then 1.0.1 and 1.0.2.

- Registry: SMCstylus Blog 3.53.0.

- Registry: SMCstylus Native CSV Update Fix 2.2.0, SMCstylus URL Key Fix 1.0.0 (new, icon `ri-link-m`).

- Registry: SMCstylus Product Feed 1.4.0.

- Registry: SMCstylus SeoLite 1.1.0.

- Registry: SMCstylus SeoLite 1.1.1.

- Registry: SMCstylus JS Guard 1.0.1.

- Registry: SMCstylus Address Region Fix 1.0.0 (new, icon `ri-map-pin-line`).

- Registry: SMCstylus Checkout Success Notice 1.0.0 (new, icon `ri-bank-card-line`).

- Registry: SMCstylus Checkout Success Notice 1.0.1.

- Registry: SMCstylus Checkout Success Notice 1.0.2.

- Registry: SMCstylus Shop Filters 1.0.0 (new, icon `ri-equalizer-line`).

- Registry: SMCstylus Dashboard 1.11.0 (requires Main Core 1.28.0).

- Registry: SMCstylus SeoLite 1.2.0 (requires Main Core 1.28.0).

## [1.31.0] - 2026-11-17

### Added

- Localized module pages. A module lists the pages it owns in its own `etc/di.xml` (`SMCstylus\MainCore\Model\Url\LocalizedPages`: the setting that holds the URL key, a default, the native route and optional query) and keeps the key of each page in its own settings, one value per store view. Links built with `getUrl()` for that route (global plugin, so emails too) then come out as `/<key>`, and the new router (frontend, order 24) sends `/<key>` to the native page. The native address keeps working; an empty or invalid key falls back to the module's default. Check: `Test/check-localized-pages.php`.

### Changed

- The HTTP client's User-Agent carries 1.31.0; the version assertions in `check-alert-mailer.php` and `check-static-asset.php` follow.

## [1.30.6] - 2026-11-16

### Fixed

- Icons: an SVG drawn with `stroke="currentColor"` (outline icons) now takes the chosen icon color on its strokes too, not only on its fills.

### Changed

- The HTTP client's User-Agent carries 1.30.6.

## [1.30.5] - 2026-11-14

### Fixed

- Admin: on a module page with the tab bar, the page buttons (Add, Upload…) sat on a second row under the tabs. They now share one row, the buttons on the right; on a narrow screen the buttons wrap under the tabs.

### Changed

- The HTTP client's User-Agent carries 1.30.5.

## [1.30.4] - 2026-11-14

### Added

- Admin: file inputs on every SMCstylus page, settings section and form block look like the admin's own buttons (the chosen file name beside them, hover and keyboard focus states) instead of the browser's native control. Magento's own pages are unchanged; inputs a module already styles itself are left alone.

### Changed

- The HTTP client's User-Agent carries 1.30.4.

## [1.30.3] - 2026-11-14

### Security

- AI: `AbstractDriver::imageUrl()` uses the `D` modifier on both URL patterns, so a URL ending in a newline (`https://cdn.example.com/a.jpg\n`) is refused; before, `$` also matched in front of a trailing newline and such a URL passed.

### Fixed

- Admin menu: the open "SMCstylus Tools" panel scrolls inside the window (`max-height: 100vh`, `overflow-y: auto`), in the submenu and tabs layouts. Before, a module opened near the bottom pushed the rest of the list below the window, and it could not be reached once the menu was fixed. Magento's own menus are unchanged.

### Changed

- The HTTP client's User-Agent carries 1.30.3.
- Registry: SMCstylus Main Core 1.30.3.

## [1.30.2] - 2026-11-14

### Security

- AI: the image URL check is strict, for every provider (`AbstractDriver::imageUrl()`, used by `AiService` and `OpenAiResponses::chatGptImage()`). An image URL must be `https` and its host an ASCII DNS name (`^[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z][a-z0-9-]*$` after one trailing dot is removed, optional port up to 65535). IP literals of any kind (IPv4, IPv6, IPv6 carrying an IPv4, NAT64, 6to4, zone IDs), userinfo, `localhost` / `*.localhost`, `%` or `\` before the path, and a backslash, whitespace or control character anywhere are refused. This closes the 1.30.1 bypasses through percent-encoded, IDN or fullwidth hosts, `\@` and IPv6 forms. `http` URLs are no longer sent to any provider.

### Fixed

- AI: `image_fallback` is matched to `images` by index (fallback *i* is the embedded copy of image *i*). A URL dropped before the call (refused by the check, or not usable by the driver, as on Gemini) is replaced by its fallback straight away. After a refusal (HTTP 400/415/422), each URL is replaced by its own fallback in place, and a data-URI-only retry happens only when some URL has a fallback. `vision` counts what was actually sent.
- AI: after HTTP 413 the fallback is skipped (a larger request would fail again); the next request is text only.
- AI: every refused request is recorded in the AI call log as its own row (its HTTP status, plus "Images refused (N sent); sent again with M image(s) …" or "… without images": counts only, no image data, no provider text). Durations are per request.

### Added

- AI: `image_detail` also takes `original` (Codex `ImageDetail`), sent as `detail` by the OpenAI driver on both paths.

### Changed

- The HTTP client's User-Agent carries 1.30.2.
- Registry: SMCstylus Main Core 1.30.2.

## [1.30.1] - 2026-11-14

### Added

- AI: the ChatGPT subscription now also takes public `https` image URLs (the backend fetches them; a probe on 14.11 measured the same tokens as the same image sent as a data URI). `http` URLs, `localhost` / `*.localhost` hosts, private, loopback, link-local and reserved IP literals (IPv4-mapped IPv6 included) and numeric hosts that are not plain IPs are left out (`OpenAiResponses::chatGptImage()`).
- AI: optional `image_fallback` for `AiService::generate()`: data URIs the caller already holds for its URL images. When the provider refuses a request with URL images (HTTP 400/413/415/422), it is sent once more with the data URIs instead of the URLs, then, if refused again, without images as before. Without `image_fallback` the refusal goes straight to text only, as before.
- AI: `AiService::IMAGES_MAX` (15 000 000 characters): the total of all images of one request; the images that would pass it are dropped before the call. It keeps a request under 20 MB, the smallest provider cap (Gemini inline data).

### Fixed

- AI: `AiService` keeps only the images the driver can send (data URIs for Gemini; data URIs and the allowed `https` URLs for the ChatGPT subscription), so a 400 on a request that ends up without images is no longer sent a second time unchanged.
- AI: `vision` is `true` only when every image the caller gave was sent; one dropped (invalid, too big, over the total, not usable by the driver) gives `false`.

### Changed

- The HTTP client's User-Agent carries 1.30.1.
- Registry: SMCstylus Main Core 1.30.1.

## [1.30.0] - 2026-11-14

### Added

- AI: images over the ChatGPT subscription. `AiService` now sends images to OpenAI when it is connected with the ChatGPT account too. They go as `input_image` parts after the text, the shape Codex uses for user images; this path sends data URIs only (URLs are left out). A model whose catalogue entry lists `input_modalities` without `image` gets the text alone; an entry without the field counts as image-capable, as in Codex. A request the backend refuses with images (HTTP 400/413/415/422) is still sent once more without them.
- AI: optional `image_detail` (`low`, `high` or `auto`) for the OpenAI driver, sent as the image `detail` (low = fewer tokens), on both the subscription and the API-key path.

### Changed

- The HTTP client's User-Agent carries 1.30.0; the version assertions in `check-alert-mailer.php` and `check-static-asset.php` follow. `check-ai-chatgpt.php` covers the subscription request with images (data URI only, detail, refusal fallback, text-only catalogue entry) and `check-ai-drivers.php` the catalogue's `input_modalities`.
- Registry: SMCstylus Main Core 1.30.0.

## [1.29.3] - 2026-11-13

### Fixed

- `OptionText`: country names (country of manufacture and other sources that build names from the locale) now follow the target store view. `withStoreLocale()` also switches the locale resolver (`emulate()`/`revert()`, nested-safe, skipped when it already has the locale), and runs the block with the target store as the current store, so source models that cache options per current store read and save under the target store's key, never the caller's.
- `OptionText`: a bare CLI script (no translate area loaded, placeholder phrase renderer) no longer reloads the translator for nothing; the resolver and store switch still apply.
- `OptionText` docs: DB translations are read for `store_id IN (0, current store)` (the target store while switched), not only store 0; the edge case inside a store emulation of another store with the same locale is documented.

### Changed

- The HTTP client's User-Agent carries 1.29.3; the version assertions in `check-alert-mailer.php` and `check-static-asset.php` follow. `check-option-text.php` covers country of manufacture (fr store, bare CLI and switched, nested, emulated) and the options cache keys.
- Registry: SMCstylus Main Core 1.29.3.

## [1.29.2] - 2026-11-13

### Added

- `OptionText::withStoreLocale(int $storeId, callable $fn): mixed`: runs a whole block with the translator on a store view's locale, so a loop over many entities loads the dictionary twice in all instead of twice per value. `text()` uses it; nested calls see the locale already set and switch nothing.

### Fixed

- `OptionText`: when the translator already has the target store view's locale (the caller's request, a store emulation, an outer `withStoreLocale()`), nothing is switched or reloaded. When a switch is needed, the translator goes back to the area it was using (the design area, which store emulation sets to frontend with the store's theme), not the application's area, so an emulated block (e-mails) keeps its translations; a failing dictionary load still restores the previous locale.
- `OptionText` docs: translations apply once an area's translate part is loaded (web requests, cron, store emulation); only a bare CLI script renders source texts. Without store emulation only module and language-pack phrases and all-store-view DB translations apply, not the target store's theme translations.

### Changed

- The HTTP client's User-Agent carries 1.29.2.
- Registry: SMCstylus Main Core 1.29.2.

## [1.29.1] - 2026-11-13

### Fixed

- OpenAI (API key, JSON answers): a response with `status` `incomplete` or `failed`, or with `incomplete_details.reason`, is `bad_response` naming the reason or `error.code` (for example `max_output_tokens`), never a success with a cut text.
- OpenAI over the ChatGPT subscription: an `error` event stays an error even when `response.completed` follows; non-string codes and reasons are not echoed (no Array-to-string warnings).
- AI call log: a cut or failed answer keeps the token usage the provider reported (`AiException::$tokensIn` / `$tokensOut`).
- `OptionText::text()`: labels a source model builds with `__()` (boolean Yes/No, status, country, custom sources) come in the target store view's locale: the translator is switched to that locale (frontend area) for the read only and switched back afterwards. Labels stored per store view (option tables) need no switch and get none. No full store emulation is done.
- `OptionText::inStore()`: an attribute that had no store set has none again afterwards (was set to null).
- AI model display names are stored on one line (control characters become spaces).

### Changed

- The HTTP client's User-Agent carries 1.29.1.
- Registry: SMCstylus Main Core 1.29.1.

## [1.29.0] - 2026-11-13

### Added

- `Model\Catalog\OptionText`: attribute value texts of a given store view, whatever the current store is (catalog attributes have no store of their own, so their source models otherwise read the current store's labels: the default store view in cron/CLI, admin in the back office). `OptionText::text(AbstractAttribute $attribute, DataObject $entity, int $storeId): string` returns the value as the attribute's frontend model shows it in that store view (select and boolean: the option label, multiselect: the labels joined with ", ", other inputs: the value; empty or unknown: ''). `OptionText::inStore(AbstractAttribute $attribute, int $storeId, callable $read): mixed` runs any read with the attribute set to that store view. Both put the attribute's previous store back afterwards (also when the read throws), since the attribute instance is shared.

### Changed

- AI model lists keep the provider's display name when it differs from the id (up to 100 characters), and the Default Model select shows it with the id: "GPT-6-Luna (gpt-6-luna)". Lists stored before 1.29.0 show ids until their next refresh.
- The HTTP client's User-Agent carries 1.29.0.
- Registry: SMCstylus Main Core 1.29.0.

## [1.28.3] - 2026-11-13

### Fixed

- OpenAI over the ChatGPT subscription: a streamed answer counts only when it ends with `response.completed`. `response.incomplete` (its `incomplete_details.reason`, e.g. `max_output_tokens`), `response.failed` (its `error.code`), an `error` event (its `code`) or a stream cut before any terminal event give `bad_response` naming that cause (well-formed codes only), never a success with a cut text. Stream events are decoded with invalid UTF-8 replaced by U+FFFD instead of being dropped.
- OpenAI over the ChatGPT subscription: the reasoning effort follows the levels the model lists in the catalogue (`supported_reasoning_levels`, stored with the model list). Thinking "off" sends the model's lowest listed level (the backend cannot switch reasoning off; `none` only when the model lists it), "low" sends `low` or the nearest listed level, "default" sends none. A model list stored before 1.28.3 has no levels: off/low send `low` until the next refresh.
- OpenAI over the ChatGPT subscription: the caller's `max_tokens` is sent as `max_output_tokens` (the backend accepts it: probed, the answer then ends with `response.incomplete`, reason `max_output_tokens`), and the request asks for `Accept: text/event-stream`.

### Changed

- The HTTP client's User-Agent carries 1.28.3.
- Registry: SMCstylus Main Core 1.28.3.

## [1.28.2] - 2026-11-13

### Fixed

- OpenAI over the ChatGPT subscription: the model list is read from the Codex catalogue the subscription token gets on the same `/models` URL (`{"models":[{"slug","display_name","visibility","supported_in_api",…}]}`); only models with `visibility: list` (and not `supported_in_api: false`) are kept, labelled with `display_name`. Status no longer shows "0 models" and Default Model can be chosen. No model name is written in the code.
- OpenAI over the ChatGPT subscription: requests use the Codex request shape (openai/codex `codex-rs/core/src/client.rs`, commit 69231e1): `input` is a list of message items (`input_text`), the system text a `developer` message, `store: false`, `stream: true`; Thinking off/low sends `reasoning.effort: low` (the lowest level the catalogue offers), "default" sends none. No `temperature` or `max_output_tokens` on this path (Codex sends neither). The answer is read as a stream (it comes without a Content-Type header). The API-key request is unchanged.
- `bad_response` messages: `finish_reason` is matched in any case and shown lowercased (`MAX_TOKENS` -> `max_tokens`); a refusal is named by the fixed word `refusal` (OpenAI-compatible `message.refusal`, Responses `refusal` parts and stream events), never its text; a blank Responses text counts as no answer.

### Changed

- `Connector::auth()` marks the ChatGPT subscription with `chatgpt: true` for the driver.
- The HTTP client's User-Agent carries 1.28.2.
- Registry: SMCstylus Main Core 1.28.2.

## [1.28.1] - 2026-11-13

### Fixed

- AI model lists: a provider's own boolean `isFree` flag (Kilo Code sends one on every `/models` entry) now decides whether a model is free; the `:free` suffix and zero prices stay the test for providers without it (OpenRouter). Kilo models priced 0/0 but marked `isFree: false` no longer show as free.
- OpenAI-compatible answers: content sent as parts (`[{"type":"text",...}]`) is read as text; blank content counts as no answer like missing content, and the `bad_response` error names the provider's `finish_reason` (for example `length` when the model spent `max_tokens` on reasoning), never the answer text.

### Changed

- The HTTP client's User-Agent carries 1.28.1.
- Registry: SMCstylus Main Core 1.28.1.
- Text of the finish-reason error in en, ro, fr, de and it.

## [1.28.0] - 2026-11-13

### Added

- `Model\Google\ServiceAccountToken::get($credentials, $scope)`: Google OAuth access token from a service-account key (RS256 JWT signed with openssl, jwt-bearer grant), cached per key and scope until 5 minutes before Google's `expires_in` (cache tag `SMC_GOOGLE_TOKEN`); `fresh()` asks Google whatever is cached (the Test button uses it, so a revoked key fails at once); a fresh Curl per request (8 s connect, 30 s total), fixed error texts with no key, URL or Google description in them.
- AI image input: `AiService::generate()` takes `options['images']` (http(s) URLs and/or `data:image/...;base64` URIs) and returns `['text', 'vision']`. Images go to OpenAI (API key), Anthropic, Google Gemini (data URIs only) and OpenRouter in each provider's documented format; a model the OpenRouter list marks as text-only gets the text alone, and a request whose images are refused (HTTP 400/413/415/422) is sent once more without them; a data URI over `AiService::DATA_URI_MAX` (5,000,000 bytes) is dropped before the call. `vision` says whether the answer saw the images. `Providers` rows carry a `vision` flag; the stored model list keeps a per-model `vision` flag when the provider's list gives one.
- `Block\Adminhtml\ModuleNav` + `module-nav.phtml`: a tab bar with a module's pages, from the children of its menu section (menu order, ACL-filtered, the current page marked with `aria-current`, horizontal scroll on narrow screens; styles in `smcstylus-core.css`). One layout block with `menu_id`; `section` limits it to one Stores > Configuration section; `active` forces the marked tab.
- One Google service-account key for every SMCstylus module: Stores > Configuration > SMCstylus > Main Core > Google, "Service Account Key (JSON)" (default scope only, stored encrypted, sensitive so `config:dump` leaves it out, never shown or logged) with a Test button that only asks Google for an access token and answers fixed texts. The same service account serves GA4 (Dashboard 1.11.0, which moves its own key here) and Search Console (SeoLite 1.2.0); give its e-mail access in each Google product. Saving the key drops the cached tokens (tag `SMC_GOOGLE_TOKEN`).
- `Model\Google\ServiceAccountKey::credentials()`: the decrypted, decoded key (`client_email` + `private_key`) or null, for `ServiceAccountToken::get()`.
- `AiException::$retryAfter` (optional, last constructor argument): on an HTTP 429 from a provider, the seconds until its limit resets, from `Retry-After` (seconds or HTTP date) or else `X-RateLimit-Reset` (Unix time in milliseconds as OpenRouter sends it, or in seconds); capped at 24 h, null when missing, unreadable or in the past (`AbstractDriver::retryAfter()`).

### Changed

- `RedirectWriter::add()` and `release()` take an optional `$description` (default: the URL key change one), so another module can own its redirects; chains and releases only touch rows with the same description.
- `AiService::generateText()` delegates to `generate()`; its behaviour without images is unchanged.
- The HTTP client's User-Agent carries 1.28.0.
- Registry: SMCstylus Main Core 1.28.0.
- Texts of the Google group, the Google token errors and the Test button in en, ro, fr, de and it.

### Fixed

- `ModuleNav` tab links carry a real admin secret key: the menu item URL keeps `$route/controller/action$` placeholders that only the admin menu block resolves, so the tab bar now builds each URL with the backend URL builder.

## [1.27.0] - 2026-11-11

### Added

- URL key tools for every SMCstylus module, with no effect of their own: `Model\UrlKey\Occupancy` (who uses a URL key in a store view — product, category, CMS page or custom rewrite — with name and admin link; `firstFree()` returns key, key-1, key-2…), `Model\UrlKey\RedirectWriter` (301 as a custom URL rewrite, refuses loops and paths still owned by an entity rewrite), `Model\UrlKey\MagentoTranslitTable` (read access to Magento's transliteration table).
- `RedirectWriter::release()` removes our own redirect from a path that is used again; `add()` drops our redirect that would loop and shortens chains (A → B → C becomes A → C). `Occupancy` ignores our own redirects, names any other rewrite by its own id and path, and returns a translated `label` for the occupant type.

### Changed

- `Helper\UrlKeyGenerator` rewritten: Magento's transliteration table first, then PHP intl `Any-Latin; Latin-ASCII` (ș/ț with comma below, Vietnamese, Cyrillic…), a built-in Latin list when intl is missing; new `format()` (exact `TranslitUrl` rules after correct transliteration) and `brokenFormat()` (stock Magento result). `generate()` now delegates to `format()`.
- The HTTP client's User-Agent carries 1.27.0.
- Registry: SMCstylus Main Core 1.27.0.

## [1.26.1] - 2026-11-11

### Fixed

- The AI Calls grid data source (`smcmaincore_ai_call_listing_data_source`) moves from `etc/adminhtml/di.xml` to `etc/di.xml`. In production (compiled DI) the adminhtml `collections` array replaced the global one, so every other admin grid built on `CollectionFactory` (orders, Blog, RMA, Cron Manager…) failed with "Not registered handle …_data_source".

### Changed

- The HTTP client's User-Agent carries 1.26.1.
- Registry: SMCstylus Main Core 1.26.1, SMCstylus Newsletter Coupon 1.6.0, SMCstylus SeoLite 1.0.1.

## [1.26.0] - 2026-11-10

### Added

- AI: optional `reasoning` option (`off`, `low`, `default`) for `AiService::generateText()`, sent as OpenRouter's `reasoning` object only to OpenRouter and Kilo Code; other providers ignore it.
- Menu: About SMCstylus order is SMCstylus Modules, View as a Role, AI Calls, Settings, Help, About (new About page for Main Core, `smcmaincore/about/index`, ACL `SMCstylus_MainCore::about`, icon `ri-information-line`); icons for View as a Role (`ri-user-shared-line`) and AI Calls (`ri-bar-chart-box-ai-line`); the SMCstylus Tools logo under the section.
- Registry: SMCstylus SeoLite 1.0.0 (new, icon `ri-search-eye-line`), SMCstylus Dashboard 1.10.0, SMCstylus Slider 1.0.2 (new), SMCstylus Blog 3.52.0, SMCstylus Newsletter Coupon 1.5.0.

### Changed

- The HTTP client's User-Agent carries 1.26.0. Registry: MainCore 1.26.0.

### Fixed

- `OpenAiCompatible`: a non-string `reasoning` option is ignored instead of raising an error.

## [1.25.0] - 2026-11-09

### Added

- AI connectors (`Stores > Configuration > SMCstylus > Main Core > AI Connectors`, default scope, full administrators only): 16 providers (OpenAI, Anthropic, Google Gemini, DeepSeek, Mistral, xAI, OpenRouter, Kilo Code, OpenCode, MiniMax, NVIDIA NIM, Cloudflare Workers AI, Vercel AI Gateway, Xiaomi MiMo, Ollama, llama.cpp), each switched on separately, with encrypted keys, editable base URLs, a Connected / Not connected state with the reason, a remembered model list, a Reload models button and a default provider and model. No new composer dependency (`Model\Ai\Driver\*` on the Magento HTTP client).
- OpenAI with a ChatGPT subscription (Plus, Pro, Go): Connect with ChatGPT (OAuth with PKCE), paste the `127.0.0.1:1455` return address, Finish; the account is shown with Disconnect; tokens are kept encrypted and renewed on demand (`Model\Ai\ChatGpt\*`).
- Free Models Only for OpenRouter and Kilo Code: a display filter for the model lists, never a block.
- `Model\Ai\AiService` for SMCstylus modules: `generateText(caller:, prompt:, provider:, model:, options:)`, `isAvailable()`, `listProviders()`, `listModels()`; one typed `AiException` with a readable message.
- Modules Allowed To Use AI: one Yes/No (off by default) per enabled SMCstylus module whose composer.json declares `"extra": {"smcstylus": {"ai": true}}` (`Model\Ai\AiModules`, `ModuleMeta` passes `ai` through); a missing or `false` value counts as no. Other modules, and declared modules not switched on, are refused.
- AI Calls page (`SMCstylus Tools > About > AI Calls`, full administrators only): one row per call in `smcstylus_maincore_ai_call`, filters and totals, no prompts or answers.
- AI log `var/log/smcstylus_main_core_ai.log` (errors always, every call with Log Every AI Call), rotated at 5 MB; daily cron `Cron\AiLogCleanup` deletes rows and log files older than 90 days.
- Help page section "AI connectors"; texts in en/ro/fr/de/it.

### Changed

- `LoggerManager` knows the AI logger (size-rotating handler, `Logger\SizeRotatingHandler`).
- The HTTP client's User-Agent carries 1.25.0. Registry: MainCore 1.25.0.
- A connected AI provider stays connected when a check fails for a passing reason (timeout, unreachable, HTTP 429 or 5xx); only the reason ("Last check failed: …") and the check time change. A wrong key (401/403/404) or a missing key still switches it off. Saving the settings re-checks only the providers whose own settings changed.

### Fixed

- `Helper\Http`: a response with a repeated header (several `Set-Cookie`) came back as status 0, because the header array was cast to a string and Magento's error handler turned the warning into an exception; repeated headers are now joined with `, `. Gzip bodies came back compressed, because `Accept-Encoding` was sent by hand; curl now negotiates and decodes them (`CURLOPT_ENCODING`).

## [1.24.0] - 2026-11-05

### Added

- View as a Role (`SMCstylus Tools > SMCstylus Modules`): shows the admin with the permissions of a chosen limited role, in this session only, with a bar on every page and a way back. Only users with full access see and use it; it is no permission, so no role can be given it. Read only: requests that change something are refused (`Model\ViewAs`, `Observer\ViewAsReadOnly`, `Plugin\Backend\ViewAsRole`).
- Help page section "Roles and what they see"; texts in en/ro/fr/de/it.

### Changed

- A limited role gets exactly what is ticked for it on every SMCstylus page (`Plugin\Acl\ExactSmcRules`). Before, an allowed parent also opened its children: a new module appeared by itself in every role that may see SMCstylus Modules, and an older deny row could lose. Roles with full access are not touched.
- A menu section or tab without a link of its own and without a page this user may open is hidden (`Plugin\Backend\NativeMenus`).

## [1.23.0] - 2026-11-04

### Added

- Native menu placement: some modules' pages can also be listed in Magento's own admin menus (they stay in SMCstylus Tools). In the native menu the module looks and behaves as in the SMCstylus Tools "Submenu" layout: a collapsible row with its Remix icon, name and chevron, its pages underneath on a click (same CSS rules and the same `initSubmenu` of `menu-layout.js`, whatever the SMCstylus Tools layout setting).
  - `Plugin\Backend\NativeMenus` (after `Backend\Model\Menu\Config::getMenu`, next to `MenuGroups`): finds the native section by id, then by title, or creates it at the end of the native menu (once, shared by every module that names it); appends the module's title (`SMCstylus_MainCore::native_<key>`) with copies of its pages (`..._<n>`) carrying the original action and ACL resource. Only pages the current admin may open are copied, so a title or a created section never shows empty; a missing parent, section or page is skipped and logged, never thrown.
  - Placements: `composer.json` `extra.smcstylus.native_menu` (`parent`, `section`, `section_title`, `pages`), else the built-in `etc/smcstylus_native_menus.json` (`Model\Menu\NativePlacements`); installed, enabled modules only; pages must be the module's own menu items. Built in: RMA (Sales › Operations), Newsletter Coupon (Marketing › Promotions), Product Add-ons, Product Attachments, Product Icons (Catalog › Design), Product Feed (Catalog › Tools), Tab Manager (Content › Elements), Mega Menu (Content › Design), Cache Warmer and Cron Manager (System › Tools), CSP Manager and JS Guard (System › Security).
  - Settings `Stores > Configuration > SMCstylus > Main Core > Show in Magento's menus`: one Yes/No per module with a placement (`smc_main_core/native_menu/<key>`, default scope, off by default), added to the configuration structure by `Plugin\Config\NativeMenuFields` (global, so `bin/magento config:set` accepts them); `Block\Adminhtml\System\Config\NativeMenuField` labels each with the module's menu title and its place.
- `Model\Config\Backend\CleanMenuCache`: a changed value cleans the cached admin menu (`BACKEND_MAINMENU`), from the admin and from `config:set`.
- Help page section "Pages in Magento's own menus"; texts in en/ro/fr/de/it.
- Self-check `Test/check-native-menus.php` (31 checks; a temporary `zz_native_*` role and user, deleted at the end).

### Changed

- `Model\Config\Backend\MenuLayout` extends `CleanMenuCache`. Fixed on the way: the menu cache was never cleaned on a layout change, because `isValueChanged()` already sees the new value in `afterSave()`; it is now read in `beforeSave()`.
- `menu-icons.js` puts icons in the whole admin menu, not only in SMCstylus Tools; `menu-layout.js` is always started (also for the flat layout) for the native rows.
- `ModuleMeta::getComposerMeta()` passes `native_menu` through. `composer.json` requires `magento/module-config`.
- The HTTP client's User-Agent carries 1.23.0; the version assertions in `check-alert-mailer.php` and `check-static-asset.php` follow. Registry: MainCore 1.23.0.

### Registry

- Registry: SMCstylus Newsletter Coupon 1.4.0.
- Registry: SMCstylus Dashboard 1.9.0.
- Registry: SMCstylus Product Addons 1.0.2.

## [1.22.0] - 2026-11-04

### Added

- Coupon guard, `Stores > Configuration > SMCstylus > Main Core > Coupons` (both settings on by default, store-view scope):
  - **Refuse Codes That Give Nothing** (`smc_main_core/coupons/refuse_without_effect`): after Magento applied a code on the cart page (`Checkout\Controller\Cart\CouponPost`) or through `Quote\Model\CouponManagement::set` (checkout, REST, GraphQL `applyCouponToCart`), a code whose rule gives the cart no discount and no free shipping is taken off again with "The coupon code "%1" does not apply to the products in your cart." Discount is read per rule from the address breakdown (any address discount when the breakdown is not there); free shipping granted by the coupon's rule counts as an effect. The plugins run with sortOrder 100, inside other modules' around plugins, so Newsletter Coupon's own messages still win for its codes.
  - Order safety net on `sales_model_service_quote_submit_before`: an order with no discount whose coupon gave nothing loses the coupon code, rule name and discount description, and so does the cart. Free shipping from the coupon's rule counts here only when the order's shipping really is 0 and the order is not virtual: a carrier that still charges (table rates, the FREEDELIVERY20 case) means the code gave nothing. While applying a code the method is not known, so a free-shipping code is accepted. Orders with a discount are untouched. Nothing is logged.
  - **No Coupon Code Next to Shipping** (`smc_main_core/coupons/plain_shipping_label`): plugin after `Sales\Block\Order\Totals::getTotals()` (storefront order, invoice and credit memo totals, the `sales_email_*` totals and the admin subclasses) cuts the trailing " (CODE)" / " (discount description)" from the `shipping` and `shipping_incl` totals, also after the tax block's "(Excl.Tax)" / "(Incl.Tax)".
- Help page section "Coupon guard"; texts in en/ro/fr/de/it.
- Self-check `Test/check-coupon-guard.php` (temporary `zz-guard-*` rules, guest carts, an order built but never placed; everything deleted at the end).

### Changed

- `composer.json` requires `magento/module-checkout`, `module-quote`, `module-sales` and `module-sales-rule`, which the guard uses.
- The HTTP client's User-Agent carries 1.22.0 (it still said 1.20.3); the version assertions in `check-alert-mailer.php` and `check-static-asset.php` follow. Registry: MainCore 1.22.0.

### Registry

- Registry: SMCstylus Tab Manager 2.9.1.
- Registry: SMCstylus Order Number Format 1.0.1.
- Registry: SMCstylus Cache Warmer 1.0.0 (new).
- Registry: SMCstylus Cart Reminder 1.0.0 (new).
- Registry: SMCstylus Reviews 1.0.1 (new).
- Registry: SMCstylus Cron Manager 1.1.1.
- Registry: SMCstylus Newsletter Coupon 1.3.1.
- Registry: SMCstylus Dashboard 1.8.0.

## [1.21.0] - 2026-11-02

### Added

- `Block\Adminhtml\System\Config\NoAutofill`: frontend model for encrypted settings and the field before them. The browser no longer fills the administrator's saved login into them (`autocomplete="new-password"` / `off` plus an off-screen decoy pair that is never submitted), so a Save cannot store the login as a key.

### Changed

- Registry: SMCstylus Dashboard 1.2.1, RMA 1.1.3, Google reCAPTCHA 1.0.3, GeoIP Redirect 1.0.3.

## [1.20.3] - 2026-11-01

### Changed

- "SMCstylus Tools" menu: inside each group the modules are listed alphabetically by their displayed (translated) title, case-insensitive and locale-aware (`Collator` when intl is available, `strcasecmp` otherwise), instead of by sort order. Pages inside a module and the order of the groups are unchanged.
- Self-check `check-menu-groups.php` asserts the alphabetical order inside each group and the unchanged group order.
- The HTTP client's User-Agent carries 1.20.3. Registry: MainCore 1.20.3.

## [1.20.2] - 2026-11-01

### Fixed

- About page: a module the registry does not list yet reads its own `composer.json` (`extra.smcstylus`: requires, Magento, PHP, licence, release date) for the Technical rows; "Nothing beyond Magento" now shows only when the module really requires nothing (MainCore itself).
- Registry feed cache: a registry-only change in the bundled copy (same MainCore version) is no longer hidden by an older cached copy while the remote is unreachable. The cache keeps a note (`plugin_feed.bundled`) of the hash of the bundled file it was written beside; when the note is missing or the hash differs, the bundled copy wins and is cached again.

### Changed

- The HTTP client's User-Agent carries 1.20.2.
- Self-check `check-plugin-feed.php` covers both fixes.
- Registry: MainCore 1.20.2; Order Number Format 1.0.0 (digits of order, invoice, shipment and credit memo numbers); Tab Manager 2.9.0 (data sheet block).
- Registry: Product Add-ons 1.0.1 (configurable supplies and product associations); no MainCore version change.
- Registry: Product Icons 1.0.0 (feature icons from Yes/No attributes); no MainCore version change.
- Registry: Product Type Attribute 1.1.7 (uninstall keeps a product_type the module did not create); no MainCore version change.
- Registry: Cron Manager 1.0.1 (admin grids fix); no MainCore version change.
- Registry: Product Attachments 1.4.0 (product links per store view); no MainCore version change.

## [1.20.1] - 2026-11-01

### Fixed

- `IconMarkup::svgHtml()` prints a stored custom SVG cleaned again by `customSvg()` instead of requiring it to equal its cleaned form, so a later sanitizer change no longer hides stored icons; an SVG that cannot be cleaned still prints nothing.
- `IconMarkup::customSvg()` drops `style` and `class` from the SVG root, so an icon cannot position itself over the page.
- Icon field: a generated PNG is emptied (and `generated` set back to 0) when another icon is picked, the colour changes or another SVG is loaded, so the form no longer submits a PNG of the previous icon.

### Changed

- Icon field: the kind radios are hidden when only one kind is allowed; an icon library stylesheet already on the page is recognised by its exact `href`.
- Help: "Services for other modules" lists `RemixSvg`, `IconSvg`, `IconMarkup`, `IconImageStore`, `IconField` (with `smcmaincore/icon/svg`), `AlertMailer`, the autocomplete widget and `LikeEscape`, in the five locales.
- `IconField` docblock: Remix-only in practice, Generate PNG draws 128 x 128, needs a plain multipart form (not a UI-component form).
- Self-checks: icon image store tests a stripped trailing payload, a file whose name and content disagree, and that `store('../etc')` writes nothing; icon markup tests the cleaned re-render and the root `style` / `class` removal.
- The HTTP client's User-Agent carries 1.20.1.
- Registry: MainCore 1.20.1; Product Attachments 1.3.0 (2026-11-01, requires `SMCstylus_MainCore>=1.20.0`).

## [1.20.0] - 2026-11-01

### Added

- `Model\Icon\IconImageStore`: validated icon image store (PNG, JPG or WebP up to 512 KB and 512 x 512 pixels, re-encoded with GD) under `pub/media/smcstylus/<folder>`.
- `Model\Icon\IconMarkup`: icon markup for storefronts and emails, with custom SVG support cleaned by `SvgSanitizer` (needs a viewBox, up to 64 KB).
- `Block\Adminhtml\IconField`: reusable icon picker field (library icon, colour, own SVG, image) with a Generate PNG button; the new admin endpoint `smcmaincore/icon/svg` returns the SVG of a library icon.
- Admin autocomplete widget (`view/adminhtml/web/js/autocomplete.js`) and `Model\Db\LikeEscape` for safe `LIKE` searches.
- i18n: new phrases in the five locales (and their short copies).

### Changed

- The HTTP client's User-Agent carries 1.20.0.
- Registry: MainCore 1.20.0.

## [1.19.0] - 2026-11-01

### Added

- `Model\Mail\AlertMailer`: generic alert email sender (template id, recipients, variables, sender identity); drops and logs invalid addresses, returns false instead of throwing.

### Changed

- The HTTP client's User-Agent carries 1.19.0.

## [1.18.1] - 2026-11-01

### Changed

- Neutral `Vendor/theme` example in the `Model\StaticAsset\Locator` doc comment (was a client theme name).
- The HTTP client's User-Agent carries 1.18.1.
- Registry: Google Tag Manager 1.1.1, JS Bundler 1.0.1.

## [1.18.0] - 2026-10-31

### Added

- Request-scoped tracking switch `Model\Tracking\Suppression` (`suppress($reason)`, `isSuppressed()`, `reason()`): a module that opens storefront pages on purpose (JS Bundler collector) sets it, and tracking modules (Google Tag Manager, native Google Analytics) print nothing for that request. One shared instance per request, no session or cookie. Self-check: `Test/check-tracking-suppression.php`.
- Static asset locator and sha256 manifest (for JsBundler and JsGuard): `Model\StaticAsset\Locator` (deployed version, deployed theme/locale pairs, safe absolute path inside `pub/static`) and `Manifest` (sha256 and size of files, diff of two manifests). The SRI writer lives in JsBundler (`Model\Sri\Writer`) so MainCore keeps no dependency on Magento_Csp. Self-check: `Test/check-static-asset.php`.

### Changed

- The HTTP client's User-Agent carries 1.18.0.

## [1.17.0] - 2026-10-31

### Added

- `Model\Icon\IconSvg::fromClass($class)`, a service for other modules: an icon value exactly as the icon picker stores it (`ri-home-line`, `smc-fa6s fa-house`, `smc-fa6r fa-heart`, `smc-fa6b fa-github`, `smc-bi bi-cart`) becomes a small standalone, sanitized inline `<svg>` (`viewBox`, `currentColor`, `aria-hidden`; only `<path>` with `d` and `fill-rule`/`clip-rule` come out, rebuilt from checked values), or `null` where there is no SVG source: Font Awesome 4.7, a theme's own icon fonts, or an icon the sanitizer does not accept; the caller then keeps the font. Remix goes through `RemixSvg`; Font Awesome aliases (`fa-home`) resolve to the sprite's name through the library stylesheet. Results, misses included, are cached in the Magento cache. Self-check: `Test/check-icon-svg.php`.
- Official symbol sprites bundled in `Resources/`, the same versions as the bundled fonts: Font Awesome Free 6.7.2 solid / regular / brands (icons CC BY 4.0, licence kept; `fontawesome/`) and Bootstrap Icons 1.13.2 (MIT; `bootstrap-icons/`). Listed in `NOTICE`.

### Changed

- The HTTP client's User-Agent carries 1.17.0.
- Registry: Tab Manager 2.8.0.

## [1.16.0] - 2026-10-31

### Added

- The "SMCstylus Tools" menu shows each module's Remix icon before its name: the module's `extra.smcstylus.icon_class` from `composer.json`, else the built-in list for modules that predate the field, else `ri-puzzle-line`; Main Core's own About pages get Modules (`ri-apps-2-line`), Help (`ri-question-line`) and Settings (`ri-settings-3-line`). The icons are inline SVG from the bundled Remix sprite (`Block\Adminhtml\MenuIcons`, `js/menu-icons.js`), so the icon font is not loaded on every admin page; 18px, muted like the label and brightening with it on hover, first baselines aligned, no change to the grid. `Model\Icon\ModuleIcon` is now the one source of module icons for both this menu and the SMCstylus Modules cards.

### Changed

- "SMCstylus Tools" sits right below "System" in the admin sidebar instead of last: root sortOrder 800 -> 90. Magento gives System and "Find Partners & Extensions" the same sortOrder (80) and bumps the second to 81, so nothing fits between them; `Plugin\Backend\MenuGroups` therefore moves "Find Partners & Extensions" to 100. The ACL tree keeps its own sortOrder.
- The HTTP client's User-Agent carries 1.16.0. README menu screenshot refreshed.

## [1.15.1] - 2026-10-31

### Fixed

- A browser that still asks for the customer-data section of a removed module (it keeps every section it ever received in localStorage) no longer gets a 400 "section source isn't supported" on every page, which also made the known sections (cart, customer, ...) in the same request fail. On the storefront, `Plugin\Customer\SkipUnknownSections` leaves the unknown names out of the core call and answers each with an empty section carrying a `data_id`, so the browser stores it and stops asking. A request for all sections is untouched. Self-check: `Test/check-skip-unknown-sections.php`.

### Changed

- The HTTP client's User-Agent carries 1.15.1.
- Registry: Product Attachments 1.2.0.

## [1.15.0] - 2026-10-31

### Added

- `Model\Icon\RemixSvg`, a service for other modules: `get('file-pdf-2-fill')` returns that Remix Icon as a small standalone, sanitized inline `<svg>` (viewBox 24, one `<path>`, `currentColor`, `aria-hidden`), or `null` for an unknown or malformed name. It reads the official Remix Icon 4.9.1 symbol sprite now bundled in `Resources/remixicon/` (with the Remix Icon licence next to it; listed in `NOTICE`), without DTD or entities, rebuilds the markup instead of copying it, and caches per request and in the Magento cache. Self-check: `Test/check-remix-svg.php`. Documented in the README.

### Changed

- The HTTP client's User-Agent carries 1.15.0.
- Registry: Cron Manager 1.0.0.
- Registry: Product Feed 1.0.0.
- Registry: Product Feed 1.1.0.
- Registry: Product Feed 1.2.0.
- Registry: Product Feed 1.3.0.
- Registry: Product Feed 1.3.1.
- Registry: Product Feed 1.3.2.
- Registry: Product Feed 1.3.3.
- Registry: Newsletter Coupon 1.2.2.
- Registry: Blog on Steroids 3.51.1.
- Registry: Product Attachments 1.0.0.

## [1.14.0] - 2026-10-29

### Added

- `Job\BoundedRun` reports every run it returns through the `smcstylus_job_run_after` event, also a run stopped by the lock: `job_code` (new optional last argument of `execute()`, the lock name when not given) and `summary` (the `RunSummary`). A listener that throws is logged and never changes the result. Existing callers need no change. Self-check: `Test/check-bounded-run.php`. Documented in the README and on the Help page, with translations.

### Changed

- The HTTP client's User-Agent carries 1.14.0.

## [1.13.0] - 2026-10-29

### Added

- `Model\Security\VisitorIp`, a service for other modules: `get()` returns the visitor's address. Behind Cloudflare it is the `CF-Connecting-IP` header, believed only when the connection comes from one of Cloudflare's published networks (IPv4 and IPv6, listed in the class), so a forged header sent straight to the server changes nothing; otherwise the connection's own address. `resolve()` and `isCloudflare()` are the pure checks behind it. Self-check: `Test/check-visitor-ip.php`. Documented in the README and on the Help page, with translations.

### Changed

- The HTTP client's User-Agent carries 1.13.0.

## [1.12.0] - 2026-10-28

### Added

- **SMCstylus Tools menu layout**, a new setting (Stores > Configuration > SMCstylus > Main Core > Admin menu, `smc_main_core/menu/layout`): **Submenu** (default) groups the modules by domain, group > module > pages, and a module opens its pages on click (one at a time, the one holding the current page first); **Tabs** shows one tab per group with its modules side by side and remembers the last tab; **As declared** keeps one column per module, as before. Saving the setting clears Magento's cached admin menu.
- The grouping happens when the menu is shown (`Plugin\Backend\MenuGroups`, after `Magento\Backend\Model\Menu\Config::getMenu()`): modules keep declaring their section under `SMCstylus_MainCore::root`, so no `menu.xml` points at a parent an older Main Core lacks. Groups: Catalog & Products, Checkout & Customers, Navigation & Content, Marketing & Traffic, Security, Development, Other. A module picks one with `composer.json` `extra.smcstylus.menu_group` (`ModuleMeta::getComposerMeta()` returns it); the modules released before the field are listed in the plugin; anything else lands in Other. Main Core's own section stays first. Without JavaScript the grouped menu shows fully expanded. Self-check: `Test/check-menu-groups.php`.
- Translations of the new texts in Romanian, French, German and Italian.

### Changed

- The HTTP client's User-Agent carries 1.12.0.
- Registry: the bundled snapshot lists Main Core 1.12.0.

## [1.11.0] - 2026-10-26

### Changed

- Stores > Configuration: the SMCstylus tab lists its sections alphabetically, and a module with more than one settings page (sections labelled `Module — Page`) shows them as one collapsible group. The section label no longer repeats "SMCstylus" (the tab already says it).

## [1.10.1] - 2026-10-25

### Added

- **An installed module brings its own icon to the SMCstylus Modules page**: `composer.json` `extra.smcstylus.icon_class` (a Remix Icon class list, the same rule as the registry's `assets.icon_class`: `^[a-z0-9][a-z0-9 _-]{0,63}$`, otherwise ignored with a warning). The card icon is now the module's own, then the registry's `assets.icon_class`, then the built-in list, then `ri-puzzle-line`, so a module missing from the registry snapshot no longer shows the puzzle. `ModuleMeta::getComposerMeta()` returns the raw `icon_class`; `Modules::getInstalledModules()` returns it validated; `PluginFeed::ICON_CLASS_PATTERN` is now public. Main Core declares `ri-stack-line`. Self-check: `Test/check-module-icons.php`.
- Help and README document the field for module authors.

### Changed

- The HTTP client's User-Agent carries 1.10.1.
- Registry: the bundled snapshot is the current one: GeoIP Redirect 1.0.1, Google Tag Manager 1.0.1 and WebP 1.0.1 with their icons; Main Core is 1.10.1.

## [1.10.0] - 2026-10-25

### Added

- **`LoggerManager::once($channel, $level, $key, $message, $context)`** logs a message once per key and per process, so a loop over many bad records cannot flood a log; at most 50 keys per channel are remembered, beyond that nothing more is logged. Returns true when the message was passed to the logger. Self-check: `Test/check-logger-once.php`.
- **`Model\Image\MediaPathGuard`**, the shared contract for public media images: `isValidRelative()` (plain png/jpeg/webp path outside the private roots, string check only), `confine()` (real path of an existing file inside `pub/media`, no symlink out of it, no private root, no hidden segment; null otherwise) and `inspect()` (type, width, height and bytes from the header, null above 6000 px a side or 36 MP). Self-check: `Test/check-media-path-guard.php`.
- **`Model\Process\Runner`**: `run($argv, $timeoutSeconds, $cwd)` runs one child process from an argument list (no shell, fixed PATH, `nice -n 19`, 1 MB cap per stream, SIGKILL at the deadline) and returns `exit`, `stdout`, `stderr` and `timedOut`; `isAvailable()` says whether `proc_open` is allowed. Self-check: `Test/check-process-runner.php`.
- **`Model\Image\WebpConverter`** (with `ConvertResult`, `Encoder\Cwebp`, `Encoder\Gd`): `convert($sourceAbs, $targetAbs, $quality, $cwebpBinary)` writes a WebP copy of a JPEG or PNG (quality clamped to 40-95, sides up to 16383 px) with cwebp when a binary is given, otherwise with GD (memory estimate checked first); the copy goes to a temporary file, must be a valid WebP under 95 % of the source and is then renamed into place. `ConvertResult::$status` is done, not_smaller, refused or failed. Self-check: `Test/check-webp-converter.php`.
- **`Model\Process\ManagedBinary`** (with `InstallResult`): `locate()` returns the first usable binary (executable system candidate, else a managed or custom path whose SHA-256 matches; never one that resolves under `pub/` or `vendor/`); `install()` tries pinned candidates in order, downloads with a size cap, verifies the tarball and binary SHA-256, runs the caller's self-test on a staged copy and only then replaces the target, which must be under `var/smcstylus/`; a failed candidate leaves nothing behind. Self-check: `Test/check-managed-binary.php`.
- **`Model\Job\BoundedRun`** (with `RunSummary`): `execute($lockName, $budgetSeconds, $claimBatch, $processItem, $preflight, $onFailure)` is a time-boxed batch loop under a Magento lock; an item that throws is counted and reported to `$onFailure` without stopping the run; `RunSummary::$stoppedBy` is lock, budget, preflight or empty. Self-check: `Test/check-bounded-run.php`.
- **`Model\Fs\DiskFreeGuard`**: `hasAtLeastMb($path, $mb)` says whether a path has at least that much free disk space. Self-check: `Test/check-bounded-run.php`.
- Help and README: a section "Services for other modules" (translated in Romanian, French, German and Italian).

### Changed

- `CachedResizer` takes its path rules and size caps from `MediaPathGuard` (one contract for every module; hidden folders are now refused and `@` is accepted in a file name, as in Magento's own `name@2x.png`) and logs a refusal through `LoggerManager::once()`. Its constructor takes the guard as a fifth argument, so `generated/code/SMCstylus/MainCore/Model/Image` must be cleared after the upgrade (`setup:di:compile` does).
- The HTTP client's User-Agent carries 1.10.0.
- Registry: the bundled snapshot also lists GeoIP Redirect 1.0.0 (needs Main Core 1.8.4).

## [1.9.0] - 2026-10-25

### Added

- **The module registry is served from the public `repo-status` repository**: `PluginFeed` downloads `https://raw.githubusercontent.com/smcstylus/repo-status/main/magento2/smcstylus_magento_modules.json` first (then `smcstylus.com`), so a new module or a new version shows on the **SMCstylus Modules** and About pages without a Main Core release.
- **Offline fallback to the last downloaded copy**: when no remote source answers, the cached `var/smcstylus/maincore/plugin_feed.json` is served whatever its age, unless the copy bundled with the module records a newer Main Core version (the snapshot shipped by an upgrade beats a cache written before it) or there is no cache at all. Whichever is served is saved as the cache again, so the remote is retried once per 15 minutes, not on every page view.
- `PluginFeed::refresh()` downloads the registry and saves the local copy; it runs at every `setup:upgrade` (`Setup/RecurringData`, best effort, never fails the upgrade) and from the cron job `smcstylus_maincore_registry_refresh` (`Cron/RegistryRefresh`).
- **Settings**: `Stores > Configuration > SMCstylus > SMCstylus Main Core > Module registry > Refresh Schedule`, daily (04:00, the default on a fresh install), weekly (Sunday 04:00) or off; off leaves the job unscheduled. ACL `SMCstylus_MainCore::config`, menu entry **Settings** under About SMCstylus.
- Registry entries may carry `assets.icon_class` (a Remix Icon class); the **SMCstylus Modules** page uses it for the card icon before its own list, so a new module brings its icon with its registry entry.

### Changed

- The bundled `etc/smcstylus_magento_modules.json` is the `repo-status` list (same 17 modules, now with `icon_class`); the old `magento2-main-core` raw URL is no longer a remote source.
- Each remote source is tried once per request with the 7 s timeout (no retry), so a refresh costs at most 14 s even when both are down.
- The **Refresh** button of the SMCstylus Modules page downloads the registry again instead of only reloading the page.
- The HTTP client's User-Agent carries 1.9.0.
- Help and README describe the module registry: source, local copy, refresh schedule, behaviour offline.
- Registry: Tab Manager 2.7.0 recorded (icons from the isolated libraries of this module; needs Main Core 1.8.9).
- Registry: Blog on Steroids 3.50.7 recorded (uses `SignedToken` and `CachedResizer` from this module).

## [1.8.9] - 2026-10-22

### Added

- **SVG sanitizer** for any module that accepts SVG uploads (`SMCstylus\MainCore\Model\Security\SvgSanitizer::clean()`): only a fixed list of drawing elements and attributes is kept and the file is re-serialised from the DOM. Scripts, `foreignObject`, `style` elements, event handlers, links other than `#id`, attribute values that call any function other than `url(#id)`, `rgb()`/`rgba()`/`hsl()`/`hsla()` or a transform (so no external `url(...)`, `image-set()`, `image()`, `src()`, `cross-fade()`, `element()` or `expression()`) or that hold a CSS escape or comment, comments and processing instructions are removed; a DOCTYPE (XXE, billion laughs), input over 200 KB, non-UTF-8 text and anything that is not an SVG are refused. Self-check: `Test/check-svg-sanitizer.php`.
- The icon browser of `js/form-widgets` can be used by any field, not only `#icon_class`: `widgets.iconBrowser(config, onPick)` returns the function that opens it. The `#icon_class` picker works as before.
- **Signed tokens** for any module that hands out a value and gets it back (signed links, short-lived tokens): `SMCstylus\MainCore\Model\Security\SignedToken::sign($purpose, $payload)` / `verify(...)`, HMAC-SHA256 with a key per purpose derived from the install's crypt key (a multi-line, rotated key is used whole), compared in constant time. Without a crypt key or a purpose nothing is signed (`sign()` throws) and nothing verifies. Self-check: `Test/check-signed-token.php`.
- **Icon libraries that work on any theme**, in `view/base/web/icons/`: Font Awesome 4.7 (786 classes with aliases, from the module's own copy), Font Awesome Free 6.7.2 in three stylesheets, solid (1962), regular (254) and brands (530), and Bootstrap Icons 1.13.2 (2078), next to Remix Icon. Each stylesheet renames its font family and puts every rule under its own class with two-class glyph rules (`smc-fa47 fa-cart-plus`, `smc-fa6s fa-house`, `smc-fa6r fa-heart`, `smc-fa6b fa-github`, `smc-bi bi-cart`), so a theme's Font Awesome 4/5/6 or Bootstrap 4/5 and Bootstrap Icons of any version can neither change these icons nor be changed by them (the glyph's family, weight and style are `!important` on the pseudo-element); fonts are the upstream woff2 files, unmodified. Licences: Font Awesome 4.7 font SIL OFL 1.1, CSS MIT; Font Awesome Free icons CC BY 4.0, fonts SIL OFL 1.1, code MIT (attribution kept in each stylesheet, `LICENSE.txt` shipped); Bootstrap Icons MIT; sources and versions in `icons/NOTICE.txt`. The stylesheets are generated by `tools/build-scoped-icons.php` from the npm packages `@fortawesome/fontawesome-free@6.7.2` and `bootstrap-icons@1.13.2` (read as data, no package script run) and are reproducible. Self-check: `Test/check-icon-libraries.php`.
- `IconFontProvider` lists those libraries for an icon browser (`getLibraries()`: label, stylesheet, glyphs and the value to store), validates a value against the glyph list of its library (`libraryOf()`), names the stylesheets a set of values needs, Font Awesome 6 brands only when a brands icon is used (`cssAssets()`), and maps a legacy Font Awesome value (`fa fa-x` or `fa-x`) to the scoped Font Awesome 4.7 (`fromLegacy()`). `getFontLibraries()` and `isRemixIcon()` are unchanged, so the `#icon_class` picker (Tab Manager) keeps offering Remix and the theme's own fonts with the values it stores today.
- **Cached image resizer** for any module (`SMCstylus\MainCore\Model\Image\CachedResizer::resize($mediaPath, $width, $height, $cacheDir)`): shrinks an image under pub/media into the caller's own cache directory (`<cache dir>/<w>x<h>/<path>`) with Magento's image adapter, keeping the aspect ratio and never enlarging, and returns `url`, `width`, `height` (or null on any failure, so the caller can show a placeholder). The source must be a plain relative media path (no `..`, no scheme, no symlink out of pub/media), and its declared size is checked (6000 x 6000 px and 36 MP at most) before any pixel is decoded. Magento's private media roots (`customer`, `customer_address`, `downloadable`, `custom_options`, `import`, `tmp`, `captcha`) and hidden folders are never published; GIF sources are refused (the header size does not bound a GIF decode); copies are written to a temporary file and renamed; a refusal other than a missing file is logged once per path. A cached copy older than its source is rebuilt. Self-check: `Test/check-cached-resizer.php`.

### Changed

- The module catalogue lists Mega Menu 1.0.0 (2026-10-22), a new module (needs Main Core 1.8.9), and the **SMCstylus Modules** page shows it with its menu-bar icon.
- The SVG sanitizer's messages are translated in Romanian, French, German and Italian.
- The HTTP client's User-Agent carries 1.8.9.
- The icon browser draws at most 200 icons at a time with a **Show more** button, filtered by library, instead of every class of every library on open.
- Help and README describe the icon libraries, the SVG sanitizer and signed tokens.

## [1.8.8] - 2026-10-20

### Changed

- The **SMCstylus Modules** page shows CSP Manager with its shield icon, the one on its About page.
- The module catalogue lists CSP Manager 1.0.0, a new module.

## [1.8.7] - 2026-10-20

### Changed

- The **SMCstylus Modules** page shows ICU Calendar Fix with its calendar icon and Postcode Normalizer with its map icon, the ones on their About pages; both had the neutral puzzle piece.
- The module catalogue lists Blog on Steroids 3.50.6.
- The module catalogue lists ICU Calendar Fix 1.0.0, a new module.

## [1.8.6] - 2026-10-20

### Fixed

- **Every request of the HTTP client failed on Magento 2.4.6**, so the module catalogue never reached GitHub or smcstylus.com and always fell back to the local copy (visible since 1.7.5, when the log started writing in production): it called `setConnectTimeout()`, `put()` and `delete()`, which Magento's Curl client does not have before 2.4.7. The connect timeout is now a cURL option, PUT and DELETE go through the client's POST/GET transport with their own verb.
- A PATCH, PUT or DELETE verb, or a body, no longer carries over to the next request made with the same client: the cURL options are reset before every request.

### Changed

- The module catalogue lists Postcode Normalizer 1.0.4.
- The module catalogue lists Blog on Steroids 3.50.4.

## [1.8.5] - 2026-10-19

### Changed

- Every Main Core version mentioned in the code and the documentation is current: the Help example of a floor version reads `SMCstylus_MainCore>=1.8.4` in every language, and the HTTP client's User-Agent carries 1.8.5 instead of 1.2.0.
- The module catalogue: every module requires Main Core 1.8.4 or later (module logs in production since 1.7.5, GitHub documentation links since 1.8.3) and is listed at its new version.

## [1.8.4] - 2026-10-19

### Changed

- PHP support is stated as 8.1 – 8.2, the versions Magento 2.4.6 supports; it said 8.3, which needs Magento 2.4.7 or later.
- The module catalogue lists Blog on Steroids 3.50.0.
- The module catalogue lists the new Postcode Normalizer 1.0.1.

### Fixed

- The module catalogue gave Native CSV Update Fix the slug `native-csvupdate-fix`, so its changelog link pointed at a repository that does not exist; it is `native-csv-update-fix`, like its other links.

## [1.8.3] - 2026-10-19

### Changed

- The documentation and support links in `composer.json`, the README and the module catalogue point at the GitHub repository: its README and its issues.
- The About pages take **Documentation** and **Support** from the module catalogue (the repository's README and issues) and list github.com/smcstylus next to www.smcstylus.com; the catalogue's icon comes from this repository.

## [1.8.2] - 2026-10-19

### Changed

- File headers give the author with email, website and the module's GitHub repository, in one format; the per-file `@version` tags, which no longer matched the module version, and the repeated feature lists are gone.
- The changelog, issues and home page links in `composer.json`, the README and the module catalogue point at the GitHub repository.
- The module catalogue is read from GitHub first, then from smcstylus.com, then from the bundled copy; the Modules page and Help say so, and the footer links to www.smcstylus.com and github.com/smcstylus.
- The module catalogue lists the 2026-10-19 releases.

### Fixed

- The fetched module catalogue was never cached (a JSON flag passed where a yes/no was expected), so every visit to the Modules page tried the remote feeds again.

## [1.8.1] - 2026-10-18

### Added

- Admin texts in English, Romanian, French, German and Italian: the Modules page, the shared
  About and Help page frames, the form widgets and this module's Help, which had none.

### Fixed

- The Help page described the logger as writing nothing in production; it now says warnings
  and errors are written, and documents the XML check on staging and the module links on the
  Modules page.

### Changed

- The module catalogue lists Main Core 1.8.1 and Tab Manager 2.6.2.

## [1.8.0] - 2026-10-18

### Added

- On the SMCstylus Modules page every installed and enabled module links, after Repository,
  to its Help, About and Settings pages, those it has and the admin role may open, taken
  from its admin menu entries.

### Changed

- The module catalogue lists Main Core 1.8.0 and Native CSV Update Fix 2.1.0.

## [1.7.5] - 2026-10-18

### Fixed

- The SMCstylus logger wrote nothing at all in production mode, so errors of every SMCstylus module on a live store were lost. In production it now writes warnings and errors to `var/log/smcstylus_<module>.log`; developer mode still writes everything, default mode info and above.

### Changed

- The module catalogue lists the logging releases of 2026-10-18: Main Core 1.7.5, Blog 3.49.4, Company Name Normalizer 1.1.1, Guest VAT Checkout 1.2.1, Staging Bridge 1.2.1, Product Type Attribute 1.1.2, Tab Manager 2.6.1, Product Filters 1.2.1.

## [1.7.4] - 2026-10-18

### Added

- An XML check for staging (`Dev/XmlCheck.php`): in developer mode the XML files of every
  SMCstylus module are checked once they change, for byte order marks, UTF-8,
  well-formedness and against the XSD each one declares; only problems are written, to
  `var/log/smcstylus_xml_check.log`. In production it does nothing.

### Removed

- The XML validation in `registration.php`, which checked every XML file on every request
  in developer mode and logged a line per file.

### Fixed

- `etc/module.xml` held a `<description>` element the module schema does not allow.
- The shared Help page had no space between the module header card and the documentation below it.

### Changed

- The module catalogue lists Native CSV Update Fix 2.0.0 (released 2026-10-18), described for what it does, Open Source only.
- The module catalogue lists Product Type Attribute 1.1.1 (released 2026-10-18), with a general description.
- The module catalogue lists Sync Store Images 1.7.0 (released 2026-10-18), described for what it does, Open Source only.
- The module catalogue lists Tab Manager 2.6.0 (released 2026-10-18).
- The module catalogue lists Product Shortcodes 1.2.0 (released 2026-10-18).
- The module catalogue lists Product Filters 1.2.0 (released 2026-10-18), described for what it does now.
- The module catalogue lists Staging Bridge 1.2.0 (released 2026-10-18).
- The module catalogue lists Product Type Attribute 1.1.0 (released 2026-10-18), described for what it does.
- The module catalogue lists Guest VAT Checkout 1.2.0 (released 2026-10-17).
- The module catalogue lists Company Name Normalizer 1.1.0 (released 2026-10-17).
- The module catalogue lists Admin Preview Link 1.4.0 (released 2026-10-17), with a description of what it does now.
- Updated the Blog catalogue entry to release `3.1.0`, including configurable list controls, safer bulk taxonomy tools, post-specific CSS, translation groups and resilient media fallbacks.
- Updated the Blog catalogue entry to release `3.0.5`, using Magento's native Add New form container for bulk taxonomy pages.
- Updated the Blog catalogue entry to release `3.0.4`, including the native Add New-style bulk taxonomy pages and ordered grid buttons.

Toate modificările importante ale modulului sunt documentate în acest fișier.

Formatul urmează [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.7.3] - 2026-10-17

### Changed

- The module catalogue lists Blog on Steroids 3.49.2 under MIT.
- Two admin stylesheets said `@license Commercial` in their header; the module is MIT.

## [1.7.2] - 2026-09-30

### Added

- Înregistrări și pictograme administrative pentru Guest VAT Checkout și Company Name Normalizer.

### Changed

- Catalogul local reflectă versiunile curente Blog 3.0.1 și Guest VAT Checkout 1.1.2.
- Compatibilitatea declarată a modulelor a fost corectată la Magento 2.4.6-p3, versiunea testată efectiv.

### Fixed

- Normalizarea adreselor imaginilor din tabelul administrativ evită dublarea segmentelor de cale și păstrează adresele absolute.
- Au fost eliminate două resurse SVG vechi, iar documentația folosește acum resursa activă.

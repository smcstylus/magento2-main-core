<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="media/readme/logo-light.svg">
  <img src="media/readme/logo.svg" alt="SMCstylus" width="72">
</picture>

# Main Core

**The shared foundation of every SMCstylus Magento module: one admin menu, one modules page, one logger.**

[![Magento](https://img.shields.io/badge/Magento-2.4.5%20–%202.4.6--p15-EE672F?logo=magento&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-8.1%20–%208.2-777BB4?logo=php&logoColor=white)](#requirements)
[![License: MIT](https://img.shields.io/badge/License-MIT-2ea44f)](LICENSE)
[![Languages](https://img.shields.io/badge/i18n-en%20·%20ro%20·%20fr%20·%20de%20·%20it-0a7bbb)](#highlights)

[Highlights](#highlights) · [Logging](#logging) · [Screenshots](#screenshots) · [Install](#install) · [Documentation](https://github.com/smcstylus/magento2-main-core#readme)

<br>

<a href="media/readme/modules.png"><img src="media/readme/modules.png" alt="The SMCstylus Modules page" width="900"></a>

<sub>SMCstylus Modules: every module on the installation with its version, requirements, repository and its Help, About and Settings pages.</sub>

</div>

---

## Why

Every SMCstylus module needs the same things: a place in the admin menu, Help and About pages,
a log file of its own, small helpers. MainCore holds them once, so each module stays small and
they all look and behave the same.

## Highlights

<table>
<tr>
<td width="33%" valign="top">

### 🧭 One admin menu
**SMCstylus Tools** is the menu root every module hangs its pages under, grouped by domain as a
submenu (default), as tabs, or one column per module. Each module shows its Remix icon, and the menu
sits right below System in the sidebar.

</td>
<td width="33%" valign="top">

### 👁️ Roles and View as a Role

Every module page has its own switch in Magento's role screen, and a limited role sees exactly what is ticked: a module installed later stays hidden until you tick it, and a menu section with no page left disappears. **View as a Role** shows the admin as a chosen role, read only and in your session only, with a bar on every page and a way back.

### 📦 Modules page
Installed modules — enabled or not — with version, requirements, license, repository and
quick links to Help, About and Settings.

</td>
<td width="33%" valign="top">

### 🛒 Available modules
The module registry from the public repo-status repository (or www.smcstylus.com) lists the modules
not installed yet, with a local copy for when neither can be reached.

</td>
</tr>
<tr>
<td valign="top">

### 📝 A log file per module
`var/log/smcstylus_<module>.log`, with the level set by Magento's mode.

</td>
<td valign="top">

### 🧪 XML check on staging
In developer mode, the XML of every SMCstylus module is checked when it changes. Production
never runs it.

</td>
<td valign="top">

### 🧰 Shared helpers
Config, JSON, HTTP, media, store, validation and URL-key helpers, the Help/About page blocks,
an SVG sanitizer, signed tokens, the visitor's real address behind Cloudflare, image/process/job services and the icon fonts: Font Awesome 4.7 and 6 Free, Bootstrap Icons
(scoped, so they work next to the theme's own copies; see `view/base/web/icons/NOTICE.txt`) and
Remix Icon.

</td>
</tr>
</table>

## Logging

```php
use SMCstylus\MainCore\Logger\LoggerManager;

public function __construct(LoggerManager $loggerManager)
{
    // var/log/smcstylus_syncstoreimages.log
    $this->logger = $loggerManager->getForModule('SMCstylus_SyncStoreImages');
}
```

| Magento mode | Written to the module's log |
| --- | --- |
| developer | DEBUG and above |
| default | INFO and above |
| production | WARNING and above |

## Services for other modules

Small services any SMCstylus module can inject (the classes under `SMCstylus\MainCore\Model` and
`LoggerManager`; none needs configuration). Each does one job and returns a result instead of throwing, so cron and CLI code can run
them unattended. Use `Runner`, `ManagedBinary` and `BoundedRun` from cron or the CLI, never in a storefront request.

| Class | Contract |
| --- | --- |
| `Image\MediaPathGuard` | `isValidRelative()`, `confine()`, `inspect()`: a public media image is a plain png/jpeg/webp path under `pub/media`, outside the private roots (`customer`, `customer_address`, `downloadable`, `custom_options`, `import`, `tmp`, `captcha`) and hidden folders, with no symlink out of it and a declared size of at most 6000 px a side and 36 MP. |
| `Image\WebpConverter` | `convert($source, $target, $quality, $cwebpBinary)` writes a WebP copy of a JPEG or PNG (quality 40-95) with cwebp when a binary is given, otherwise with GD, and returns a `ConvertResult` (`status` done, not_smaller, refused or failed, bytes in and out, encoder, error). Written to a temporary file first, kept only when under 95 % of the source. |
| `Process\Runner` | `run($argv, $timeout, $cwd)` runs one child process from an argument list: no shell, fixed PATH, `nice -n 19`, output capped at 1 MB per stream, killed at the deadline; returns `exit`, `stdout`, `stderr`, `timedOut`. `isAvailable()` tells whether `proc_open` is allowed. |
| `Process\ManagedBinary` | `locate()` returns the first usable binary (system path, then a managed or custom path whose SHA-256 matches; never under `pub/` or `vendor/`). `install()` downloads pinned candidates into a folder under `var/smcstylus/`, verifies the checksums, runs the caller's self-test on a staged copy and only then replaces the target; returns an `InstallResult` (`ok`, `path`, `version`, `attempts`). |
| `Job\BoundedRun` | `execute($lockName, $budgetSeconds, $claimBatch, $processItem, $preflight, $onFailure, $jobCode)` is a time-boxed batch loop under a lock; returns a `RunSummary` (`claimed`, `processed`, `failed`, `stoppedBy` lock, budget, preflight or empty, `seconds`). A failing item goes to `$onFailure` and does not stop the run. Every run is also reported through the `smcstylus_job_run_after` event (`job_code`, the optional last argument or the lock name; `summary`). |
| `Fs\DiskFreeGuard` | `hasAtLeastMb($path, $mb)`: whether a path has at least that much free disk space. |
| `Security\VisitorIp` | `get()`: the visitor's address. Behind Cloudflare the `CF-Connecting-IP` header, believed only when the connection comes from Cloudflare's published networks (so a forged header sent straight to the server changes nothing); otherwise the connection's own address. `resolve()` and `isCloudflare()` are the pure checks behind it. |
| `Icon\RemixSvg` | `get($name)`: one Remix Icon (without the `ri-` prefix, e.g. `file-pdf-2-fill`) as a small standalone `<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">` with a single `<path>`, read from the bundled official symbol sprite (`Resources/remixicon`, v4.9.1), or `null` for an unknown or malformed name. The sprite is read without DTD or entities, the markup is rebuilt (never copied) and the path data is checked against a strict pattern; cached per request and in the Magento cache. For storefronts that draw an icon inline instead of loading the icon font. |
| `Icon\IconSvg` | `fromClass($class)`: an icon value exactly as the admin icon picker stores it (`ri-home-line`, `smc-fa6s fa-house`, `smc-fa6r fa-heart`, `smc-fa6b fa-github`, `smc-bi bi-cart`) as a small standalone, sanitized inline `<svg>` (`viewBox`, `fill="currentColor"`, `aria-hidden`, only `<path>` with `d` and `fill-rule`/`clip-rule`), or `null` when the library has no SVG source here (Font Awesome 4.7, a theme's own icon font) or the icon is not accepted: the caller keeps the icon font for those. Sources are the official symbol sprites in `Resources/`: Remix Icon 4.9.1 (through `RemixSvg`), Font Awesome Free 6.7.2 solid / regular / brands (icons CC BY 4.0, licence kept next to them) and Bootstrap Icons 1.13.2 (MIT); Font Awesome aliases (`fa-home`) resolve to the sprite's name through the library stylesheet. Read without DTD or entities, rebuilt rather than copied, cached (also misses) in the Magento cache. Self-check: `Test/check-icon-svg.php`. |
| `Icon\IconImageStore` | `check($path)` and `store($dir, $sourcePath)`: validates an uploaded PNG, JPG or WebP (up to 512 KB and 512 x 512 pixels), re-encodes it with GD and writes it atomically to `pub/media/smcstylus/<folder>/<sha1>.<ext>`, returning the relative path. `drop()` removes it only when nothing uses it, `url()` gives the public URL. Throws a `LocalizedException` with a plain message for a bad file or folder. |
| `Icon\IconMarkup` | `customSvg($raw)` makes an uploaded SVG safe and uniform (cleaned by `SvgSanitizer`, needs a viewBox, up to 64 KB, no fixed size, no root `style` or `class`, drawn in the text colour); `svgHtml($stored, $color)` (a stored custom SVG is cleaned again before printing) and `imgHtml($rel, $size, $class, $alt)` give the inline SVG or `<img ... loading="lazy">` markup for storefronts and emails. |
| `Block\Adminhtml\IconField` | The icon field for admin forms: library icon picker, colour, SVG upload, image upload and a Generate PNG button (draws the icon in a canvas). A library SVG comes from the admin endpoint `smcmaincore/icon/svg?name=` (Remix in practice); Generate PNG draws 128 x 128. Input names are plain without a prefix, `<prefix>[name]` with one. Needs a plain multipart `<form>` rendered by a template, not a UI-component form. |
| `Db\LikeEscape` | `contains($q)`: escapes `%`, `_` and `\` in a search text for a safe SQL `LIKE`. Pairs with the admin autocomplete widget (`SMCstylus_MainCore/js/autocomplete`). |
| `Url\LocalizedPages` | The URL key of a module's storefront page, one value per store view. A module lists its pages in its own `etc/di.xml` (setting path, default key, native route, optional query such as `section=vouchers`); links built with `getUrl()` for that route then come out as `/<key>` (global plugin, so emails too) and a frontend router sends `/<key>` to the native page. The native address keeps working; an empty or invalid key falls back to the default. Self-check: `Test/check-localized-pages.php`. |
| `Logger\LoggerManager::once()` | `once($channel, $level, $key, $message)` logs once per key and per process (at most 50 keys per channel), so a loop over many bad records cannot flood a log. |

## AI connectors

Since 1.25.0 MainCore holds one AI connection for every SMCstylus module. It is off until `Stores > Configuration > SMCstylus > Main Core > AI Connectors` has **AI Enabled** = Yes, and only administrators with full access see it. SMCstylus SeoLite is the first module using it.

- **16 providers**, each switched on separately: OpenAI, Anthropic Claude (API key only), Google Gemini, DeepSeek, Mistral, xAI Grok, OpenRouter, Kilo Code, OpenCode, MiniMax, NVIDIA NIM, Cloudflare Workers AI, Vercel AI Gateway, Xiaomi MiMo, Ollama and llama.cpp. Keys are stored encrypted; every base URL can be changed; the state is shown as Connected or Not connected with the reason, with the model list and a Reload models button. Plain Magento HTTP client, no new composer dependency.
- **ChatGPT sign-in**: OpenAI can use a ChatGPT Plus, Pro or Go subscription instead of an API key. Press Connect, log in, copy the address of the page at `127.0.0.1:1455` (it does not load, which is normal), paste it and press Finish.
- **Free Models Only** (OpenRouter, Kilo Code) is a display filter for the model lists; it never blocks a call.
- **Modules Allowed To Use AI**: lists only SMCstylus modules whose `composer.json` declares `"extra": {"smcstylus": {"ai": true}}` (missing or `false` = no AI). A listed module can use AI only when it is switched on there (off by default).
- **AI Calls** page (`SMCstylus Tools > About`): one row per call (module, provider, model, tokens, duration, status), filters and totals; no prompts or answers. Errors go to the rotated `var/log/smcstylus_main_core_ai.log`; rows and log files older than 90 days are deleted daily.

For module developers:

```php
$text = $aiService->generateText(
    caller: 'SMCstylus_X',          // must be switched on under Modules Allowed To Use AI
    prompt: 'Write a short description of ...',
    options: ['system' => '...', 'temperature' => 0.7, 'max_tokens' => 800]
);
```

It returns the text or throws one `AiException`; `isAvailable()`, `listProviders()` and `listModels()` are there to hide an AI button when nothing is connected. Show users a message of your own module when the call fails: an `AiException` message may contain the provider's error text.

## XML check

In **developer** mode only, MainCore checks the XML files of every SMCstylus module after a
request, and only the modules whose files changed since the last check: byte order mark,
UTF-8, well-formedness and the XSD each file declares. Problems go to
`var/log/smcstylus_xml_check.log`. Default and production modes skip it entirely.

## Screenshots

Click any screenshot to view it at full size.

**The SMCstylus Tools menu**

<a href="media/readme/menu.png"><img src="media/readme/menu.png" alt="The SMCstylus Tools admin menu" width="900"></a>

<sub>Every module adds its pages under the same menu root, each with its own icon.</sub>

## Requirements

- Magento Open Source 2.4.5 – 2.4.6-p15
- PHP 8.1 – 8.2

## Install

```bash
composer require smcstylus/module-main-core
bin/magento module:enable SMCstylus_MainCore
bin/magento setup:upgrade
bin/magento cache:flush
```

<details>
<summary>Without Composer</summary>

Copy the module to `app/code/SMCstylus/MainCore`, then run the `bin/magento` commands above from
`module:enable` on.

</details>

**Update:** `composer update smcstylus/module-main-core`, then `setup:upgrade` and `cache:flush`.

In the admin: **SMCstylus Tools → About SMCstylus → SMCstylus Modules** and **Help**.

From the command line:

```bash
bin/magento smc:modules:inspect   # platform, installed and available modules, as JSON
bin/magento smc:csvlog:test       # write a test entry into an SMCstylus log file
```

## Module registry

The **SMCstylus Modules** and About pages read a JSON list of every SMCstylus module (title, version,
licence, links, icon):

- Source: `https://raw.githubusercontent.com/smcstylus/repo-status/main/magento2/smcstylus_magento_modules.json`,
  then `https://smcstylus.com/dev/magento/smcstylus_magento_plugins.json`.
- Local copy: `var/smcstylus/maincore/plugin_feed.json`, served for 15 minutes between downloads.
- Refresh: at every `bin/magento setup:upgrade` and by the cron job `smcstylus_maincore_registry_refresh`,
  whose schedule is set in **Stores → Configuration → SMCstylus → Main Core → Module registry**:
  daily at 04:00 (default), weekly (Sunday 04:00) or off. Needs Magento's cron.
- Offline: the last downloaded copy is served whatever its age, unless the copy bundled in
  `etc/smcstylus_magento_modules.json` is newer (it records a higher Main Core version, as after an upgrade)
  or there is no local copy at all; the remote is retried once per 15 minutes.

### Module icon

An installed module brings its own icon to the **SMCstylus Modules** page, with no registry entry needed:
declare a Remix Icon class in the module's `composer.json`.

```json
"extra": { "smcstylus": { "icon_class": "ri-image-2-line" } }
```

Lowercase letters, digits, space, `-` and `_`, at most 64 characters (`^[a-z0-9][a-z0-9 _-]{0,63}$`);
anything else is ignored with a warning in the `maincore` log. Card icon priority: the module's own
`icon_class`, then the registry's `assets.icon_class`, then Main Core's built-in list, then `ri-puzzle-line`.

### Menu group

**Stores > Configuration > SMCstylus > Main Core > Admin menu > SMCstylus Tools layout** sets how the menu shows
the modules: **Submenu** (default: group, then module, then its pages, one module open at a time), **Tabs**
(one tab per group, the last one remembered) or **As declared** (one column per module, as before 1.12.0).
Submenu and Tabs group the modules by domain when the menu is shown; a module's `menu.xml` still declares
its section under `SMCstylus_MainCore::root`, so it works with any Main Core version. A module picks its group in
`composer.json`:

```json
"extra": { "smcstylus": { "menu_group": "catalog" } }
```

Groups: `catalog`, `checkout`, `content`, `marketing`, `security`, `redesign` (Admin Redesign), `developer`, `other`. An unknown value is
ignored; modules released before the field have their group built in, anything else goes to `other`.

## Links

- Repository: <https://github.com/smcstylus/magento2-main-core>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/magento2-main-core/issues>
- Packagist: <https://packagist.org/packages/smcstylus/module-main-core>

## License

MIT. See [LICENSE](LICENSE), and [NOTICE](NOTICE) for the parts that come from others.

© Mihai-Călin SIMION · smcstylus@gmail.com · [www.smcstylus.com](https://www.smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)

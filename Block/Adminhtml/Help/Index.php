<?php
/**
 * SMCstylus_MainCore – Help page block.
 *
 * The MainCore manual. Content only: the shared template
 * (`SMCstylus_MainCore::help.phtml`) turns these sections into the
 * page, the same as it does for every other SMCstylus module.
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Block\Adminhtml\Help;

use SMCstylus\MainCore\Block\Adminhtml\AbstractHelp;

class Index extends AbstractHelp
{
    /**
     * @inheritdoc
     */
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_MainCore';
    }

    /**
     * @inheritdoc
     */
    public function getIconClass(): string
    {
        return 'ri-stack-line';
    }

    /**
     * @inheritdoc
     */
    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_main_core']);
    }

    /**
     * @inheritdoc
     */
    public function getAboutUrl(): ?string
    {
        // MainCore does not ship an About page; the Modules dashboard is its
        // equivalent landing page.
        return null;
    }

    /**
     * @inheritdoc
     */
    public function getDocSections(): array
    {
        return [
            [
                'id' => 'overview',
                'title' => (string)__('What MainCore provides'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('SMCstylus_MainCore is the shared foundation every other SMCstylus module depends on. It has no feature an administrator turns on by itself; it is used through the other modules\' menus, and through the `SMCstylus Tools > About SMCstylus > SMCstylus Modules` dashboard this page belongs next to.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('The **SMCstylus Tools** admin menu root and the **SMCstylus** tab under `Stores > Configuration`, so every module attaches to one place instead of creating its own top-level entry.'),
                        (string)__('`LoggerManager`, one logging channel per module, so each module\'s log lines land in their own file instead of Magento\'s general `system.log`.'),
                        (string)__('`ModuleMeta` and `PluginFeed`, which read the installed modules\' versions and compare them against the remote module catalogue.'),
                        (string)__('The shared **About** and **Help** page machinery — `AbstractAbout`, `AbstractHelp`, the `about.phtml`/`help.phtml` templates and the `smc_admin_page` layout handle — that renders this very page.'),
                        (string)__('`IconFontProvider` and the form-widgets JS/CSS: an icon picker and an attribute inserter any module\'s edit form can turn on.'),
                        (string)__('The bundled icon fonts — Font Awesome 4.7, Font Awesome 6 Free (solid, regular, brands), Bootstrap Icons and Remix Icon — available to every module and to the storefront. All but Remix are scoped under their own classes (`smc-fa47`, `smc-fa6s`, `smc-fa6r`, `smc-fa6b`, `smc-bi`) with renamed font families, so they work next to whatever Font Awesome or Bootstrap the theme loads.'),
                        (string)__('`Security\\SvgSanitizer` (cleans uploaded SVGs) and `Security\\SignedToken` (HMAC-SHA256 signatures with a key per purpose, derived from the install\'s crypt key; nothing is signed or verified without one).'),
                        (string)__('The coupon guard: a storefront coupon code that gives nothing is refused and never shown next to shipping (see below).'),
                        (string)__('Optional copies of some modules\' pages in Magento\'s own menus, under the module\'s name and icon (see below).'),
                    ]],
                    ['type' => 'note', 'text' => (string)__('Every other SMCstylus module declares a `<sequence>` dependency on `SMCstylus_MainCore` in its `module.xml`, so MainCore is always installed and enabled before any module that needs it.')],
                ],
            ],
            [
                'id' => 'dashboard',
                'title' => (string)__('The Modules dashboard'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('`SMCstylus Tools > About SMCstylus > SMCstylus Modules` (`smcmaincore/modules/index`) is the single place that shows every SMCstylus module on this installation, split into three groups.')],
                    ['type' => 'table', 'head' => [(string)__('Group'), (string)__('What it means')], 'rows' => [
                        [(string)__('Installed and enabled'), (string)__('The module\'s code is present and Magento has it switched on.')],
                        [(string)__('Installed but disabled'), (string)__('Code present on disk, but the module is not loaded. Usually `bin/magento module:disable` was run, or the module failed to enable.')],
                        [(string)__('Available to install'), (string)__('Modules in the catalogue that are not yet on this installation at all.')],
                    ]],
                    ['type' => 'p', 'text' => (string)__('Every installed and enabled module links, after its repository, to its own **Help**, **About** and **Settings** pages: those it has, taken from its admin menu entries, and only those the current admin role may open.')],
                    ['type' => 'h3', 'text' => (string)__('Where the catalogue comes from')],
                    ['type' => 'p', 'text' => (string)__('The "Available to install" group, the version/description/licence shown for every module and the icon of each card come from the **module registry**, a JSON list published in the public `repo-status` repository: `https://raw.githubusercontent.com/smcstylus/repo-status/main/magento2/smcstylus_magento_modules.json` (with `www.smcstylus.com` as the second source).')],
                    ['type' => 'p', 'text' => (string)__('`PluginFeed` keeps a local copy at `var/smcstylus/maincore/plugin_feed.json` and serves it for 15 minutes before asking the remote again. When neither source can be reached, that local copy is served whatever its age, unless the copy bundled with the module at `etc/smcstylus_magento_modules.json` is newer (it records a higher Main Core version, as after an upgrade) or there is no local copy at all: then the bundled copy is served.')],
                    ['type' => 'p', 'text' => (string)__('The local copy is downloaded at every `setup:upgrade` and by a cron job whose schedule is set in `Stores > Configuration > SMCstylus > SMCstylus Main Core > Module registry > Refresh Schedule`: daily (04:00, the default), weekly (Sunday 04:00) or off. Needs Magento\'s cron.')],
                    ['type' => 'h3', 'text' => (string)__('Module icons')],
                    ['type' => 'p', 'text' => (string)__('An installed module brings its own icon: its `composer.json` declares `extra.smcstylus.icon_class` (a Remix Icon class, lowercase letters, digits, space, dash and underscore, at most 64 characters; anything else is ignored). The card shows that icon first, then the registry\'s `assets.icon_class`, then Main Core\'s built-in list, then a puzzle piece. New modules should declare it, so they look right even when they are missing from the registry.')],
                    ['type' => 'warn', 'text' => (string)__('Offline, the dashboard keeps working from the last downloaded copy, or the bundled one, so the list it shows can be older than what is actually published.')],
                ],
            ],
            [
                'id' => 'admin-pages',
                'title' => (string)__('Shared admin pages'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('A module gets an About or Help page by supplying content, not by building a page from scratch. Both pages share one template each and one CSS file, all shipped by MainCore, so every module\'s About and Help page looks and behaves the same.')],
                    ['type' => 'ol', 'items' => [
                        (string)__('Extend `SMCstylus\\MainCore\\Block\\Adminhtml\\AbstractAbout` for an About page, or `SMCstylus\\MainCore\\Block\\Adminhtml\\AbstractHelp` for a Help page (which itself extends `AbstractAbout`).'),
                        (string)__('Override `getModuleSystemName()` with the module\'s name, and for a Help page, `getDocSections()` with the manual. `AbstractHelp`\'s class docblock defines the exact shape a section and a block must have.'),
                        (string)__('Add a controller extending `Magento\\Backend\\App\\Action` whose `execute()` builds a `Magento\\Framework\\View\\Result\\Page`, sets the active menu and prepends the page title.'),
                        (string)__('Point a layout XML file at the shared template and include the `smc_admin_page` handle, which brings in the Remix Icon font and the shared page CSS.'),
                    ]],
                    ['type' => 'code', 'text' => "<update handle=\"smc_admin_page\"/>\n<block class=\"Vendor\\Module\\Block\\Adminhtml\\Help\\Index\"\n       name=\"vendor_module_help\"\n       template=\"SMCstylus_MainCore::help.phtml\"/>"],
                    ['type' => 'p', 'text' => (string)__('This page is built exactly that way: `SMCstylus\\MainCore\\Block\\Adminhtml\\Help\\Index` extends `AbstractHelp`, its layout is `smcmaincore_help_index.xml`, and its controller is `SMCstylus\\MainCore\\Controller\\Adminhtml\\Help\\Index`.')],
                ],
            ],
            [
                'id' => 'form-widgets',
                'title' => (string)__('Shared form widgets'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('`Block\\Adminhtml\\FormWidgets` and `view/adminhtml/web/js/form-widgets.js` provide two building blocks any module\'s edit form can use without writing its own JavaScript.')],
                    ['type' => 'h3', 'text' => (string)__('The icon picker')],
                    ['type' => 'p', 'text' => (string)__('Controls above an `icon_class` field: open a searchable modal, browse every icon class across the configured icon font libraries (Remix Icon, plus whatever the active theme already ships, such as Font Awesome), pick one, clear it, or preview whatever value is currently set. `IconFontProvider` reads the class lists straight out of each library\'s stylesheet, so nothing is hardcoded and upgrading a font changes the list with it.')],
                    ['type' => 'h3', 'text' => (string)__('The attribute inserter')],
                    ['type' => 'p', 'text' => (string)__('An "Insert attribute" bar above a content editor (TinyMCE or a plain textarea) that drops a directive at the cursor, so an editor can reference a per-record value without memorising its code. `FormWidgets` builds an empty bar by default; a module supplies its own items and directive by overriding `getInserterItems()` and `getInserterDirective()`.')],
                    ['type' => 'note', 'text' => (string)__('The same JS file also wires real collapse/expand behaviour onto Magento\'s per-scope fieldsets, which otherwise render inert because the admin theme does not ship the Bootstrap JS their markup expects.')],
                ],
            ],
            [
                'id' => 'logging',
                'title' => (string)__('Logging'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('`LoggerManager` hands out one Monolog channel per module name, cached for the request, instead of every module writing to Magento\'s shared `system.log`.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('Each channel writes to `var/log/smcstylus_<channel>.log`, for example `var/log/smcstylus_maincore.log` for MainCore\'s own channel.'),
                        (string)__('The channel name is sanitized to lowercase `a-z0-9_-`; anything else is dropped, and an empty result falls back to `maincore`.'),
                        (string)__('In **developer** mode the file receives everything from `DEBUG` up. In **default** mode it receives `INFO` and up. In **production** mode it receives `WARNING` and up, so the errors of a live store are kept while routine lines are not written.'),
                        (string)__('Every line also carries the calling file and line for `WARNING` and above, and the current admin user\'s id and username when one is logged in.'),
                    ]],
                    ['type' => 'p', 'text' => (string)__('A module obtains its channel by injecting `LoggerManager` and calling `->get(\'channel\')` with its own short name (`Modules.php` and `PluginFeed.php` both use `\'maincore\'`), or `->getForModule(\'SMCstylus_ModuleName\')`, which derives the channel from the module name automatically. Classes that prefer not to inject `LoggerManager` directly can instead use the `ModuleLoggerTrait`, which derives the module name from its own namespace and exposes `logInfo()`, `logWarning()`, `logError()`, `logDebug()` and `logException()` helpers.')],
                ],
            ],
            [
                'id' => 'services',
                'title' => (string)__('Services for other modules'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('MainCore ships small services that any SMCstylus module can inject (`SMCstylus\\MainCore\\Model` classes and `LoggerManager`, none needs configuration). Each does one job and returns a result instead of throwing, so a cron job or a CLI command can run them unattended.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('`Image\\MediaPathGuard` (`isValidRelative()`, `confine()`, `inspect()`) decides what a public media image is: a plain png/jpeg/webp path under `pub/media`, outside Magento\'s private roots (`customer`, `customer_address`, `downloadable`, `custom_options`, `import`, `tmp`, `captcha`) and hidden folders, no symlink out of it, and a declared size of at most 6000 px a side and 36 MP.'),
                        (string)__('`Image\\WebpConverter::convert($source, $target, $quality, $cwebpBinary)` writes a WebP copy of a JPEG or PNG (quality 40-95) with cwebp when a binary is given, otherwise with GD, and returns a `ConvertResult` (`status` done, not_smaller, refused or failed, bytes in and out, encoder, error). The copy goes to a temporary file first and is kept only when it is under 95 % of the source.'),
                        (string)__('`Process\\Runner::run($argv, $timeout, $cwd)` runs one child process from an argument list: no shell, a fixed PATH, `nice -n 19`, output capped at 1 MB per stream, killed at the deadline. It returns `exit`, `stdout`, `stderr` and `timedOut`; `isAvailable()` tells whether `proc_open` is allowed on this server.'),
                        (string)__('`Process\\ManagedBinary`: `locate()` returns the first usable binary (a system path, then a managed or custom path whose SHA-256 matches; never one under `pub/` or `vendor/`); `install()` downloads pinned candidates into a folder under `var/smcstylus/`, verifies the checksums, runs the caller\'s self-test on a staged copy and only then replaces the target. It returns an `InstallResult` (`ok`, `path`, `version`, `attempts`).'),
                        (string)__('`Job\\BoundedRun::execute($lockName, $budgetSeconds, $claimBatch, $processItem, $preflight, $onFailure)` is a time-boxed batch loop under a lock. It returns a `RunSummary` (`claimed`, `processed`, `failed`, `stoppedBy` lock, budget, preflight or empty, `seconds`); one failing item is reported to `$onFailure` and does not stop the run.'),
                        (string)__('`smcstylus_job_run_after` is dispatched after every `BoundedRun::execute()` run, also one stopped by the lock, with `job_code` (the optional last argument, else the lock name) and `summary` (the `RunSummary`). A failing listener is logged and never changes the result.'),
                        (string)__('`Fs\\DiskFreeGuard::hasAtLeastMb($path, $mb)` says whether a path has at least that much free disk space.'),
                        (string)__('`Security\\VisitorIp::get()` returns the visitor\'s address: behind Cloudflare the CF-Connecting-IP header, believed only when the connection comes from Cloudflare\'s published networks, so a forged header sent straight to the server changes nothing; otherwise the connection\'s own address. `resolve()` and `isCloudflare()` are the pure checks behind it.'),
                        (string)__('`LoggerManager::once($channel, $level, $key, $message)` logs a message once per key and per process (at most 50 keys per channel are remembered), so a loop over many bad records cannot flood a log.'),
                        (string)__('`Icon\\RemixSvg::get($name)` returns one bundled Remix icon (for example `home-line`) as a small standalone inline `<svg>` in the text colour (`fill="currentColor"`, aria-hidden), or null for an unknown name, so a storefront can draw it without loading the icon font.'),
                        (string)__('`Icon\\IconSvg::fromClass($class)` does the same for any icon value the admin icon picker stores (`ri-home-line`, `smc-fa6s fa-house`, `smc-bi bi-cart` …), from the official sprite of its library; null when the library has no SVG source, so the caller falls back to the font.'),
                        (string)__('`Icon\\IconMarkup` prints icons safely: `customSvg($raw)` cleans an uploaded SVG (sanitized, viewBox required, no fixed size, no root style or class, drawn in the text colour; throws with the reason), `svgHtml($stored, $color)` prints a stored Remix or custom SVG in a #rrggbb colour, cleaned again (null if it cannot be), and `imgHtml($rel, $size, $class, $alt)` gives the img tag of a stored image.'),
                        (string)__('`Icon\\IconImageStore` keeps icon images: `store($dir, $sourcePath)` checks a png, jpg or webp, re-encodes it (metadata and trailing bytes dropped) and saves it as `$dir/<sha1>.<ext>` under `pub/media/smcstylus/…`; `check()` throws with the reason a file is refused, `drop($dir, $rel, $stillUsed)` removes a file only when nothing uses it, `url($rel)` gives its address.'),
                        (string)__('`SMCstylus\\MainCore\\Block\\Adminhtml\\IconField` is a ready admin field for choosing an icon: a Remix icon with a colour, a custom SVG or an image, with a live preview and a Generate PNG button (128 x 128). It needs a plain multipart form rendered by a template, not a UI-component form; the admin endpoint `smcmaincore/icon/svg?name=` gives it the SVG of a picked Remix icon.'),
                        (string)__('`Mail\\AlertMailer::send($templateId, $recipients, $vars, $senderIdentity)` sends one transactional email (any module\'s template) to a list of addresses; invalid addresses are dropped and logged, and an empty list or a transport failure returns false.'),
                        (string)__('`SMCstylus_MainCore/js/autocomplete` attaches a remote-search dropdown to an admin text input (`autocomplete(input, {url, minChars, delay, params, render, onPick})`, keyboard and ARIA included; the layout adds `SMCstylus_MainCore::css/autocomplete.css`). On the server, `Db\\LikeEscape::contains($q)` turns the typed text into a LIKE pattern with %, _ and the backslash matched literally.'),
                    ]],
                    ['type' => 'warn', 'text' => (string)__('Use `Runner`, `ManagedBinary` and `BoundedRun` from cron or the CLI, never inside a storefront request.')],
                ],
            ],
            [
                'id' => 'coupons',
                'title' => (string)__('Coupon guard'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Magento keeps a coupon code on the cart as soon as its cart price rule validates, even when the rule gives nothing (a 0% discount and no free shipping). The code is then saved on the order and, with no discount line, printed next to shipping: "Shipping & Handling (CODE)". The two settings in `Stores > Configuration > SMCstylus > Main Core > Coupons`, both on by default and set per store view, stop this.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('**Refuse Codes That Give Nothing**: after Magento applied a code (cart page, checkout, REST or GraphQL), a code whose rule gives the cart no discount and no free shipping is taken off again and the customer reads "The coupon code "CODE" does not apply to the products in your cart." Free shipping granted by the rule counts while no shipping method is chosen yet.'),
                        (string)__('When an order is placed with a code that gave nothing (no discount, and no free shipping that really brought shipping to 0: a table rate may still charge, or the cart changed after the code was accepted), the code is not stored on the order and not counted as used. An order with any discount is left as it is.'),
                        (string)__('**No Coupon Code Next to Shipping**: the order, invoice and credit memo totals in the customer account, the emails and the admin show the shipping line without the code in brackets, also next to "Excl. Tax" and "Incl. Tax". The discount line keeps its description.'),
                    ]],
                    ['type' => 'note', 'text' => (string)__('A module that explains its own codes, such as Newsletter Coupon, keeps its messages: for its codes its reason replaces the guard\'s message. Switching a setting off brings back Magento\'s behaviour.')],
                ],
            ],
            [
                'id' => 'roles',
                'title' => (string)__('Roles and what they see'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Every module and page has its own switch in `System > Permissions > User Roles > (role) > Role Resources`. A limited role sees exactly what is ticked there: a page without a tick stays hidden, also for a module installed later, and a section or tab with no page left disappears from the menu.')],
                    ['type' => 'p', 'text' => (string)__('`SMCstylus Tools > SMCstylus Modules > View as a Role` shows the admin as a chosen role, with a red bar and a way back. Saving, deleting and sending are refused meanwhile, and the Administrators keep their access: only your session changes, and it ends when you log out.')],
                ],
            ],
            [
                'id' => 'native-menus',
                'title' => (string)__('Pages in Magento\'s own menus'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Some modules can also list their main pages in Magento\'s own admin menus, next to the pages they belong with: for example the return requests under Sales, the feeds under Catalog › Tools, Cron Manager under System › Tools. The pages stay in SMCstylus Tools too. In the native menu the module shows as in SMCstylus Tools: its icon and name, and its pages open under it on a click.')],
                    ['type' => 'p', 'text' => (string)__('`Stores > Configuration > SMCstylus > Main Core > Show in Magento\'s menus` has one switch per installed module that has a place, with the place written under it. All are off by default. Saving a switch rebuilds the admin menu; no cache flush is needed.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('A section that Magento does not have (Catalog › Design, Catalog › Tools, System › Security) is created at the end of that menu, once, even when several modules use it.'),
                        (string)__('The copies open the same pages and use the same permissions as the originals: an administrator sees only the pages their role allows, and a module or section with no allowed page is not shown.'),
                        (string)__('A module that is not installed or is disabled, a page that does not exist and a native menu this Magento version does not have are skipped.'),
                    ]],
                    ['type' => 'p', 'text' => (string)__('A module chooses its place in `composer.json`, `extra.smcstylus.native_menu`: `parent` (the native menu item, for example `Magento_Backend::system`), `section` (an existing section id, optional), `section_title` (the section found by this title, or created with it) and `pages` (the module\'s own menu item ids, in order). Main Core carries the places of the modules released before the field in `etc/smcstylus_native_menus.json`; a module\'s own declaration wins.')],
                    ['type' => 'code', 'text' => "\"extra\": { \"smcstylus\": { \"native_menu\": {\n    \"parent\": \"Magento_Backend::system\",\n    \"section\": \"Magento_Backend::system_tools\",\n    \"section_title\": \"Tools\",\n    \"pages\": [\"SMCstylus_CronManager::overview\", \"SMCstylus_CronManager::jobs\"]\n} } }"],
                ],
            ],
            [
                'id' => 'ai-connectors',
                'title' => (string)__('AI connectors'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Main Core can connect AI providers once, so that SMCstylus modules can ask for a text answer without knowing anything about providers. Nothing uses it yet and it is off until you switch it on in `Stores > Configuration > SMCstylus > Main Core > AI Connectors` (default scope only). Only administrators with full access see these settings and the AI Calls page.')],
                    ['type' => 'ol', 'items' => [
                        (string)__('Set **AI Enabled** to Yes, open the section of a provider, switch it on, enter its key (or URL, or Account ID) and save. The keys are stored encrypted.'),
                        (string)__('The section shows **Connected** or **Not connected** with the reason, and the models found. Use **Reload models** to refresh the list; it is also refreshed on save.'),
                        (string)__('Choose the **Default Provider** and, in each provider, its **Default Model**.'),
                        (string)__('Under **Modules Allowed To Use AI** switch on every module that may use AI. Only SMCstylus modules that declare AI use are listed there; the section stays hidden until one does. A module that is not switched on is refused.'),
                    ]],
                    ['type' => 'p', 'text' => (string)__('Providers: OpenAI, Anthropic Claude (API key only), Google Gemini, DeepSeek, Mistral, xAI Grok, OpenRouter, Kilo Code, OpenCode, MiniMax, NVIDIA NIM, Cloudflare Workers AI (token and Account ID), Vercel AI Gateway, Xiaomi MiMo, Ollama and llama.cpp (server URL; the Magento server must be able to reach it). Every base URL can be changed.')],
                    ['type' => 'h3', 'text' => (string)__('OpenAI with a ChatGPT subscription')],
                    ['type' => 'p', 'text' => (string)__('In the OpenAI section choose the method **ChatGPT subscription** (Plus, Pro or Go) instead of an API key, then:')],
                    ['type' => 'ol', 'items' => [
                        (string)__('Press **Connect with ChatGPT**; the OpenAI page opens in a new tab.'),
                        (string)__('Log in and allow access.'),
                        (string)__('The browser then lands on a page at `127.0.0.1:1455` that does not load. This is normal.'),
                        (string)__('Copy the whole address of that page from the address bar, paste it into **Return address** and press **Finish**.'),
                    ]],
                    ['type' => 'p', 'text' => (string)__('The connected account is shown with a **Disconnect** button. If OpenAI refuses the renewal, the state becomes "Reconnect needed": connect again.')],
                    ['type' => 'h3', 'text' => (string)__('Free models only')],
                    ['type' => 'p', 'text' => (string)__('OpenRouter and Kilo Code have **Free Models Only**. It is only a display filter: the model lists show just the free models. It does not block a call: a module that asks for a model that is not free gets it.')],
                    ['type' => 'h3', 'text' => (string)__('AI Calls and the log')],
                    ['type' => 'p', 'text' => (string)__('Every call, successful or not, is a row in `SMCstylus Tools > About > AI Calls` (module, provider, model, tokens, duration, status), with filters and totals. Prompts, answers and keys are never stored. Errors are written to `var/log/smcstylus_main_core_ai.log`, and with **Log Every AI Call** also the successful calls; the file rotates at 5 MB. Rows and log files older than 90 days are deleted every day.')],
                    ['type' => 'h3', 'text' => (string)__('For module developers')],
                    ['type' => 'p', 'text' => (string)__('Inject `SMCstylus\\MainCore\\Model\\Ai\\AiService`. It returns the text or throws one `AiException` with a readable message; `isAvailable()`, `listProviders()` and `listModels()` let a module hide its AI button when nothing is connected.')],
                    ['type' => 'code', 'text' => "\$text = \$aiService->generateText(\n    caller: 'SMCstylus_X',\n    prompt: 'Write a short description of ...',\n    options: ['system' => '...', 'temperature' => 0.7, 'max_tokens' => 800]\n);"],
                    ['type' => 'warn', 'text' => (string)__('The caller must be an installed SMCstylus module whose composer.json declares `"extra": {"smcstylus": {"ai": true}}` (missing or false means no) and that is switched on under Modules Allowed To Use AI, or the call is refused. This is a safeguard against use by mistake, not a security barrier.')],
                ],
            ],
            [
                'id' => 'xml-check',
                'title' => (string)__('XML check on staging'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('In **developer** mode, which a staging installation runs in, MainCore checks the XML files of every SMCstylus module when one of them changes: no byte order mark, valid UTF-8, well formed, and valid against the XSD the file declares. Only problems are written, to `var/log/smcstylus_xml_check.log`.')],
                    ['type' => 'note', 'text' => (string)__('In **production** mode the check never runs, so it costs a live store nothing.')],
                ],
            ],
            [
                'id' => 'requirements',
                'title' => (string)__('Requirements and versioning'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Every SMCstylus module that needs MainCore declares a floor version for it, for example `SMCstylus_MainCore>=1.8.4` in its `composer.json` `extra.smcstylus.requires` (or the catalogue\'s `requires` array), so an administrator installing that module also gets a MainCore new enough to support it.')],
                    ['type' => 'warn', 'text' => (string)__('A module\'s own version must be identical in `composer.json` (`version`) and in `etc/module.xml` (`setup_version`). The dashboard and the About/Help pages prefer the `composer.json` value when both are readable; if the two disagree, whichever one gets displayed will not match the other, and the mismatch usually means a release step was skipped.')],
                    ['type' => 'p', 'text' => (string)__('MainCore declares no dependency on any other SMCstylus module: it is the one every other module requires, not the other way round. Its own version is shown at the top of this page.')],
                ],
            ],
            [
                'id' => 'troubleshooting',
                'title' => (string)__('Troubleshooting'),
                'blocks' => [
                    ['type' => 'table', 'head' => [(string)__('Symptom'), (string)__('Cause and fix')], 'rows' => [
                        [(string)__('A module is missing from the dashboard entirely'), (string)__('The dashboard only lists modules whose name starts with `SMCstylus_`. Confirm the module is actually registered (`bin/magento module:status`) and that its `registration.php` uses that vendor prefix.')],
                        [(string)__('A module shows as "Installed but disabled"'), (string)__('Its code is present but Magento has it switched off. Enable it with `bin/magento module:enable <Vendor_Module>` and run setup upgrade.')],
                        [(string)__('The catalogue looks stale, or a module you know was just published is missing from "Available to install"'), (string)__('The feed is cached for 15 minutes; use **Refresh** on the dashboard to force a re-fetch. If neither GitHub nor `www.smcstylus.com` can be reached the page is silently serving the bundled `etc/smcstylus_magento_modules.json`, which is only as current as MainCore\'s own last release.')],
                        [(string)__('Icons are not rendering on an About, Help or Modules page'), (string)__('The page is missing the `smc_admin_page` layout handle, so the bundled Remix Icon stylesheet was never loaded. Add `<update handle="smc_admin_page"/>` to the page\'s layout XML.')],
                        [(string)__('A module\'s custom admin page renders unstyled, with no panels or spacing'), (string)__('Same cause as above: the layout is missing `<update handle="smc_admin_page"/>`, so `admin-pages.css` was never included.')],
                        [(string)__('The icon picker or attribute inserter does not appear on a form'), (string)__('`FormWidgets::getInserterItems()` returns an empty array by default, which tells the JS not to build the bar at all. A module must override it (and usually `getInserterDirective()`) to supply its own items.')],
                        [(string)__('A module\'s log file never appears under `var/log`'), (string)__('The file is created on the first line written. In **production** mode only warnings and errors are written, so a module that had none has no file yet; informational lines appear only in **default** or **developer** mode.')],
                    ]],
                ],
            ],
        ];
    }
}

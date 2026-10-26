<?php
/**
 * SMCstylus_MainCore – builds the scoped icon stylesheets in view/base/web/icons.
 *
 * Usage (plain PHP CLI, no Magento):
 *   php tools/build-scoped-icons.php <fontawesome-free package dir> <bootstrap-icons package dir>
 * The package directories are the extracted `npm pack` tarballs of @fortawesome/fontawesome-free 6.x and
 * bootstrap-icons; Font Awesome 4.7 comes from this module's own copy in view/frontend/web. Nothing of the
 * packages is executed: only their CSS is read (codepoints must be plain "\hex" escapes), their woff2 fonts
 * and licence files are copied.
 *
 * Every output stylesheet renames its @font-face family and puts every rule under one scope class with
 * two-class glyph rules (.smc-fa47.fa-cart-plus:before), so a theme's own Font Awesome or Bootstrap Icons, of
 * any version, can neither change these icons nor be changed by them.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' || $argc !== 3) {
    fwrite(STDERR, "usage: php tools/build-scoped-icons.php <fontawesome-free dir> <bootstrap-icons dir>\n");
    exit(2);
}

$module = dirname(__DIR__);
$out = $module . '/view/base/web/icons';
[$faDir, $biDir] = [rtrim($argv[1], '/'), rtrim($argv[2], '/')];

$fail = static function (string $msg): never {
    fwrite(STDERR, "error: $msg\n");
    exit(1);
};
$read = static function (string $file) use ($fail): string {
    $s = @file_get_contents($file);
    return $s === false || $s === '' ? $fail("cannot read $file") : $s;
};
$copy = static function (string $from, string $to) use ($fail): void {
    if (!is_dir(dirname($to)) && !mkdir(dirname($to), 0775, true) || !copy($from, $to)) {
        $fail("cannot copy $from");
    }
};
$write = static function (string $file, string $css) use ($fail): void {
    if (!is_dir(dirname($file)) && !mkdir(dirname($file), 0775, true) || file_put_contents($file, $css) === false) {
        $fail("cannot write $file");
    }
    echo 'wrote ' . substr($file, strlen(dirname(__DIR__)) + 1) . ' (' . strlen($css) . " bytes)\n";
};
/** The leading /*! ... *\/ attribution comment of a stylesheet, kept as required by its licence. */
$header = static function (string $css) use ($fail): string {
    return preg_match('#^\s*(/\*!.*?\*/)#s', $css, $m) ? $m[1] . "\n" : $fail('no attribution header found');
};
/** A codepoint value must be a single "\hex" escape: nothing else from the package reaches the output. */
$codepoint = static function (string $v) use ($fail): string {
    return preg_match('/^"\\\\[0-9a-fA-F]{1,6}"$/D', $v) ? $v : $fail("unexpected glyph value $v");
};
$note = static fn (string $what) => "/* $what, scoped for SMCstylus_MainCore by tools/build-scoped-icons.php (do not edit):"
    . " renamed font family, every rule under one scope class. */\n";
/**
 * Base rules: the scope class carries the font; [class] lifts the pseudo-element above a theme's
 * [class*=" x-"]::before, and its family, weight and style are !important so no theme rule changes the glyph.
 */
$base = static fn (string $scope, string $family, string $element, string $weight) =>
    ".$scope{" . $element . "}\n.$scope" . "[class]::before{font-family:'$family'!important;font-weight:$weight!important;"
    . "font-style:normal!important}\n";
$glyphs = static function (string $scope, array $names, string $pseudo) use ($fail): string {
    ksort($names, SORT_STRING);
    $css = '';
    foreach ($names as $name => $content) {
        if (!preg_match('/^(fa|bi)-[a-z0-9-]+$/D', $name)) {
            $fail("unexpected glyph name $name");
        }
        $css .= ".$scope.$name$pseudo{content:$content}\n";
    }
    return $css;
};

// ---- Font Awesome 4.7, from the module's own copy
$src = $read($module . '/view/frontend/web/css/font-awesome.min.css');
if (!str_contains($src, 'Font Awesome 4.7.0')) {
    $fail('view/frontend/web/css/font-awesome.min.css is not Font Awesome 4.7.0');
}
$family = 'SMC FontAwesome 4.7';
preg_match('/(?:^|\})\.fa\{([^}]*)\}/', $src, $fa) ?: $fail('no .fa rule in Font Awesome 4.7');
$names = [];
preg_match_all('/([^{}]+)\{content:("[^"]*")\}/', $src, $rules, PREG_SET_ORDER);
foreach ($rules as [, $selectors, $content]) {
    $sel = explode(',', $selectors);
    if (array_filter($sel, static fn ($s) => !preg_match('/^\.fa-[a-z0-9-]+:before$/D', $s))) {
        continue; // not a glyph rule (lists, stacks, ...)
    }
    foreach ($sel as $s) {
        $names[substr($s, 1, -7)] = $codepoint($content);
    }
}
count($names) >= 600 ?: $fail('too few Font Awesome 4.7 glyphs');
$copy($module . '/view/frontend/web/fonts/fontawesome-webfont.woff2', "$out/fa47/fontawesome-webfont.woff2");
$write("$out/fa47/smc-fa47.css", $header($src) . $note('Font Awesome 4.7.0')
    . "@font-face{font-family:'$family';src:url('fontawesome-webfont.woff2?v=4.7.0') format('woff2');font-weight:normal;font-style:normal}\n"
    . $base('smc-fa47', $family, str_replace('FontAwesome', "'$family'", $fa[1]), 'normal')
    . $glyphs('smc-fa47', $names, ':before'));

// ---- Font Awesome 6 Free: one stylesheet per style
$pkg = json_decode($read("$faDir/package.json"), true);
$version = (string)($pkg['version'] ?? '');
($pkg['name'] ?? '') === '@fortawesome/fontawesome-free' && preg_match('/^6\.\d+\.\d+$/D', $version) ?: $fail('not a Font Awesome Free 6.x package');
$cssMap = static function (string $css): array {
    preg_match_all('/\.(fa-[a-z0-9-]+)\s*\{\s*--fa:\s*("[^"]*")\s*;?\s*\}/', $css, $m, PREG_SET_ORDER);
    $map = [];
    foreach ($m as [, $name, $content]) {
        $map[$name] = $content;
    }
    return $map;
};
$core = $read("$faDir/css/fontawesome.css");
$styles = [
    'solid' => ['scope' => 'smc-fa6s', 'weight' => 900, 'font' => 'fa-solid-900.woff2', 'map' => $cssMap($core)],
    'regular' => ['scope' => 'smc-fa6r', 'weight' => 400, 'font' => 'fa-regular-400.woff2', 'map' => $cssMap($core)],
    'brands' => ['scope' => 'smc-fa6b', 'weight' => 400, 'font' => 'fa-brands-400.woff2', 'map' => $cssMap($read("$faDir/css/brands.css"))],
];
foreach ($styles as $style => $s) {
    // the style's own icons are its SVG files; aliases are the other names sharing their codepoints
    $own = array_map(static fn ($f) => 'fa-' . basename($f, '.svg'), glob("$faDir/svgs/$style/*.svg") ?: []);
    $points = array_flip(array_map($codepoint, array_intersect_key($s['map'], array_flip($own))));
    // a few icons exist in two styles but are listed only in the other style's stylesheet (fa-font-awesome): skipped
    count($points) >= count($own) - 5 ?: $fail("FA6 $style: too many icons without a codepoint");
    $names = array_filter($s['map'], static fn ($c) => isset($points[$c]));
    $family = 'SMC Font Awesome 6 ' . ucfirst($style);
    $copy("$faDir/webfonts/{$s['font']}", "$out/fa6/{$s['font']}");
    $write("$out/fa6/smc-fa6-$style.css", $header($core) . $note("Font Awesome Free $version, " . $style)
        . "@font-face{font-family:'$family';font-style:normal;font-weight:{$s['weight']};font-display:block;"
        . "src:url('{$s['font']}?v=$version') format('woff2')}\n"
        . $base($s['scope'], $family, "display:inline-block;font-family:'$family';font-style:normal;font-variant:normal;"
            . "font-weight:{$s['weight']};line-height:1;text-rendering:auto;-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale", (string)$s['weight'])
        . $glyphs($s['scope'], $names, '::before'));
}
$copy("$faDir/LICENSE.txt", "$out/fa6/LICENSE.txt");

// ---- Bootstrap Icons
$pkg = json_decode($read("$biDir/package.json"), true);
$version = (string)($pkg['version'] ?? '');
($pkg['name'] ?? '') === 'bootstrap-icons' && preg_match('/^1\.\d+\.\d+$/D', $version) ?: $fail('not a bootstrap-icons 1.x package');
$src = $read("$biDir/font/bootstrap-icons.css");
preg_match_all('/^\.(bi-[a-z0-9-]+)::before\s*\{\s*content:\s*("[^"]*")\s*;?\s*\}/m', $src, $m, PREG_SET_ORDER);
$names = [];
foreach ($m as [, $name, $content]) {
    $names[$name] = $codepoint($content);
}
count($names) >= 1000 ?: $fail('too few Bootstrap Icons glyphs');
$family = 'SMC Bootstrap Icons';
$copy("$biDir/font/fonts/bootstrap-icons.woff2", "$out/bi/bootstrap-icons.woff2");
$copy("$biDir/LICENSE", "$out/bi/LICENSE.txt");
$write("$out/bi/smc-bi.css", $header($src) . $note("Bootstrap Icons $version")
    . "@font-face{font-display:block;font-family:'$family';src:url('bootstrap-icons.woff2?v=$version') format('woff2')}\n"
    . ".smc-bi::before{display:inline-block;font-family:'$family';font-style:normal;font-weight:normal;font-variant:normal;"
    . "text-transform:none;line-height:1;vertical-align:-.125em;-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale}\n"
    . ".smc-bi[class]::before{font-family:'$family'!important;font-weight:normal!important;font-style:normal!important}\n"
    . $glyphs('smc-bi', $names, '::before'));

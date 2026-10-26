<?php
/**
 * SMCstylus_MainCore – finds and installs pinned helper binaries (for example cwebp).
 *
 * locate() prefers a binary already on the system, then a managed copy, then an admin-chosen one; the last two
 * only when their SHA-256 matches. install() downloads a pinned tarball over https, checks its SHA-256, extracts
 * only the one named member into a private temp dir, checks the binary's SHA-256, and only then makes it
 * executable at the target. Nothing is executed except through the caller's self-test. Anything under pub/ or
 * vendor/ is never returned. Meant for CLI and cron, never for a storefront request.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Process;

use SMCstylus\MainCore\Helper\Http;

class ManagedBinary
{
    public const KIND_SYSTEM = 'system';
    public const KIND_MANAGED = 'managed';
    public const KIND_CUSTOM = 'custom';

    private const MAX_DOWNLOAD = 20971520;
    private const DOWNLOAD_TIMEOUT = 120;
    private const SHA256 = '/^[0-9a-f]{64}$/';

    /** @var Http */
    private Http $http;

    /**
     * @param Http $http
     */
    public function __construct(Http $http)
    {
        $this->http = $http;
    }

    /**
     * First usable binary: an executable system candidate, else the managed or custom path whose SHA-256
     * matches. A path that resolves under pub/ or vendor/ is never returned.
     *
     * @param string[] $systemCandidates Absolute paths
     * @param string|null $managedPath
     * @param string|null $managedSha256
     * @param string|null $customPath
     * @param string|null $customSha256
     * @return array{path:string, kind:string}|null
     */
    public function locate(
        array $systemCandidates,
        ?string $managedPath,
        ?string $managedSha256,
        ?string $customPath,
        ?string $customSha256
    ): ?array {
        foreach ($systemCandidates as $candidate) {
            $real = $this->usable((string)$candidate, null, false);
            if ($real !== null) {
                return ['path' => $real, 'kind' => self::KIND_SYSTEM];
            }
        }
        $real = $this->usable((string)$managedPath, $managedSha256, true);
        if ($real !== null) {
            return ['path' => $real, 'kind' => self::KIND_MANAGED];
        }
        $real = $this->usable((string)$customPath, $customSha256, true);
        return $real !== null ? ['path' => $real, 'kind' => self::KIND_CUSTOM] : null;
    }

    /**
     * Tries each candidate in order and keeps the first that downloads, verifies, extracts, installs and passes
     * $selfTest. A failed candidate leaves nothing behind.
     *
     * @param array<int,array{version:string,url:string,tarballSha256:string,member:string,binarySha256:string}> $candidates
     * @param string $targetDir Must be a folder under var/smcstylus/
     * @param callable $selfTest function (string $path): ?string, null when the binary works, else the reason.
     *        It runs on a staged copy in a private temp dir BEFORE the target is touched, so callers must not
     *        keep that path; the installed path is InstallResult::$path.
     * @return InstallResult
     */
    public function install(array $candidates, string $targetDir, callable $selfTest): InstallResult
    {
        $target = $this->confinedTarget($targetDir);
        if ($target === null) {
            return new InstallResult(false, null, null, ['targetDir' => 'target dir must be under var/smcstylus']);
        }
        $attempts = [];
        foreach (array_values($candidates) as $i => $candidate) {
            $version = is_string($candidate['version'] ?? null) && $candidate['version'] !== ''
                ? $candidate['version'] : '#' . $i;
            try {
                $path = null;
                $reason = $this->installOne((array)$candidate, $target, $selfTest, $path);
            } catch (\Throwable $e) {
                $reason = 'error: ' . substr($e->getMessage(), 0, 120);
            }
            if ($reason === null) {
                $attempts[$version] = 'ok';
                return new InstallResult(true, $path, $version, $attempts);
            }
            $attempts[$version] = $reason;
        }
        return new InstallResult(false, null, null, $attempts);
    }

    /**
     * Returns null on success (installed path in $path) or the failure reason.
     *
     * @param array $c
     * @param string $target
     * @param callable $selfTest
     * @param string|null $path
     * @return string|null
     */
    private function installOne(array $c, string $target, callable $selfTest, ?string &$path): ?string
    {
        $url = $c['url'] ?? null;
        $member = $c['member'] ?? null;
        $tarSha = is_string($c['tarballSha256'] ?? null) ? strtolower($c['tarballSha256']) : '';
        $binSha = is_string($c['binarySha256'] ?? null) ? strtolower($c['binarySha256']) : '';
        if (!is_string($url) || !is_string($member)
            || !preg_match(self::SHA256, $tarSha) || !preg_match(self::SHA256, $binSha)) {
            return 'invalid candidate';
        }
        if (!$this->safeMember($member)) {
            return 'unsafe member path';
        }
        if (!str_starts_with($url, 'https://')) {
            return 'url must be https';
        }

        $response = $this->http->get($url, [], self::DOWNLOAD_TIMEOUT, 1);
        $status = (int)($response['status'] ?? 0);
        $body = (string)($response['body'] ?? '');
        if ($status !== 200) {
            return $status === 0 ? 'download failed' : 'download failed (HTTP ' . $status . ')';
        }
        if (strlen($body) > self::MAX_DOWNLOAD) {
            return 'download too large';
        }
        if (!hash_equals($tarSha, hash('sha256', $body))) {
            return 'tarball hash mismatch';
        }

        $tmp = $this->makeTmpDir();
        if ($tmp === null) {
            return 'cannot create temp dir';
        }
        try {
            $archive = $tmp . '/pkg.tar.gz';
            $out = $tmp . '/out';
            if (file_put_contents($archive, $body) === false || !mkdir($out, 0700)) {
                return 'cannot write temp files';
            }
            $this->extract($archive, $out, $member);

            $extracted = $out . '/' . $member;
            $realOut = realpath($out);
            $real = is_link($extracted) ? false : realpath($extracted);
            if ($real === false || $realOut === false || !is_file($real) || !str_starts_with($real, $realOut . '/')) {
                return 'member not extracted as a regular file';
            }
            if (!hash_equals($binSha, (string)hash_file('sha256', $real))) {
                return 'binary hash mismatch';
            }
            if (!chmod($real, 0755)) {
                return 'cannot chmod';
            }
            // the self-test runs on the staged file; the target is touched only after it passed
            $failure = $selfTest($real);
            if ($failure !== null) {
                return $failure !== '' ? $failure : 'self-test failed';
            }
            $final = $target . '/' . basename($member);
            // tmp and target are on the same filesystem under var/smcstylus, so rename() is atomic
            if (!@rename($real, $final)) {
                return 'cannot write target';
            }
            $path = $final;
            return null;
        } finally {
            $this->removeTree($tmp);
        }
    }

    /**
     * Extracts exactly one member. Magento's bootstrap unregisters the phar:// wrapper, which PharData needs,
     * so it is restored only for this call (the archive is already hash-verified) and removed again.
     *
     * @param string $archive
     * @param string $to
     * @param string $member
     * @return void
     */
    private function extract(string $archive, string $to, string $member): void
    {
        $wasOff = !in_array('phar', stream_get_wrappers(), true);
        if ($wasOff) {
            stream_wrapper_restore('phar');
        }
        try {
            (new \PharData($archive))->extractTo($to, $member, true);
        } finally {
            if ($wasOff) {
                stream_wrapper_unregister('phar');
            }
        }
    }

    /**
     * @param string $member
     * @return bool
     */
    private function safeMember(string $member): bool
    {
        if ($member === '' || $member[0] === '/' || str_contains($member, "\0") || str_contains($member, '\\')
            || str_ends_with($member, '/')) {
            return false;
        }
        foreach (explode('/', $member) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }
        return true;
    }

    /**
     * Realpath of an executable regular file outside pub/ and vendor/; when $expectedSha is required it must
     * match the file's SHA-256.
     *
     * @param string $path
     * @param string|null $expectedSha
     * @param bool $requireSha
     * @return string|null
     */
    private function usable(string $path, ?string $expectedSha, bool $requireSha): ?string
    {
        if ($path === '' || $path[0] !== '/') {
            return null;
        }
        $bp = realpath(BP);
        $real = realpath($path);
        if ($real === false || $bp === false || !is_file($real) || !is_executable($real)) {
            return null;
        }
        $forbidden = [BP . '/pub/', BP . '/vendor/'];
        $checks = [$path => $forbidden, $real => []];
        foreach (['/pub', '/pub/media', '/pub/static', '/vendor'] as $dir) {
            $resolved = realpath(BP . $dir);
            if ($resolved !== false) {
                $checks[$real][] = $resolved . '/';
            }
        }
        $checks[$real] = array_merge($checks[$real], [$bp . '/pub/', $bp . '/vendor/']);
        foreach ($checks as $subject => $prefixes) {
            foreach ($prefixes as $prefix) {
                if (str_starts_with((string)$subject, $prefix)) {
                    return null;
                }
            }
        }
        if ($requireSha) {
            $expected = strtolower((string)$expectedSha);
            if (!preg_match(self::SHA256, $expected) || !hash_equals($expected, (string)hash_file('sha256', $real))) {
                return null;
            }
        }
        return $real;
    }

    /**
     * Creates the target folder when needed and returns it, or null when it is not strictly under
     * BP/var/smcstylus/ (no `..`, and no symlink pointing out of it).
     *
     * @param string $dir
     * @return string|null
     */
    private function confinedTarget(string $dir): ?string
    {
        $root = realpath(BP . '/var/smcstylus');
        if ($root === false) {
            $root = realpath(BP . '/var');
            if ($root === false || (!is_dir($root . '/smcstylus') && !@mkdir($root . '/smcstylus', 0775))) {
                return null;
            }
            $root = realpath($root . '/smcstylus');
        }
        $dir = rtrim($dir, '/');
        if ($root === false || $dir === '' || $dir[0] !== '/' || str_contains($dir, "\0")
            || !str_starts_with($dir, $root . '/') || in_array('..', explode('/', $dir), true)) {
            return null;
        }
        // deepest existing ancestor must really be inside the root (symlinks)
        $existing = $dir;
        while (!file_exists($existing)) {
            $existing = dirname($existing);
        }
        $real = realpath($existing);
        if ($real === false || ($real !== $root && !str_starts_with($real, $root . '/'))) {
            return null;
        }
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }
        $real = realpath($dir);
        return $real !== false && str_starts_with($real, $root . '/') ? $real : null;
    }

    /**
     * @return string|null A fresh 0700 folder under var/smcstylus/tmp/
     */
    private function makeTmpDir(): ?string
    {
        $base = BP . '/var/smcstylus/tmp';
        if (!is_dir($base) && !@mkdir($base, 0775, true) && !is_dir($base)) {
            return null;
        }
        $dir = $base . '/mb_' . bin2hex(random_bytes(8));
        return @mkdir($dir, 0700) ? $dir : null;
    }

    /**
     * Removes a folder tree without following symlinks.
     *
     * @param string $dir
     * @return void
     */
    private function removeTree(string $dir): void
    {
        if (is_link($dir) || !is_dir($dir)) {
            @unlink($dir);
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..') {
                $this->removeTree($dir . '/' . $entry);
            }
        }
        @chmod($dir, 0700);
        @rmdir($dir);
    }
}

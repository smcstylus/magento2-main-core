<?php
/**
 * SMCstylus_MainCore – FilePathResolver (with Logger)
 *
 * Safe path resolution helper for backend operations.
 * Prevents directory traversal and enforces writes under VAR/.
 *
 * Responsibilities:
 *  • Canonicalize relative paths against a known base (VAR)
 *  • Validate that targets remain inside the base directory
 *  • Create folders atomically with correct permissions
 *  • Read/write/delete files via Magento File Driver
 *  • Sanitize file names for uploads/exports/logs
 *
 * Security Notes:
 *  • Only VAR directory is allowed by default
 *  • Disallows ".." traversal after normalization
 *  • Explicit methods throw LocalizedException on violations
 *
 * Logging:
 *  • Channel: smc_maincore → var/log/smcstylus_maincore.log
 *  • INFO for successful operations; ERROR with context on failures
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Helper;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem\Driver\File as FileDriver;
use SMCstylus\MainCore\Logger\LoggerManager;

class FilePathResolver
{
    /** Default chmod for new directories (magento deploys will re-own). */
    private const DIR_MODE = 0775;

    /** Default chmod for new files. */
    private const FILE_MODE = 0644;

    /** Subfolder used for SMCstylus artifacts under var/. */
    private const VENDOR_FOLDER = 'smcstylus';

    /** Centralized logger instance (MainCore channel). */
    private \Monolog\Logger $log;

    public function __construct(
        private readonly DirectoryList $dirList,
        private readonly FileDriver $file,
        LoggerManager $loggerManager
    ) {
        // Use a stable channel name so all MainCore helpers go to the same file.
        $this->log = $loggerManager->get('maincore');
    }

    /**
     * Resolve a relative path safely under VAR/smcstylus.
     *
     * Examples:
     *  resolve('exports/file.csv')  => /var/www/.../var/smcstylus/exports/file.csv
     *  resolve('..//evil')          => throws
     *
     * @param string $relative Relative path using "/" separators.
     * @param string|null $subRoot Optional sub-root inside VAR/smcstylus (e.g. 'csvupdate', 'syncstoreimages').
     * @return string Absolute canonical path (not necessarily existing).
     * @throws LocalizedException If path escapes the allowed base.
     */
    public function resolve(string $relative, ?string $subRoot = null): string
    {
        $this->log->info('FilePathResolver::resolve() called', [
            'relative' => $relative,
            'subRoot'  => $subRoot,
        ]);

        $base = rtrim($this->getVendorBase(), DIRECTORY_SEPARATOR);

        if ($subRoot !== null && $subRoot !== '') {
            $safeSub = $this->sanitizeFileName($subRoot);
            $base   .= DIRECTORY_SEPARATOR . $safeSub;
        }

        // Ensure the (sub)base path exists when resolving child paths.
        $this->ensureDirectory($base);

        try {
            $normalized = $this->normalizePath($relative);
        } catch (\Throwable $e) {
            $this->log->error('Path normalization failed', [
                'relative' => $relative,
                'error'    => $e->getMessage(),
            ]);
            throw $e;
        }

        $absolute = $base . DIRECTORY_SEPARATOR . $normalized;

        // Validate the final path stays inside base.
        if (!$this->isPathInside($base, $absolute)) {
            $this->log->error('Unsafe path detected (escape from base)', [
                'base'     => $base,
                'absolute' => $absolute,
                'input'    => $relative,
            ]);
            throw new LocalizedException(__('Unsafe path detected: %1', $relative));
        }

        $this->log->info('Resolved absolute path', ['absolute' => $absolute]);
        return $absolute;
    }

    /**
     * Ensure a directory exists (mkdir -p style).
     *
     * @param string $absolutePath
     * @return void
     * @throws LocalizedException
     */
    public function ensureDirectory(string $absolutePath): void
    {
        if ($this->file->isExists($absolutePath)) {
            if (!$this->file->isDirectory($absolutePath)) {
                $this->log->error('Path exists but is not a directory', ['path' => $absolutePath]);
                throw new LocalizedException(__('Path exists and is not a directory: %1', $absolutePath));
            }
            // Ok: already there.
            return;
        }

        // create directories recursively
        try {
            $this->file->createDirectory($absolutePath, self::DIR_MODE);
            $this->log->info('Created directory', [
                'path' => $absolutePath,
                'mode' => dechex(self::DIR_MODE),
            ]);
        } catch (\Throwable $e) {
            $this->log->error('Failed to create directory', [
                'path'  => $absolutePath,
                'error' => $e->getMessage(),
            ]);
            throw new LocalizedException(__('Cannot create directory: %1', $absolutePath));
        }
    }

    /**
     * Write file contents safely under VAR/smcstylus[/subRoot].
     * Creates parent directories when missing.
     *
     * @param string $relative
     * @param string $contents
     * @param string|null $subRoot
     * @return string Absolute written file path
     * @throws LocalizedException
     */
    public function putContents(string $relative, string $contents, ?string $subRoot = null): string
    {
        $path = $this->resolve($relative, $subRoot);
        $parent = \dirname($path);
        $this->ensureDirectory($parent);

        try {
            $this->file->filePutContents($path, $contents);
            // attempt to set sane mode (ignore errors on non-POSIX FS)
            @chmod($path, self::FILE_MODE);
            $this->log->info('Wrote file contents', [
                'path' => $path,
                'size' => strlen($contents),
            ]);
        } catch (\Throwable $e) {
            $this->log->error('Failed writing file', [
                'path'  => $path,
                'error' => $e->getMessage(),
            ]);
            throw new LocalizedException(__('Cannot write to file: %1', $relative));
        }

        return $path;
    }

    /**
     * Read file contents (throws if not found).
     *
     * @param string $relative
     * @param string|null $subRoot
     * @return string
     * @throws LocalizedException
     */
    public function getContents(string $relative, ?string $subRoot = null): string
    {
        $path = $this->resolve($relative, $subRoot);

        if (!$this->file->isExists($path) || !$this->file->isFile($path)) {
            $this->log->error('File not found while reading', ['path' => $path]);
            throw new LocalizedException(__('File not found: %1', $relative));
        }

        try {
            $contents = $this->file->fileGetContents($path);
            $this->log->info('Read file contents', [
                'path' => $path,
                'size' => strlen($contents),
            ]);
            return $contents;
        } catch (\Throwable $e) {
            $this->log->error('Failed reading file', [
                'path'  => $path,
                'error' => $e->getMessage(),
            ]);
            throw new LocalizedException(__('Cannot read file: %1', $relative));
        }
    }

    /**
     * Delete file if exists. Returns true on success or if file didn’t exist.
     *
     * @param string $relative
     * @param string|null $subRoot
     * @return bool
     * @throws LocalizedException
     */
    public function delete(string $relative, ?string $subRoot = null): bool
    {
        $path = $this->resolve($relative, $subRoot);

        if ($this->file->isExists($path) && $this->file->isFile($path)) {
            try {
                $ok = $this->file->deleteFile($path);
                $this->log->info('Deleted file', ['path' => $path, 'ok' => $ok]);
                return $ok;
            } catch (\Throwable $e) {
                $this->log->error('Failed deleting file', [
                    'path'  => $path,
                    'error' => $e->getMessage(),
                ]);
                throw new LocalizedException(__('Cannot delete file: %1', $relative));
            }
        }

        // Not existing is treated as success
        $this->log->info('Delete noop (file not found)', ['path' => $path]);
        return true;
    }

    /**
     * Get base path /var/.../var/smcstylus (creates it if missing).
     *
     * @return string
     * @throws LocalizedException
     */
    public function getVendorBase(): string
    {
        $var = rtrim($this->dirList->getPath(DirectoryList::VAR_DIR), DIRECTORY_SEPARATOR);
        $base = $var . DIRECTORY_SEPARATOR . self::VENDOR_FOLDER;

        if (!$this->file->isExists($base)) {
            $this->ensureDirectory($base);
        }

        return $base;
    }

    /**
     * Build a user-scoped subpath, e.g. var/smcstylus/{feature}/u{adminId}/file.csv
     *
     * @param int    $adminUserId
     * @param string $relative
     * @param string $featureKey short folder key, e.g. "csvupdate" / "syncstoreimages"
     * @return string Absolute path inside the user folder
     * @throws LocalizedException
     */
    public function resolveUserScoped(int $adminUserId, string $relative, string $featureKey): string
    {
        $featureKey = $this->sanitizeFileName($featureKey);
        $userFolder = 'u' . max(0, $adminUserId);

        return $this->resolve($userFolder . '/' . ltrim($relative, '/'), $featureKey);
    }

    /**
     * Sanitize a filename or folder name:
     *  • allow [A-Za-z0-9._-]
     *  • replace other chars with "_"
     *  • trim excessive underscores/dots
     *
     * @param string $name
     * @return string
     */
    public function sanitizeFileName(string $name): string
    {
        $name = \preg_replace('/[^A-Za-z0-9._-]+/u', '_', $name) ?? '';
        $name = \trim($name, '._-');

        // prevent empty names after sanitization
        return $name !== '' ? $name : 'file';
    }

    /**
     * Normalize a relative path by removing redundant separators and resolving "." / ".." parts.
     * Does not hit the filesystem (unlike realpath), so it works for non-existing targets.
     *
     * @param string $relative
     * @return string
     * @throws LocalizedException If path attempts to climb above base (.. at root).
     */
    public function normalizePath(string $relative): string
    {
        $relative = \str_replace('\\', '/', $relative);
        $relative = \preg_replace('#/+#', '/', $relative) ?? $relative;
        $relative = \ltrim($relative, '/');

        $parts = \explode('/', $relative);
        $stack = [];

        foreach ($parts as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                if (empty($stack)) {
                    // trying to go above root of the allowed base
                    throw new LocalizedException(__('Unsafe parent directory reference in path.'));
                }
                \array_pop($stack);
                continue;
            }
            $stack[] = $part;
        }

        return \implode(DIRECTORY_SEPARATOR, $stack);
    }

    /**
     * Check if $path is inside $base (prefix-safe; resolves to realpaths when possible).
     *
     * @param string $base
     * @param string $path
     * @return bool
     */
    public function isPathInside(string $base, string $path): bool
    {
        // Try realpath on base; path may not exist yet.
        $baseReal = \realpath($base) ?: $base;
        $pathReal = \realpath($path) ?: $path;

        $baseNorm = rtrim(\str_replace('\\', '/', $baseReal), '/').'/';
        $pathNorm = rtrim(\str_replace('\\', '/', $pathReal), '/');

        return \str_starts_with($pathNorm.'/', $baseNorm);
    }
}

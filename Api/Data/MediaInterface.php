<?php
/**
 * SMCstylus_MainCore – Media Interface.
 *
 * Contract for media/image operations across all SMCstylus modules:
 *  • File uploads with validation
 *  • Image resizing with caching
 *  • File path resolution (absolute, relative, URL)
 *  • File deletion and checks
 *
 * Implementations: MainCore\Helper\Media, Blog\Helper\Image, etc.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Api\Data;

use Magento\Framework\Exception\FileSystemException;

/**
 * Media operations interface
 */
interface MediaInterface
{
    /**
     * Get base media directory URL path (e.g., /media for most stores)
     *
     * @param int|null $storeId Store ID, null for current
     * @return string
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getBaseMediaPath(?int $storeId = null): string;

    /**
     * Get full media URL path including media base and module prefix
     *
     * @param int|null $storeId Store ID, null for current
     * @return string
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getMediaUrlPath(?int $storeId = null): string;

    /**
     * Get full media URL with optional path suffix
     *
     * @param int|null $storeId Store ID, null for current
     * @return string
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getBaseMediaUrl(?int $storeId = null): string;

    /**
     * Resolve media path for a relative file path
     *
     * @param string $path Relative path within media directory
     * @param int|null $storeId Store ID, null for current
     * @return string Full media URL
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getMediaPath(string $path, ?int $storeId = null): string;

    /**
     * Get file system path (absolute or relative)
     *
     * @param string $fileName File name or relative path
     * @param bool $isRelative Return relative (URL) or absolute (filesystem) path
     * @return string
     */
    public function getFilePath(string $fileName, bool $isRelative = true): string;

    /**
     * Upload file from $_FILES with validation
     *
     * @param string $field Form field name
     * @param string|null $destination Destination directory (null for default)
     * @return array|string Upload result with file info
     * @throws FileSystemException
     * @throws \Exception
     */
    public function uploadFile(string $field, ?string $destination = null);

    /**
     * Delete a file from media directory
     *
     * @param string $path Directory path
     * @param string $image File name
     * @return $this
     * @throws FileSystemException
     */
    public function removeFile(string $path, string $image);

    /**
     * Resize image with dimensions, optionally save to destination
     *
     * @param string $sourceImage Source file path (absolute)
     * @param string $destinationImage Destination file path
     * @param array $imageDimensions Array with 'width' and 'height' keys
     * @return $this
     * @throws FileSystemException
     * @throws \Exception
     */
    public function resizeImage(string $sourceImage, string $destinationImage, array $imageDimensions = []);

    /**
     * Check if file exists in media directory
     *
     * @param string $path File path
     * @return bool
     */
    public function isFile(string $path): bool;
}

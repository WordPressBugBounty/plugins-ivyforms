<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf;

use IvyForms\Services\Pdf\Engine\PdfWorkingDirectory;

/**
 * Decides which images may go into a document. Only two kinds do: a PNG or JPEG file
 * inside the uploads directory, and a well-formed PNG or JPEG data URI (a drawn
 * signature). Everything else, remote URLs and other paths included, is refused, so
 * rendering never reads outside uploads and never opens a connection.
 */
class PdfImageResolver
{
    /** A larger data URI is not a signature; it would only slow the render down. */
    private const MAX_DATA_URI_BYTES = 2097152;

    private const PNG_SIGNATURE = "\x89PNG\r\n\x1a\n";

    private const JPEG_SIGNATURE = "\xFF\xD8\xFF";

    private PdfWorkingDirectory $workingDirectory;

    public function __construct(PdfWorkingDirectory $workingDirectory)
    {
        $this->workingDirectory = $workingDirectory;
    }

    /**
     * @param string $source A data URI, an uploads URL or a path inside uploads
     * @return string|null What to put in an img src (a local path or the data URI); null when refused
     */
    public function resolve(string $source): ?string
    {
        $source = trim($source);
        if ($source === '') {
            return null;
        }

        if (strncasecmp($source, 'data:', 5) === 0) {
            return $this->resolveDataUri($source);
        }

        $path = $this->localPath($source);

        return $path !== null ? $this->resolveFile($path) : null;
    }

    /**
     * The file of a Media Library image, when it is stored inside uploads.
     */
    public function resolveAttachment(int $attachmentId): ?string
    {
        if ($attachmentId <= 0) {
            return null;
        }

        $path = get_attached_file($attachmentId);

        return is_string($path) && $path !== '' ? $this->resolveFile($path) : null;
    }

    /**
     * The data URI of a drawn signature: the stored value itself, or the src of the img tag
     * the entry screen gets it wrapped in.
     */
    public function dataUriIn(string $value): ?string
    {
        $pattern = '#^\s*(?:<img\b[^>]*?\ssrc=["\'])?(data:image/(?:png|jpe?g);base64,[A-Za-z0-9+/=\s]+)#i';

        return preg_match($pattern, $value, $match) === 1 ? trim($match[1]) : null;
    }

    /**
     * The PDF library needs the GD extension for every image that is not a JPEG.
     */
    protected function hasGd(): bool
    {
        return extension_loaded('gd');
    }

    private function resolveDataUri(string $source): ?string
    {
        if (preg_match('#^data:image/(png|jpe?g);base64,([A-Za-z0-9+/=\s]+)$#i', $source, $match) !== 1) {
            return null;
        }

        $bytes = base64_decode((string) preg_replace('/\s+/', '', $match[2]), true);
        if ($bytes === false || $bytes === '' || strlen($bytes) > self::MAX_DATA_URI_BYTES) {
            return null;
        }

        $type = $this->imageType($bytes);
        if ($type === null || !$this->canRender($type)) {
            return null;
        }

        return 'data:image/' . $type . ';base64,' . base64_encode($bytes);
    }

    private function resolveFile(string $path): ?string
    {
        $realPath    = realpath($path);
        $uploadsPath = realpath($this->workingDirectory->uploadsDirectory());
        if ($realPath === false || $uploadsPath === false || !is_file($realPath)) {
            return null;
        }

        // A symlink or ../ that leaves uploads is refused, like any other path outside it.
        if (strpos($realPath, $uploadsPath . DIRECTORY_SEPARATOR) !== 0) {
            return null;
        }

        $header = (string) file_get_contents($realPath, false, null, 0, 16);
        $type   = $this->imageType($header);

        return $type !== null && $this->canRender($type) ? $realPath : null;
    }

    /**
     * The path of an uploads URL, or the value itself when it already is an absolute path.
     */
    private function localPath(string $source): ?string
    {
        $uploadsUrl = $this->workingDirectory->uploadsUrl();
        $schemeless = static function (string $url): string {
            return (string) preg_replace('#^https?:#i', '', $url);
        };

        if (preg_match('#^(?:https?:)?//#i', $source) === 1) {
            $prefix = $schemeless($uploadsUrl) . '/';
            $url    = (string) strtok($schemeless($source), '?#');
            if (strpos($url, $prefix) !== 0) {
                return null;
            }

            return $this->workingDirectory->uploadsDirectory() . '/' . rawurldecode(substr($url, strlen($prefix)));
        }

        return strpos($source, '/') === 0 || preg_match('#^[A-Za-z]:[\\\\/]#', $source) === 1 ? $source : null;
    }

    private function imageType(string $bytes): ?string
    {
        if (strncmp($bytes, self::PNG_SIGNATURE, strlen(self::PNG_SIGNATURE)) === 0) {
            return 'png';
        }

        return strncmp($bytes, self::JPEG_SIGNATURE, strlen(self::JPEG_SIGNATURE)) === 0 ? 'jpeg' : null;
    }

    private function canRender(string $type): bool
    {
        return $type === 'jpeg' || $this->hasGd();
    }
}

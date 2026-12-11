<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Pdf\Engine;

/**
 * The folders the PDF library writes to: font metrics it caches on first use and its
 * temporary files. They live under uploads/ivyforms/pdf because the plugin folder may be
 * read-only, are created on the first render and hold no entry data between requests.
 */
class PdfWorkingDirectory
{
    private const HTACCESS = <<<'HTACCESS'
# IvyForms: working files of the PDF generator, never served.
<IfModule mod_authz_core.c>
    Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
    Order allow,deny
    Deny from all
</IfModule>

HTACCESS;

    private const WEB_CONFIG = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<configuration>
    <system.webServer>
        <security>
            <authorization>
                <remove users="*" roles="" verbs="" />
                <add accessType="Deny" users="*" />
            </authorization>
        </security>
    </system.webServer>
</configuration>

XML;

    private const INDEX = "<?php\n// Silence is golden.\n";

    private ?string $uploadsDirectory;

    private ?string $uploadsUrl;

    /**
     * @param string|null $uploadsDirectory The uploads base directory; null reads it from WordPress.
     * @param string|null $uploadsUrl       The URL of that directory; null reads it from WordPress.
     */
    public function __construct(?string $uploadsDirectory = null, ?string $uploadsUrl = null)
    {
        $this->uploadsDirectory = $uploadsDirectory;
        $this->uploadsUrl       = $uploadsUrl;
    }

    /**
     * The uploads base directory: the only place, besides the library's own folder, that a
     * document may read images from.
     */
    public function uploadsDirectory(): string
    {
        if ($this->uploadsDirectory === null) {
            $uploads = wp_upload_dir(null, false);
            $this->uploadsDirectory = (string) $uploads['basedir'];
        }

        return untrailingslashit($this->uploadsDirectory);
    }

    public function uploadsUrl(): string
    {
        if ($this->uploadsUrl === null) {
            $uploads = wp_upload_dir(null, false);
            $this->uploadsUrl = (string) $uploads['baseurl'];
        }

        return untrailingslashit($this->uploadsUrl);
    }

    public function rootDirectory(): string
    {
        return $this->uploadsDirectory() . '/ivyforms/pdf';
    }

    /**
     * @throws PdfEngineException When the folder cannot be created or written to
     */
    public function fontDirectory(): string
    {
        return $this->ensure('fonts');
    }

    /**
     * @throws PdfEngineException When the folder cannot be created or written to
     */
    public function tempDirectory(): string
    {
        return $this->ensure('tmp');
    }

    /**
     * Where a document is written for a moment when something needs it as a file (an email
     * attachment). Whoever writes there deletes it.
     *
     * @throws PdfEngineException When the folder cannot be created or written to
     */
    public function deliveryDirectory(): string
    {
        return $this->ensure('delivery');
    }

    private function ensure(string $name): string
    {
        $root      = $this->rootDirectory();
        $directory = $root . '/' . $name;

        if (!is_dir($directory) && !wp_mkdir_p($directory)) {
            throw new PdfEngineException(sprintf('The PDF working folder %s could not be created.', $directory));
        }

        if (!wp_is_writable($directory)) {
            throw new PdfEngineException(sprintf('The PDF working folder %s is not writable.', $directory));
        }

        // Nginx ignores .htaccess; the folders hold font metrics and short-lived temp files only.
        $this->writeIfMissing($root . '/.htaccess', self::HTACCESS);
        $this->writeIfMissing($root . '/web.config', self::WEB_CONFIG);
        $this->writeIfMissing($root . '/index.php', self::INDEX);
        $this->writeIfMissing($directory . '/index.php', self::INDEX);

        return $directory;
    }

    private function writeIfMissing(string $path, string $contents): void
    {
        if (is_file($path)) {
            return;
        }

        if (file_put_contents($path, $contents, LOCK_EX) === false) {
            error_log(sprintf('IvyForms: could not write %s in the PDF working folder.', $path));
        }
    }
}

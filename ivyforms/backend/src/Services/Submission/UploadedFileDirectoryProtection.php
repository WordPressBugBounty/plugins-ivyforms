<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

/**
 * Deny-all files for the private upload folders. The folders sit outside the document
 * root, but on some hosting layouts (an addon domain inside another site's web root)
 * that place is still served. Apache and LiteSpeed read .htaccess, IIS reads web.config,
 * and an empty index.php stops a directory listing where neither applies. Uploads are
 * served only through IvyForms, which reads the files from disk.
 */
final class UploadedFileDirectoryProtection
{
    /** The files protect() writes. Never an upload: the download routes do not serve them. */
    public const FILE_NAMES = ['.htaccess', 'web.config', 'index.php'];

    private const HTACCESS = <<<'HTACCESS'
# IvyForms: uploaded entry files are served only through IvyForms.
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

    /**
     * Writes the deny-all files into $topDirectory (they apply to everything below it) and
     * an empty index into $entryDirectory, where the files are. Existing files are kept, so
     * once they are all there a request costs one stat call per file.
     */
    public static function protect(string $topDirectory, string $entryDirectory): void
    {
        UploadedFilePrivateFileWriter::writeIfMissing($topDirectory . '/.htaccess', self::HTACCESS);
        UploadedFilePrivateFileWriter::writeIfMissing($topDirectory . '/web.config', self::WEB_CONFIG);
        UploadedFilePrivateFileWriter::writeIfMissing($topDirectory . '/index.php', self::INDEX);
        UploadedFilePrivateFileWriter::writeIfMissing($entryDirectory . '/index.php', self::INDEX);
    }

    /**
     * Removes the deny-all files and the directory itself when nothing else is left in it
     * (the last site folder was deleted on uninstall).
     */
    public static function removeFromEmptyDirectory(string $directory): void
    {
        $names = is_dir($directory) && !is_link($directory) ? scandir($directory) : false;
        if (!is_array($names) || array_diff($names, ['.', '..'], self::FILE_NAMES) !== []) {
            return;
        }

        foreach (array_intersect($names, self::FILE_NAMES) as $name) {
            UploadedFileMover::delete($directory . '/' . $name);
        }

        $left = scandir($directory);
        if (is_array($left) && count($left) === 2) {
            rmdir($directory);
        }
    }
}

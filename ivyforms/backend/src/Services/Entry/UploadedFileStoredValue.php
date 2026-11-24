<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Entry;

/**
 * Reads File Upload values stored on an entry field: a URL string, a JSON list, or,
 * for a File Upload inside a repeater, a list of groups whose items are URLs, lists
 * or lists stored as JSON strings.
 */
final class UploadedFileStoredValue
{
    /** The field type whose values hold uploaded files. */
    public const FIELD_TYPE = 'file-upload';

    /**
     * Every file in a stored value, in order. Repeater groups are flattened; a file's
     * index here is the index the download route uses.
     *
     * @param mixed $storedValue
     * @return list<array{name: string, url: string}>
     */
    public static function extract($storedValue): array
    {
        $files = [];
        self::walk(self::decode($storedValue), static function (array $file) use (&$files): array {
            $files[] = $file;

            return $file;
        });

        return $files;
    }

    /**
     * The stored value as JSON with every file replaced by $present(file, index), keeping
     * the list and repeater group nesting. A single stored URL becomes a one-item list.
     * Null when the value holds no file.
     *
     * @param mixed $storedValue
     * @param callable(array{name: string, url: string}, int): array<string, string> $present
     */
    public static function present($storedValue, callable $present): ?string
    {
        $index = 0;
        $found = false;
        $presented = self::walk(
            self::decode($storedValue),
            static function (array $file) use ($present, &$index, &$found): array {
                $found = true;

                return $present($file, $index++);
            }
        );

        if (!$found) {
            return null;
        }

        $encoded = wp_json_encode(is_array($presented) && !self::isFileRecord($presented) ? $presented : [$presented]);

        return is_string($encoded) ? $encoded : null;
    }

    /**
     * @param mixed $storedValue
     */
    public static function plainValue($storedValue): string
    {
        return is_string($storedValue) ? $storedValue : '';
    }

    public static function fileName(string $name): string
    {
        $name = sanitize_file_name($name);

        return $name !== '' ? $name : 'file';
    }

    /**
     * @param mixed $storedValue
     * @return mixed A URL string, a file record or a (nested) list of them; null when empty.
     */
    private static function decode($storedValue)
    {
        if (is_array($storedValue)) {
            return $storedValue;
        }

        if (!is_string($storedValue) || trim($storedValue) === '') {
            return null;
        }

        return self::decodeJsonList(trim($storedValue)) ?? trim($storedValue);
    }

    /**
     * @return array<mixed>|null
     */
    private static function decodeJsonList(string $value): ?array
    {
        if ($value === '' || $value[0] !== '[') {
            return null;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Calls $onFile for every file in $node and rebuilds $node with what it returns.
     * Lists stay lists, JSON-encoded lists stay JSON strings, and anything that is not
     * a file is kept as it was.
     *
     * @param mixed $node
     * @param callable(array{name: string, url: string}): array<string, string> $onFile
     * @return mixed
     */
    private static function walk($node, callable $onFile)
    {
        if (is_string($node)) {
            $nested = self::decodeJsonList(trim($node));
            if ($nested !== null) {
                $encoded = wp_json_encode(self::walk($nested, $onFile));

                return is_string($encoded) ? $encoded : $node;
            }

            $file = self::fromUrl($node);

            return $file !== null ? $onFile($file) : $node;
        }

        if (!is_array($node)) {
            return $node;
        }

        if (self::isFileRecord($node)) {
            $file = self::fromRecord($node);

            return $file !== null ? $onFile($file) : $node;
        }

        foreach ($node as $key => $child) {
            $node[$key] = self::walk($child, $onFile);
        }

        return $node;
    }

    /**
     * @param array<mixed> $node
     */
    private static function isFileRecord(array $node): bool
    {
        return array_key_exists('url', $node) || array_key_exists('name', $node);
    }

    /**
     * @param mixed[] $item
     * @return array{name: string, url: string}|null
     */
    private static function fromRecord(array $item): ?array
    {
        $url = isset($item['url']) && is_string($item['url']) ? trim($item['url']) : '';
        if ($url !== '') {
            return self::fromUrlWithName($url, $item['name'] ?? '');
        }

        $name = isset($item['name']) && is_string($item['name']) ? trim($item['name']) : '';
        if ($name === '') {
            return null;
        }

        return [
            'name' => self::fileName($name),
            'url'  => '',
        ];
    }

    /**
     * @param mixed $name
     * @return array{name: string, url: string}|null
     */
    private static function fromUrlWithName(string $url, $name): ?array
    {
        $file = self::fromUrl($url);
        if ($file === null) {
            return null;
        }

        if (is_string($name) && trim($name) !== '') {
            $file['name'] = self::fileName(trim($name));
        }

        return $file;
    }

    /**
     * @return array{name: string, url: string}|null
     */
    private static function fromUrl(string $url): ?array
    {
        $url = trim($url);
        if (!self::isHttpUrl($url)) {
            return null;
        }

        $path = (string) wp_parse_url($url, PHP_URL_PATH);
        $base = $path !== '' ? basename($path) : '';

        return [
            'name' => self::fileName(rawurldecode($base)),
            'url'  => $url,
        ];
    }

    private static function isHttpUrl(string $url): bool
    {
        return (bool) preg_match('#^https?://#i', $url);
    }
}

<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Settings;

/**
 * Compare-and-swap writes of the `ivyforms_settings` option, for updates that must be decided
 * on the setting as it is stored now rather than as the current request read it.
 *
 * @package IvyForms\Services\Settings
 */
class SettingsCompareAndSwap
{
    private const OPTION = 'ivyforms_settings';

    private const ATTEMPTS = 3;

    /**
     * Merge the fields that $fieldsFor() derives from the stored setting. When another
     * request writes in between, the stored value is read again and $fieldsFor() decides
     * again, up to {@see self::ATTEMPTS} times.
     *
     * @param callable(array<string, mixed>): (array<string, mixed>|null) $fieldsFor Returns the
     *        fields to merge, or null to leave the setting alone.
     *
     * @return array<string, mixed>|null All settings as written, or null when nothing was.
     */
    public static function mergeFields(string $settingCategoryKey, string $settingKey, callable $fieldsFor): ?array
    {
        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            $storedOption = self::readOption();
            $settings     = is_string($storedOption) ? json_decode($storedOption, true) : null;
            $current      = is_array($settings) ? ($settings[$settingCategoryKey][$settingKey] ?? null) : null;
            $fields       = is_array($current) ? $fieldsFor($current) : null;
            if ($fields === null) {
                return null;
            }

            $settings[$settingCategoryKey][$settingKey] = array_merge($current, $fields);
            $updatedOption = wp_json_encode($settings);
            if (!is_string($updatedOption)) {
                return null;
            }

            if (self::replaceOption((string) $storedOption, $updatedOption)) {
                wp_cache_delete(self::OPTION, 'options');
                wp_cache_delete('alloptions', 'options');

                return $settings;
            }
        }

        return null;
    }

    /**
     * The stored option, read past every cache.
     *
     * @return mixed
     */
    private static function readOption()
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        return $wpdb->get_var(
            $wpdb->prepare(
                "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1",
                self::OPTION
            )
        );
    }

    /**
     * Write the new value only while the stored one is still the value that was read.
     */
    private static function replaceOption(string $storedOption, string $updatedOption): bool
    {
        global $wpdb;

        // Compare-and-swap prevents concurrent disconnects or revocations from being overwritten.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
        $updated = $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$wpdb->options}
                 SET option_value = %s
                 WHERE option_name = %s AND option_value = %s",
                $updatedOption,
                self::OPTION,
                $storedOption
            )
        );

        return $updated === 1;
    }
}

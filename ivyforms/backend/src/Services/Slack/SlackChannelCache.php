<?php

namespace IvyForms\Services\Slack;

/**
 * Channel picker lists cached per WP user, so one user's private channels
 * never show to another. Kept as a user option, which is per site on multisite.
 */
class SlackChannelCache
{
    private const USER_OPTION = 'ivyforms_slack_channels';
    private const TTL_IN_SECONDS = 3600;

    /** The list shared by all users before private channels were per user; it held every private channel. */
    private const LEGACY_TRANSIENT = 'ivyforms_slack_channels';

    /**
     * @return array<string, mixed>|null
     */
    public static function get(int $userId): ?array
    {
        $cached = self::read($userId);
        if ($cached === null || (int) $cached['expiresAt'] < time()) {
            return null;
        }

        return $cached['directory'];
    }

    /**
     * The last list stored for the user, even after it expired.
     *
     * @return array<string, mixed>|null
     */
    public static function getIncludingExpired(int $userId): ?array
    {
        $cached = self::read($userId);

        return $cached !== null ? $cached['directory'] : null;
    }

    /**
     * @param array<string, mixed> $directory
     */
    public static function set(int $userId, array $directory): void
    {
        update_user_option($userId, self::USER_OPTION, [
            'expiresAt' => time() + self::TTL_IN_SECONDS,
            'directory' => $directory,
        ]);
    }

    public static function clearAll(): void
    {
        global $wpdb;

        delete_metadata('user', 0, $wpdb->get_blog_prefix() . self::USER_OPTION, '', true);
        delete_transient(self::LEGACY_TRANSIENT);
    }

    /**
     * @return array{expiresAt: int, directory: array<string, mixed>}|null
     */
    private static function read(int $userId): ?array
    {
        $cached = get_user_option(self::USER_OPTION, $userId);
        if (!is_array($cached) || !is_array($cached['directory'] ?? null)) {
            return null;
        }

        return [
            'expiresAt' => (int) ($cached['expiresAt'] ?? 0),
            'directory' => $cached['directory'],
        ];
    }
}

<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Confirmation;

use IvyForms\Services\Placeholder\PlaceholderService;

/**
 * Tags in the redirect URL of a confirmation. A submitted value can never choose where the
 * visitor is sent: tags are only read in the query string and the fragment, where every
 * value is percent-encoded, and the scheme, host and path stay as the admin wrote them.
 * The one exception is a URL that is a single tag an add-on has vouched for (its value is
 * made by the server, like a PDF link), and that value must still point at this site.
 */
final class ConfirmationRedirectUrl
{
    private const TAG = '/{{\s*([A-Za-z0-9_.:\-]+)\s*}}/';

    private const WHOLE_URL_TAG = '/^{{\s*([A-Za-z0-9_.:\-]+)\s*}}$/';

    private const PROTOCOLS = ['http', 'https'];

    /**
     * The URL as it is stored: sanitized like any URL, with its tags kept where they may be.
     */
    public static function sanitizeForStorage(string $url): string
    {
        $url = trim($url);
        if (strpos($url, '{{') === false) {
            return sanitize_url($url);
        }

        $wholeUrlTag = self::wholeUrlTag($url);
        if ($wholeUrlTag !== null) {
            return '{{' . $wholeUrlTag . '}}';
        }

        [$address, $parameters] = self::split($url);

        // The sanitizer removes braces, so each tag sits out the sanitizing as a plain token.
        $tags       = [];
        $parameters = (string) preg_replace_callback(
            self::TAG,
            static function (array $match) use (&$tags): string {
                $token        = 'ivyformstag' . count($tags) . 'x';
                $tags[$token] = '{{' . $match[1] . '}}';

                return $token;
            },
            $parameters
        );

        return strtr(sanitize_url(self::withoutTags($address) . $parameters), $tags);
    }

    /**
     * The URL the visitor is sent to; an empty string when it has no safe value.
     *
     * @param array<string, string|array<string, string>> $fieldData
     * @param array<string, mixed> $generalData
     * @param array<string, string> $fieldLabels
     */
    public static function resolve(
        string $storedUrl,
        array $fieldData,
        array $generalData,
        array $fieldLabels = []
    ): string {
        if (strpos($storedUrl, '{{') === false) {
            return $storedUrl;
        }

        $wholeUrlTag = self::wholeUrlTag($storedUrl);
        if ($wholeUrlTag !== null) {
            return self::serverMadeUrl($wholeUrlTag, $generalData);
        }

        [$address, $parameters] = self::split($storedUrl);
        $address = self::withoutTags($address);
        if ($address === '') {
            return '';
        }

        /** @var array<string, string|int> $generalData */
        $parameters = PlaceholderService::replacePlaceholdersForUrl(
            $parameters,
            $fieldData,
            $generalData,
            $fieldLabels
        );

        return esc_url_raw($address . $parameters, self::PROTOCOLS);
    }

    /**
     * When the tags left no safe URL to go to, the visitor gets the default success message
     * instead of a redirect.
     */
    public static function typeAfterResolving(string $type, string $storedUrl, string $resolvedUrl): string
    {
        $lostItsUrl = $type === 'redirectToCustomUrl' && $resolvedUrl === '' && strpos($storedUrl, '{{') !== false;

        return $lostItsUrl ? 'successMessage' : $type;
    }

    /**
     * @param array<string, mixed> $generalData
     */
    private static function serverMadeUrl(string $tag, array $generalData): string
    {
        /**
         * Filters the tags that may be the whole redirect URL of a confirmation, such as
         * 'pdf.url'. List only tags whose value the server builds itself: a value a visitor
         * can influence would let them choose the destination. The value must also be an
         * http(s) URL on this site, or the redirect is dropped.
         *
         * Arguments:
         * - string[] $tags Tag names without the braces
         */
        $allowedTags = apply_filters('ivyforms/confirmation/redirect_url_tags', []);
        if (!is_array($allowedTags) || !in_array($tag, $allowedTags, true)) {
            return '';
        }

        $key   = strncmp($tag, 'wp.', 3) === 0 ? substr($tag, 3) : $tag;
        $value = $generalData[$key] ?? '';
        $url   = is_string($value) ? esc_url_raw($value, self::PROTOCOLS) : '';

        return $url !== '' && self::isOnThisSite($url) ? wp_validate_redirect($url, '') : '';
    }

    /**
     * wp_validate_redirect() also lets through the hosts other plugins add to
     * allowed_redirect_hosts; a server-made URL has to be on this site itself.
     */
    private static function isOnThisSite(string $url): bool
    {
        $host      = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
        $siteHosts = [
            strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST)),
            strtolower((string) wp_parse_url(site_url(), PHP_URL_HOST)),
        ];

        return $host !== '' && in_array($host, $siteHosts, true);
    }

    private static function wholeUrlTag(string $url): ?string
    {
        return preg_match(self::WHOLE_URL_TAG, trim($url), $match) === 1 ? $match[1] : null;
    }

    /**
     * @return array{0: string, 1: string} Scheme, host and path; then the query string and fragment
     */
    private static function split(string $url): array
    {
        $position = strcspn($url, '?#');

        return [substr($url, 0, $position), (string) substr($url, $position)];
    }

    private static function withoutTags(string $text): string
    {
        // Braces left over from a malformed tag go too, as the URL sanitizer would remove them.
        return str_replace(['{', '}'], '', (string) preg_replace(self::TAG, '', $text));
    }
}

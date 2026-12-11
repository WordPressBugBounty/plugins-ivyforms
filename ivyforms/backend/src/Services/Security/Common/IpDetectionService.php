<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Security\Common;

use IvyForms\Common\Features\Features;

/**
 * Enhanced IP Detection Service
 *
 * Provides comprehensive IP address detection with support for various proxy
 * configurations, CDN services (Cloudflare), and security filtering options.
 *
 * With the trusted-proxy-ip release flag on (IVY-1679), the visitor IP is REMOTE_ADDR, like in
 * WordPress core. Forwarding headers are client-controlled, so they are read only when REMOTE_ADDR
 * is a proxy that sets them: Cloudflare (CF-Connecting-IP, detected from Cloudflare's ranges) or a
 * proxy listed in the `ivyforms/security/trusted_proxies` filter.
 *
 * @package IvyForms\Services\Security
 * @SuppressWarnings(PHPMD)
 */
class IpDetectionService
{
    /**
     * IP source priority order for detection
     */
    private const IP_SOURCES = [
        'HTTP_CF_CONNECTING_IP',    // Cloudflare connecting IP (highest priority if valid)
        'HTTP_CLIENT_IP',           // Shared internet IP
        'HTTP_X_REAL_IP',           // Real IP header (Nginx proxy)
        'HTTP_X_FORWARDED_FOR',     // Proxy forwarded IP
        'HTTP_X_FORWARDED',         // Alternative proxy header
        'HTTP_X_CLUSTER_CLIENT_IP', // Cluster client IP
        'HTTP_FORWARDED_FOR',       // Another proxy variant
        'HTTP_FORWARDED',           // Standard forwarded header
        'REMOTE_ADDR'               // Direct connection IP (fallback)
    ];

    /**
     * Cloudflare IP ranges for validation, as published at https://www.cloudflare.com/ips-v4
     * and https://www.cloudflare.com/ips-v6.
     */
    private const CLOUDFLARE_IP_RANGES = [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ];

    /**
     * Required Cloudflare headers for validation
     */
    private const CLOUDFLARE_HEADERS = [
        'HTTP_CF_CONNECTING_IP',
        'HTTP_CF_IPCOUNTRY',
        'HTTP_CF_RAY',
        'HTTP_CF_VISITOR'
    ];

    /**
     * Get user IP address with enhanced detection
     *
     * @param bool $allowPrivate Whether to allow private IP addresses (default: false)
     * @param bool $validateCloudflare Whether to validate Cloudflare IPs (default: true)
     * @return string The detected IP address or empty string if none found
     */
    public static function getUserIpAddress(bool $allowPrivate = false, bool $validateCloudflare = true): string
    {
        // REMOTE_ADDR-based detection (IVY-1679) ships behind the trusted-proxy-ip release flag.
        if (Features::enabled('trusted-proxy-ip')) {
            return self::getConnectionIpAddress($allowPrivate, $validateCloudflare);
        }

        // Try Cloudflare IP first if detected and validation is enabled
        if ($validateCloudflare) {
            $cloudflareIp = self::getCloudflareIp();
            if ($cloudflareIp !== null) {
                return $cloudflareIp;
            }
        }

        // Check all IP sources in priority order
        foreach (self::IP_SOURCES as $source) {
            $ip = self::getServerVariable($source);

            if (empty($ip)) {
                continue;
            }

            // Handle comma-separated IPs (common in X-Forwarded-For)
            if (strpos($ip, ',') !== false) {
                $ips = array_map('trim', explode(',', $ip));
                foreach ($ips as $candidateIp) {
                    $validIp = self::validateAndCleanIp($candidateIp, $allowPrivate);
                    if ($validIp !== '') {
                        return $validIp;
                    }
                }
            } else {
                $validIp = self::validateAndCleanIp($ip, $allowPrivate);
                if ($validIp !== '') {
                    return $validIp;
                }
            }
        }

        return '';
    }

    /**
     * The visitor IP behind the trusted-proxy-ip flag: REMOTE_ADDR, or the client IP that a
     * trusted proxy at REMOTE_ADDR reports.
     *
     * A private visitor IP is left out (empty) unless $allowPrivate, also when a trusted proxy
     * reports it: falling back to the proxy's own address would give every visitor behind that
     * proxy the same IP, and CAPTCHA providers would receive the proxy's address.
     */
    private static function getConnectionIpAddress(bool $allowPrivate, bool $validateCloudflare): string
    {
        $remoteAddr = self::validateAndCleanIp(self::getServerVariable('REMOTE_ADDR'), true);
        if ($remoteAddr === '') {
            return '';
        }

        $forwardedIp = self::getForwardedClientIp($remoteAddr, $validateCloudflare);
        if ($forwardedIp !== null) {
            return self::validateVisitorIp($forwardedIp, $allowPrivate);
        }

        return self::validateVisitorIp($remoteAddr, $allowPrivate);
    }

    /**
     * Like validateAndCleanIp(), but an IPv4-mapped address (`::ffff:a.b.c.d`) is private only when
     * its IPv4 address is: PHP 7.4 lets a mapped private address through, PHP 8.2+ rejects every one.
     */
    private static function validateVisitorIp(string $ip, bool $allowPrivate): string
    {
        $ip = self::validateAndCleanIp($ip, true);
        if ($ip === '' || (!$allowPrivate && self::isPrivateIp(self::unmapIpv4($ip)))) {
            return '';
        }

        return $ip;
    }

    /**
     * Client IP reported by the proxy at REMOTE_ADDR, or null when REMOTE_ADDR is not a trusted proxy.
     */
    private static function getForwardedClientIp(string $remoteAddr, bool $validateCloudflare): ?string
    {
        $cloudflareIp = $validateCloudflare ? self::cloudflareVisitorIp() : null;
        if ($cloudflareIp !== null) {
            return $cloudflareIp;
        }

        /**
         * Reverse proxies (IPs or CIDR ranges) whose forwarding header holds the visitor IP.
         *
         * @param string[] $trustedProxies
         */
        $trustedProxies = array_filter((array) apply_filters('ivyforms/security/trusted_proxies', []), 'is_string');
        if (!self::ipMatchesAny($remoteAddr, $trustedProxies)) {
            return null;
        }

        /**
         * $_SERVER key of the header the trusted proxies set (e.g. HTTP_X_REAL_IP).
         *
         * @param string $header
         */
        $header = (string) apply_filters('ivyforms/security/trusted_proxy_header', 'HTTP_X_FORWARDED_FOR');

        // Each proxy appends the address it received the request from, so read the chain from the right:
        // the first hop that is not a trusted proxy is the visitor; anything left of it is client-supplied.
        $hops = array_reverse(array_map('trim', explode(',', self::getServerVariable($header))));
        foreach ($hops as $hop) {
            $hopIp = self::validateAndCleanIp($hop, true);
            if ($hopIp === '') {
                return null;
            }
            if (!self::ipMatchesAny($hopIp, $trustedProxies)) {
                return $hopIp;
            }
        }

        return null;
    }

    /**
     * An IPv4-mapped address (`::ffff:a.b.c.d`) matches IPv4 entries, as in isCloudflareIp(), and
     * still matches entries written in the mapped IPv6 form.
     *
     * @param string[] $ranges IPs or CIDR ranges
     */
    private static function ipMatchesAny(string $ip, array $ranges): bool
    {
        $unmappedIp = self::unmapIpv4($ip);

        foreach ($ranges as $range) {
            $range = trim($range);
            if (self::ipInRange($ip, $range) || ($unmappedIp !== $ip && self::ipInRange($unmappedIp, $range))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the most reliable IP address (prefers direct connection)
     *
     * @param bool $allowPrivate Whether to allow private IP addresses
     * @return string The most reliable IP address
     */
    public static function getReliableIpAddress(bool $allowPrivate = false): string
    {
        // First try direct connection (most reliable)
        $directIp = self::getServerVariable('REMOTE_ADDR');
        if (!empty($directIp)) {
            $validIp = self::validateAndCleanIp($directIp, $allowPrivate);
            if ($validIp !== '') {
                return $validIp;
            }
        }

        // Fallback to full detection
        return self::getUserIpAddress($allowPrivate, true);
    }

    /**
     * Check if the current request is from Cloudflare
     *
     * @return bool True if request appears to be from Cloudflare
     */
    public static function isCloudflareRequest(): bool
    {
        if (Features::enabled('trusted-proxy-ip')) {
            return self::isCloudflareIp(self::validateAndCleanIp(self::getServerVariable('REMOTE_ADDR'), true));
        }

        return self::isCloudflare();
    }

    /**
     * The visitor's address from CF-Connecting-IP, only when the connection itself
     * (REMOTE_ADDR, IPv4 or IPv6) comes from a Cloudflare range; null otherwise. Unlike
     * isCloudflareRequest(), no header the client sends decides this, so a rate limit can
     * count by it.
     */
    public static function cloudflareVisitorIp(): ?string
    {
        $remoteAddr = self::validateAndCleanIp(self::getServerVariable('REMOTE_ADDR'), true);
        if ($remoteAddr === '' || !self::isCloudflareIp($remoteAddr)) {
            return null;
        }

        $visitorIp = self::validateAndCleanIp(self::getServerVariable('HTTP_CF_CONNECTING_IP'), true);

        return $visitorIp !== '' ? $visitorIp : null;
    }

    /**
     * Get detailed IP information for debugging
     *
     * @return array<string, mixed> Array containing all IP detection details
     */
    public static function getIpDebugInfo(): array
    {
        $debugInfo = [
            'detected_ip' => self::getUserIpAddress(),
            'reliable_ip' => self::getReliableIpAddress(),
            'is_cloudflare' => self::isCloudflareRequest(),
            'cloudflare_ip' => Features::enabled('trusted-proxy-ip')
                ? self::cloudflareVisitorIp()
                : self::getCloudflareIp(),
            'sources' => []
        ];

        foreach (self::IP_SOURCES as $source) {
            $value = self::getServerVariable($source);
            if (!empty($value)) {
                $debugInfo['sources'][$source] = $value;
            }
        }

        return $debugInfo;
    }

    /**
     * Get Cloudflare IP if request is from Cloudflare
     *
     * @return string|null The Cloudflare connecting IP or null if not valid
     */
    private static function getCloudflareIp(): ?string
    {
        if (!self::isCloudflare()) {
            return null;
        }

        $cfIP = self::getServerVariable('HTTP_CF_CONNECTING_IP');
        if (empty($cfIP)) {
            return null;
        }

        // Sanitize and validate the IP
        $sanitizedIp = sanitize_text_field(wp_unslash($cfIP));
        return filter_var($sanitizedIp, FILTER_VALIDATE_IP) ? $sanitizedIp : null;
    }

    /**
     * Check if the request is from Cloudflare
     *
     * @return bool True if request is from Cloudflare
     */
    private static function isCloudflare(): bool
    {
        // Check required Cloudflare headers first
        foreach (self::CLOUDFLARE_HEADERS as $header) {
            if (!isset($_SERVER[$header])) {
                return false;
            }
        }

        // Get the source IP for validation
        $sourceIp = self::getSourceIpForValidation();
        if (empty($sourceIp)) {
            return false;
        }

        // Validate if the source IP is from Cloudflare's ranges
        return self::isCloudflareIp($sourceIp);
    }

    /**
     * Get source IP for Cloudflare validation
     *
     * @return string The source IP address
     */
    private static function getSourceIpForValidation(): string
    {
        $sources = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];

        foreach ($sources as $source) {
            $ip = self::getServerVariable($source);
            if (!empty($ip)) {
                return sanitize_text_field(wp_unslash($ip));
            }
        }

        return '';
    }

    /**
     * Validate if IP is from Cloudflare's IP ranges
     *
     * @param string $ip The IP address to validate
     * @return bool True if IP is from Cloudflare
     */
    private static function isCloudflareIp(string $ip): bool
    {
        $ip = self::unmapIpv4($ip);

        foreach (self::CLOUDFLARE_IP_RANGES as $range) {
            if (self::ipInRange($ip, $range)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Validate and clean an IP address
     *
     * @param string $ip The IP address to validate
     * @param bool $allowPrivate Whether to allow private IP addresses
     * @return string The cleaned IP address or empty string if invalid
     */
    private static function validateAndCleanIp(string $ip, bool $allowPrivate): string
    {
        // Remove any surrounding whitespace
        $ip = trim($ip);

        // Remove port number if present (e.g., "192.168.1.1:8080")
        if (strpos($ip, ':') !== false && !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $ip = explode(':', $ip)[0];
        }

        // Validate IP format
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return '';
        }

        // Check for private IP addresses if not allowed
        if (!$allowPrivate && self::isPrivateIp($ip)) {
            return '';
        }

        return $ip;
    }

    /**
     * Check if an IP address is private/local
     *
     * @param string $ip The IP address to check
     * @return bool True if the IP is private
     */
    private static function isPrivateIp(string $ip): bool
    {
        // Use filter_var for private IP detection
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    /**
     * Check if an IP address is within a given CIDR range, IPv4 or IPv6
     *
     * @param string $ip The IP address to check
     * @param string $range The IP range in CIDR notation
     * @return bool True if the IP is in the range
     */
    private static function ipInRange(string $ip, string $range): bool
    {
        [$subnet, $prefixLength] = array_pad(explode('/', $range, 2), 2, null);
        if (filter_var($ip, FILTER_VALIDATE_IP) === false || filter_var($subnet, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        $ipBytes = (string) inet_pton($ip);
        $subnetBytes = (string) inet_pton((string) $subnet);
        if ($ipBytes === '' || strlen($ipBytes) !== strlen($subnetBytes)) {
            return false;
        }

        $maxBits = strlen($ipBytes) * 8;
        if ($prefixLength !== null && (!ctype_digit($prefixLength) || (int) $prefixLength > $maxBits)) {
            // A malformed prefix matches nothing, instead of everything.
            return false;
        }

        $bits = $prefixLength === null ? $maxBits : (int) $prefixLength;
        $wholeBytes = intdiv($bits, 8);
        if (substr($ipBytes, 0, $wholeBytes) !== substr($subnetBytes, 0, $wholeBytes)) {
            return false;
        }

        $remainingBits = $bits % 8;
        if ($remainingBits === 0) {
            return true;
        }

        $mask = (0xff << (8 - $remainingBits)) & 0xff;

        return (ord($ipBytes[$wholeBytes]) & $mask) === (ord($subnetBytes[$wholeBytes]) & $mask);
    }

    /**
     * `::ffff:a.b.c.d`, how a dual-stack socket reports an IPv4 client, as `a.b.c.d`.
     */
    private static function unmapIpv4(string $ip): string
    {
        $bytes = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false ? inet_pton($ip) : false;
        if (!is_string($bytes) || strncmp($bytes, str_repeat("\0", 10) . "\xff\xff", 12) !== 0) {
            return $ip;
        }

        $ipv4 = inet_ntop(substr($bytes, 12));

        return is_string($ipv4) ? $ipv4 : $ip;
    }

    /**
     * Safely get server variable
     *
     * @param string $key The server variable key
     * @return string The server variable value or empty string
     */
    private static function getServerVariable(string $key): string
    {
        return $_SERVER[$key] ?? '';
    }
}

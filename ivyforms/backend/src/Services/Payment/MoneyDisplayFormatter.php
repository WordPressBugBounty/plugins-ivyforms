<?php

namespace IvyForms\Services\Payment;

/**
 * An amount as people read it: the number, a space and the currency symbol, the way the
 * entry's payment section prints it (keep the symbols in sync with frontend
 * `supportedCurrencies.ts`).
 */
final class MoneyDisplayFormatter
{
    private const SYMBOLS = [
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'CAD' => '$',
        'AUD' => '$',
        'AED' => 'د.إ',
        'JPY' => '¥',
        'CHF' => 'Fr',
        'SEK' => 'kr',
        'NOK' => 'kr',
        'DKK' => 'kr',
        'PLN' => 'zł',
        'CZK' => 'Kč',
        'HUF' => 'Ft',
        'NZD' => '$',
        'SGD' => '$',
        'HKD' => '$',
        'INR' => '₹',
        'BRL' => 'R$',
        'MXN' => '$',
        'ZAR' => 'R',
    ];

    /**
     * @param int $minor Amount in minor units (cents), as payments store it
     */
    public static function format(int $minor, string $currency): string
    {
        $code      = strtoupper(trim($currency));
        $major     = MoneyMinorUnits::fromMinor($minor, $code);
        $decimals  = MoneyMinorUnits::fromMinor(100, $code) === 100.0 ? 0 : 2;

        return trim(number_format($major, $decimals, '.', '') . ' ' . self::symbol($code));
    }

    /**
     * The symbol of a supported currency; any other code is printed as it is.
     */
    public static function symbol(string $currency): string
    {
        $code = strtoupper(trim($currency));

        return self::SYMBOLS[$code] ?? $code;
    }
}

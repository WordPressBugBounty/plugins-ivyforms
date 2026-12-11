<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\ValueObjects\Form;

/**
 * Form-level privacy settings: automatic deletion of old entries (IVY-1778), the WordPress
 * personal data export and erase tools (IVY-1777) and whether the visitor's IP address is stored.
 *
 * Deletion is permanent, so a stored value this class cannot read as a whole number of days
 * inside the allowed range turns automatic deletion off instead of guessing a period.
 */
final class PrivacySettings
{
    /** Release flag of the automatic deletion of old entries (IVY-1778). */
    public const FEATURE_FLAG = 'auto-delete-entries';

    /** Release flag of the personal data requests and the IP address setting (IVY-1777). */
    public const PERSONAL_DATA_FEATURE_FLAG = 'personal-data-requests';

    public const KEY_DELETE_OLD_ENTRIES = 'deleteOldEntries';

    public const KEY_DELETE_AFTER_DAYS = 'deleteOldEntriesAfterDays';

    public const KEY_PERSONAL_DATA_REQUESTS = 'personalDataRequests';

    /** The index of the Email field that identifies the person; 0 while none is chosen. */
    public const KEY_PERSONAL_DATA_EMAIL_FIELD = 'personalDataEmailField';

    public const KEY_PERSONAL_DATA_EXPORT = 'personalDataExport';

    public const KEY_DO_NOT_STORE_IP = 'doNotStoreIp';

    /** The settings of IVY-1777, which a save changes apart from the automatic deletion. */
    public const PERSONAL_DATA_KEYS = [
        self::KEY_PERSONAL_DATA_REQUESTS,
        self::KEY_PERSONAL_DATA_EMAIL_FIELD,
        self::KEY_PERSONAL_DATA_EXPORT,
        self::KEY_DO_NOT_STORE_IP,
    ];

    public const EXPORT_FIELD_VALUES = 'fieldValues';

    public const EXPORT_DATE_CREATED = 'dateCreated';

    public const EXPORT_IP_ADDRESS = 'ipAddress';

    public const EXPORT_SOURCE_URL = 'sourceURL';

    public const EXPORT_USER_AGENT = 'userAgent';

    /** What a personal data export of an entry can include, in the order it is listed. */
    public const EXPORT_DATA = [
        self::EXPORT_FIELD_VALUES,
        self::EXPORT_DATE_CREATED,
        self::EXPORT_IP_ADDRESS,
        self::EXPORT_SOURCE_URL,
        self::EXPORT_USER_AGENT,
    ];

    public const DEFAULT_DELETE_AFTER_DAYS = 90;

    public const MIN_DELETE_AFTER_DAYS = 1;

    public const MAX_DELETE_AFTER_DAYS = 36500;

    private bool $deleteOldEntries = false;

    private int $deleteOldEntriesAfterDays = self::DEFAULT_DELETE_AFTER_DAYS;

    private bool $personalDataRequests = false;

    private int $personalDataEmailField = 0;

    /** @var list<string> */
    private array $personalDataExport = self::EXPORT_DATA;

    private bool $doNotStoreIp = false;

    /**
     * @param mixed $settings Raw settings (typically already sanitized); anything but an array is ignored.
     */
    public function __construct($settings = null)
    {
        if (!is_array($settings)) {
            return;
        }

        // Read first: an unreadable deletion period below must not reset these.
        $this->personalDataRequests = filter_var(
            $settings[self::KEY_PERSONAL_DATA_REQUESTS] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );
        $this->personalDataEmailField = self::parseFieldIndex($settings[self::KEY_PERSONAL_DATA_EMAIL_FIELD] ?? 0);
        $this->personalDataExport = self::parseExportData(
            $settings[self::KEY_PERSONAL_DATA_EXPORT] ?? self::EXPORT_DATA
        );
        $this->doNotStoreIp = filter_var($settings[self::KEY_DO_NOT_STORE_IP] ?? false, FILTER_VALIDATE_BOOLEAN);

        $days = self::parseDays($settings[self::KEY_DELETE_AFTER_DAYS] ?? null);
        if ($days === null) {
            return;
        }

        $this->deleteOldEntriesAfterDays = $days;
        $this->deleteOldEntries = filter_var(
            $settings[self::KEY_DELETE_OLD_ENTRIES] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );
    }

    /**
     * The value as a whole number of days inside the allowed range, or null when it is not one.
     *
     * @param mixed $value
     */
    public static function parseDays($value): ?int
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        $days = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => self::MIN_DELETE_AFTER_DAYS,
                'max_range' => self::MAX_DELETE_AFTER_DAYS,
            ],
        ]);

        return is_int($days) && !is_bool($value) ? $days : null;
    }

    /**
     * A field index (a positive whole number), or 0 when the value is not one.
     *
     * @param mixed $value
     */
    public static function parseFieldIndex($value): int
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        $index = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return is_int($index) && !is_bool($value) ? $index : 0;
    }

    /**
     * The known export data the value names, in {@see self::EXPORT_DATA} order. Anything but a
     * list reads as everything, so a missing setting exports all the data.
     *
     * @param mixed $value
     * @return list<string>
     */
    public static function parseExportData($value): array
    {
        if (!is_array($value)) {
            return self::EXPORT_DATA;
        }

        $names = array_filter($value, 'is_string');

        return array_values(array_intersect(self::EXPORT_DATA, $names));
    }

    /**
     * The given settings with automatic deletion turned off and the period kept.
     *
     * @param mixed $settings
     * @return array<string, bool|int|list<string>>
     */
    public static function withDeletionOff($settings): array
    {
        $privacySettings = (new self($settings))->toArray()['privacySettings'];
        $privacySettings[self::KEY_DELETE_OLD_ENTRIES] = false;

        return $privacySettings;
    }

    public function isDeleteOldEntries(): bool
    {
        return $this->deleteOldEntries;
    }

    public function getDeleteOldEntriesAfterDays(): int
    {
        return $this->deleteOldEntriesAfterDays;
    }

    public function isPersonalDataRequests(): bool
    {
        return $this->personalDataRequests;
    }

    public function getPersonalDataEmailField(): int
    {
        return $this->personalDataEmailField;
    }

    /**
     * @return list<string> {@see self::EXPORT_DATA} names
     */
    public function getPersonalDataExport(): array
    {
        return $this->personalDataExport;
    }

    public function exports(string $data): bool
    {
        return in_array($data, $this->personalDataExport, true);
    }

    public function isDoNotStoreIp(): bool
    {
        return $this->doNotStoreIp;
    }

    /**
     * Whether the automatic deletion of old entries is set the same; the other settings are not compared.
     */
    public function hasSameDeletion(PrivacySettings $other): bool
    {
        return $this->deleteOldEntries === $other->deleteOldEntries
            && $this->deleteOldEntriesAfterDays === $other->deleteOldEntriesAfterDays;
    }

    /**
     * The `privacySettings` key of a form array shown outside (REST responses, export).
     *
     * While both features are off the key is left out, so the unreleased features show nowhere,
     * unless the form was saved with a setting on while its flag was on. Saving always stores the
     * whole settings ({@see \IvyForms\Repository\Form\FormRepository}).
     *
     * @param bool $anyFeatureEnabled Whether the {@see self::FEATURE_FLAG} or the
     *        {@see self::PERSONAL_DATA_FEATURE_FLAG} flag is on
     * @return array<string, array<string, bool|int|list<string>>>
     */
    public function toFormArray(bool $anyFeatureEnabled): array
    {
        $anySettingOn = $this->deleteOldEntries || $this->personalDataRequests || $this->doNotStoreIp;
        if (!$anySettingOn && !$anyFeatureEnabled) {
            return [];
        }

        return $this->toArray();
    }

    /**
     * @return array<string, array<string, bool|int|list<string>>>
     */
    public function toArray(): array
    {
        return [
            'privacySettings' => [
                self::KEY_DELETE_OLD_ENTRIES        => $this->deleteOldEntries,
                self::KEY_DELETE_AFTER_DAYS         => $this->deleteOldEntriesAfterDays,
                self::KEY_PERSONAL_DATA_REQUESTS    => $this->personalDataRequests,
                self::KEY_PERSONAL_DATA_EMAIL_FIELD => $this->personalDataEmailField,
                self::KEY_PERSONAL_DATA_EXPORT      => $this->personalDataExport,
                self::KEY_DO_NOT_STORE_IP           => $this->doNotStoreIp,
            ],
        ];
    }
}

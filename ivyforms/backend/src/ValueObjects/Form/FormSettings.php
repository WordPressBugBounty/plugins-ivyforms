<?php

namespace IvyForms\ValueObjects\Form;

/**
 * Class FormSettings
 * Groups display and behavior settings for a form
 *
 * @package IvyForms\ValueObjects\Form
 */
final class FormSettings
{
    public const AKISMET_ACTION_SPAM = 'spam';
    public const AKISMET_ACTION_REJECT = 'reject';

    /**
     * @var bool
     */
    public bool $showTitle;

    /**
     * @var bool
     */
    public bool $showDescription;

    /**
     * @var bool
     */
    public bool $storeEntries;

    /**
     * @var bool Check submissions with Akismet.
     */
    public bool $akismetEnabled;

    /**
     * @var string What happens to a submission Akismet marks as spam: `spam` (save it) or `reject`.
     */
    public string $akismetAction;

    /**
     * FormSettings constructor.
     *
     * @param bool $showTitle
     * @param bool $showDescription
     * @param bool $storeEntries
     * @param bool $akismetEnabled
     * @param string $akismetAction
     */
    public function __construct(
        bool $showTitle,
        bool $showDescription,
        bool $storeEntries,
        bool $akismetEnabled,
        string $akismetAction
    ) {
        $this->showTitle       = $showTitle;
        $this->showDescription = $showDescription;
        $this->storeEntries    = $storeEntries;
        $this->akismetEnabled  = $akismetEnabled;
        $this->akismetAction   = self::normalizeAkismetAction($akismetAction);
    }

    /**
     * @param mixed $akismetAction
     */
    public static function normalizeAkismetAction($akismetAction): string
    {
        return $akismetAction === self::AKISMET_ACTION_REJECT
            ? self::AKISMET_ACTION_REJECT
            : self::AKISMET_ACTION_SPAM;
    }

    /**
     * @return bool
     */
    public function isShowTitle(): bool
    {
        return $this->showTitle;
    }

    /**
     * @return bool
     */
    public function isShowDescription(): bool
    {
        return $this->showDescription;
    }

    /**
     * @return bool
     */
    public function isStoreEntries(): bool
    {
        return $this->storeEntries;
    }

    /**
     * @return bool
     */
    public function isAkismetEnabled(): bool
    {
        return $this->akismetEnabled;
    }

    /**
     * @return string
     */
    public function getAkismetAction(): string
    {
        return $this->akismetAction;
    }

    /**
     * Convert to array
     *
     * @return array<string, bool|string>
     */
    public function toArray(): array
    {
        return [
            'showTitle'       => $this->showTitle,
            'showDescription' => $this->showDescription,
            'storeEntries'    => $this->storeEntries,
            'akismetEnabled'  => $this->akismetEnabled,
            'akismetAction'   => $this->akismetAction,
        ];
    }
}

<?php

namespace IvyForms\ValueObjects\Entry;

use IvyForms\Common\Exceptions\ValidationException;
use IvyForms\Common\Helpers\EntryHelper;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Class Entry
 *
 * @package IvyForms\ValueObjects\Entry
 * @SuppressWarnings(PHPMD.TooManyFields)
 */
final class Entry
{
    /**
     * @var int
     */
    public int $id;
    /**
     * @var int
     */
    public int $formId;
    /**
     * @var int|null
     */
    public ?int $userId = null;
    /**
     * @var string
     */
    public string $dateCreated;
    /**
     * @var string|null
     */
    public ?string $dateEdited = null;
    /**
     * Set while the entry sits in Trash; `null` means active.
     *
     * @var string|null
     */
    public ?string $dateTrashed = null;
    /**
     * @var string
     */
    public string $status;
    /**
     * @var string|null
     */
    public ?string $ipAddress = null;
    /**
     * @var string|null
     */
    public ?string $userAgent = null;
    /**
     * @var string|null
     */
    public ?string $sourceURL = null;
    /**
     * @var bool
     */
    public bool $starred = false;
    /**
     * @var string
     */
    public string $lifecycleStatus = 'submitted';
    /**
     * @var string|null
     */
    public ?string $expiresAt = null;
    /**
     * @var string|null
     */
    public ?string $expiryWarningAt = null;
    /**
     * @var string|null
     */
    public ?string $resumeTokenHash = null;
    /**
     * @var array<string, mixed>
     */
    public array $draftMeta = [];

    /**
     * Entry constructor.
     *
     * Lifecycle / draft fields (`lifecycleStatus`, `expiresAt`, `expiryWarningAt`, `resumeTokenHash`,
     * `draftMeta`) default to a submitted entry. `EntryFactory` hydrates them from stored rows, and
     * the entity changes them only through its draft lifecycle methods.
     *
     * @param int $id
     * @param int $formId
     * @param int|null $userId
     * @param string $status
     * @param string|null $ipAddress
     * @param string|null $userAgent
     * @param string|null $sourceURL
     * @throws ValidationException
     */
    public function __construct(
        int $id,
        int $formId,
        ?int $userId,
        string $status,
        ?string $ipAddress,
        ?string $userAgent,
        ?string $sourceURL
    ) {
        $this->id              = $this->validateId($id);
        $this->formId          = $this->validateId($formId);
        $this->userId          = $this->validateUserId($userId);
        $this->dateCreated     = gmdate('Y-m-d H:i:s');
        $this->dateEdited      = gmdate('Y-m-d H:i:s');
        $this->status          = $this->validateString($status, 45, 'status');
        $this->ipAddress       = $this->validateString($ipAddress, 45, 'ipAddress');
        $this->userAgent       = $this->validateString($userAgent, 255, 'userAgent');
        $this->sourceURL       = $this->validateString($sourceURL, 255, 'sourceURL');
        $this->starred         = false;
        $this->lifecycleStatus = 'submitted';
        $this->expiresAt       = null;
        $this->expiryWarningAt = null;
        $this->resumeTokenHash = null;
        $this->draftMeta       = [];
    }

    /**
     * Get the ID of the entry.
     *
     * @return int The entry ID.
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * Get the form ID associated with the entry.
     *
     * @return int The form ID.
     */
    public function getFormId(): int
    {
        return $this->formId;
    }

    /**
     * Get the user ID associated with the entry.
     *
     * @return int|null The user ID or null if not set.
     */
    public function getUserId(): ?int
    {
        return $this->userId;
    }
    /**
     * Get the date the entry was created.
     *
     * @return string The creation date in 'Y-m-d H:i:s' format.
     */
    public function getDateCreated(): string
    {
        return $this->dateCreated;
    }

    /**
     * Get the date the entry was last edited.
     *
     * @return string|null The last edited date or null if not set.
     */
    public function getDateEdited(): ?string
    {
        return $this->dateEdited;
    }

    /**
     * @return string|null When the entry was moved to Trash, or null while active.
     */
    public function getDateTrashed(): ?string
    {
        return $this->dateTrashed;
    }

    /**
     * @return bool
     */
    public function isTrashed(): bool
    {
        return $this->dateTrashed !== null && $this->dateTrashed !== '';
    }

    /**
     * Get the status of the entry.
     *
     * @return string The status.
     */
    public function getStatus(): string
    {
        return $this->status;
    }

    /**
     * Get the IP address associated with the entry.
     *
     * @return string|null The IP address or null if not set.
     */
    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    /**
     * Get the user agent string associated with the entry.
     *
     * @return string|null The user agent string or null if not set.
     */
    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }
    /**
     * Get the source URL associated with the entry.
     *
     * @return string|null The source URL or null if not set.
     */
    public function getSourceURL(): ?string
    {
        return $this->sourceURL;
    }
    /**
     * Check if the entry is starred.
     *
     * @return bool True if the entry is starred, false otherwise.
     */
    public function isStarred(): bool
    {
        return $this->starred;
    }

    /**
     * Get the lifecycle status of the entry (e.g. 'draft', 'submitted').
     *
     * @return string The lifecycle status.
     */
    public function getLifecycleStatus(): string
    {
        return $this->lifecycleStatus;
    }

    /**
     * Get the expiry date of a draft entry.
     *
     * @return string|null The expiry date or null if not set.
     */
    public function getExpiresAt(): ?string
    {
        return $this->expiresAt;
    }

    /**
     * Get the time from which a draft counts as expiring soon.
     *
     * @return string|null The warning time or null if not set.
     */
    public function getExpiryWarningAt(): ?string
    {
        return $this->expiryWarningAt;
    }

    /**
     * Get the hashed resume token used to resume a draft entry.
     *
     * The raw resume token is never stored; this is the SHA-256 hex digest
     * (`hash('sha256', $rawToken)`) persisted at rest.
     *
     * @return string|null The resume token hash or null if not set.
     */
    public function getResumeTokenHash(): ?string
    {
        return $this->resumeTokenHash;
    }

    /**
     * Get the draft progress metadata (current page, completed pages, ...).
     *
     * @return array<string, mixed>
     */
    public function getDraftMeta(): array
    {
        return $this->draftMeta;
    }

    /**
     * Get the author name for the entry.
     *
     * @return string The author name or 'Guest' if no user is associated.
     */
    public function getAuthor(): string
    {
        if ($this->getUserId() === null) {
            return esc_html__('Guest', 'ivyforms');
        }

        $userData = get_userdata($this->getUserId());
        return $userData ? $userData->user_nicename : esc_html__('Guest', 'ivyforms');
    }

    /**
     * Validates the ID.
     *
     * @param int $id
     *
     * @return int
     * @throws ValidationException
     */
    private function validateId(int $id): int
    {
        if ($id < 0) {
            throw new ValidationException(BackendStrings::getExceptionStrings()['id_positive_integer']);
        }
        return $id;
    }

    /**
     * Validates the user ID (nullable).
     *
     * @param int|null $userId
     *
     * @return int|null
     * @throws ValidationException
     */
    private function validateUserId(?int $userId): ?int
    {
        if ($userId === null) {
            return null;
        }
        if ($userId < 0) {
            throw new ValidationException(BackendStrings::getExceptionStrings()['id_positive_integer']);
        }
        return $userId;
    }
    /**
     * Validates a string value (nullable).
     *
     * @param string|null $value
     * @param int    $maxLength
     * @param string $fieldName
     *
     * @return string|null
     *
     * @throws ValidationException
     */
    private function validateString(?string $value, int $maxLength, string $fieldName): ?string
    {
        if ($value === null) {
            return null;
        }
        if (strlen($value) > $maxLength) {
            throw new ValidationException(
                sprintf(
                /* translators: 1: String value, 2: String max length. */
                    esc_html__('%1$s must be at most %2$d characters.', 'ivyforms'),
                    esc_html($fieldName),
                    $maxLength
                )
            );
        }
        return $value;
    }

    /**
     * Convert the Entry object to an array.
     *
     * @return array<mixed> The array representation of the Entry.
     */
    public function toArray(): array
    {
        return [
            'id'            => $this->getId(),
            'formId'        => $this->getFormId(),
            'userId'        => $this->getUserId(),
            'author'        => $this->getAuthor(),
            'dateCreated'   => $this->getDateCreated(),
            'dateEdited'    => $this->getDateEdited(),
            'status'        => $this->getStatus(),
            'ipAddress'     => $this->getIpAddress(),
            'userAgent'     => EntryHelper::getBrowserName((string) $this->getUserAgent()),
            'sourceURL'     => $this->getSourceURL(),
            'starred'       => $this->isStarred(),
            'lifecycleStatus' => $this->getLifecycleStatus(),
            'expiresAt'     => $this->getExpiresAt(),
            'hasResumeToken' => $this->getResumeTokenHash() !== null,
        ];
    }
}

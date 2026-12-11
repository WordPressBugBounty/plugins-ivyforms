<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Entity\Entry;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Helpers\EntryHelper;
use IvyForms\Common\Helpers\PartialLifecycleHelper;
use IvyForms\Services\Translations\BackendStrings;
use IvyForms\ValueObjects\Entry\Entry as EntryValueObject;

/**
 * Class Entry
 *
 * @package IvyForms\Entity\Entry
 */
class Entry
{
    public const DEFAULT_STATUS = 'unread';
    public const LIFECYCLE_DRAFT = 'draft';
    public const LIFECYCLE_SUBMITTED = 'submitted';
    public const DEFAULT_LIFECYCLE_STATUS = self::LIFECYCLE_SUBMITTED;

    /** Marked as spam, by Akismet or by hand. Kept out of the entry lists and counts. */
    public const STATUS_SPAM = 'spam';

    /**
     * @var EntryValueObject
     */
    private EntryValueObject $entry;

    /**
     * Entry constructor.
     *
     * @param EntryValueObject $entry The entry object.
     */
    public function __construct(EntryValueObject $entry)
    {
        $this->entry = $entry;
    }

    /**
     * Get the ID of the entry.
     *
     * @return int The entry ID.
     */
    public function getId(): int
    {
        return $this->entry->getId();
    }

    /**
     * Set the ID of the entry.
     *
     * @param int $entryId The entry ID to set.
     */
    public function setId(int $entryId): void
    {
        $this->entry->id = $entryId;
    }

    /**
     * Get the form ID associated with the entry.
     *
     * @return int The form ID.
     */
    public function getFormId(): int
    {
        return $this->entry->getFormId();
    }

    /**
     * Set the form ID associated with the entry.
     *
     * @param int $formId The form ID to set.
     */
    public function setFormId(int $formId): void
    {
        $this->entry->formId = $formId;
    }

    /**
     * Get the user ID associated with the entry.
     *
     * @return int|null The user ID or null if not set.
     */
    public function getUserId(): ?int
    {
        return $this->entry->getUserId();
    }

    /**
     * Set the user ID associated with the entry.
     *
     * @param int|null $userId The user ID to set.
     */
    public function setUserId(?int $userId): void
    {
        $this->entry->userId = $userId;
    }

    /**
     * Get the date the entry was created.
     *
     * @return string The date the entry was created.
     */
    public function getDateCreated(): string
    {
        return $this->entry->getDateCreated();
    }

    /**
     * Set the date the entry was created.
     *
     * @param string $dateCreated The persisted creation timestamp.
     */
    public function setDateCreated(string $dateCreated): void
    {
        $this->entry->dateCreated = $dateCreated;
    }

    /**
     * Get the date the entry was last edited.
     *
     * @return string|null The date the entry was last edited or null if not set.
     */
    public function getDateEdited(): ?string
    {
        return $this->entry->getDateEdited();
    }

    /**
     * Set the date the entry was last edited.
     *
     * @param string $dateEdited The persisted last-edited timestamp.
     */
    public function setDateEdited(string $dateEdited): void
    {
        $this->entry->dateEdited = $dateEdited;
    }

    /**
     * @return string|null When the entry was moved to Trash, or null while active.
     */
    public function getDateTrashed(): ?string
    {
        return $this->entry->getDateTrashed();
    }

    /**
     * @param string|null $dateTrashed The persisted trash timestamp; null clears it.
     */
    public function setDateTrashed(?string $dateTrashed): void
    {
        $this->entry->dateTrashed = $dateTrashed;
    }

    /**
     * @return bool
     */
    public function isTrashed(): bool
    {
        return $this->entry->isTrashed();
    }

    /**
     * Get the status of the entry.
     *
     * @return string The status of the entry.
     */
    public function getStatus(): string
    {
        return $this->entry->getStatus();
    }

    /**
     * Set the status of the entry.
     *
     * @param string $status The status to set.
     */
    public function setStatus(string $status): void
    {
        $this->entry->status = $status;
    }

    /**
     * Get the IP address associated with the entry.
     *
     * @return string|null The IP address or null if not set.
     */
    public function getIpAddress(): ?string
    {
        return $this->entry->getIpAddress();
    }

    /**
     * Set the IP address associated with the entry.
     *
     * @param string|null $ipAddress The IP address to set.
     */
    public function setIpAddress(?string $ipAddress): void
    {
        $this->entry->ipAddress = $ipAddress;
    }

    /**
     * Get the user agent associated with the entry.
     *
     * @return string|null The user agent or null if not set.
     */
    public function getUserAgent(): ?string
    {
        return $this->entry->getUserAgent();
    }
    /**
     * Set the user agent associated with the entry.
     *
     * @param string|null $userAgent The user agent to set.
     */
    public function setUserAgent(?string $userAgent): void
    {
        $this->entry->userAgent = $userAgent;
    }

    /**
     * Get the source URL of the entry.
     *
     * @return string|null The source URL or null if not set.
     */
    public function getSourceURL(): ?string
    {
        return $this->entry->getSourceURL();
    }

    /**
     * Set the source URL of the entry.
     *
     * @param string|null $sourceURL The source URL to set.
     */
    public function setSourceURL(?string $sourceURL): void
    {
        $this->entry->sourceURL = $sourceURL;
    }

    /**
     * Set the starred status of the entry.
     *
     * @param bool $starred True if the entry is starred, false otherwise.
     */
    public function setStarred(bool $starred): void
    {
        $this->entry->starred = $starred;
    }

    /**
     * Check if the entry is starred.
     *
     * @return bool True if the entry is starred, false otherwise.
     */
    public function isStarred(): bool
    {
        return $this->entry->isStarred();
    }

    /**
     * Get the lifecycle status of the entry: `submitted`, `draft`, or a status an add-on registered.
     *
     * @return string The lifecycle status.
     */
    public function getLifecycleStatus(): string
    {
        return $this->entry->getLifecycleStatus();
    }

    /**
     * Check if the entry is currently a draft (partial submission).
     *
     * @return bool True if the entry lifecycle status is 'draft'.
     */
    public function isDraft(): bool
    {
        return $this->getLifecycleStatus() === self::LIFECYCLE_DRAFT;
    }

    /**
     * Check if the entry is not a submission yet: a draft, or a partial entry of an add-on.
     */
    public function isPartial(): bool
    {
        return $this->getLifecycleStatus() !== self::LIFECYCLE_SUBMITTED;
    }

    /**
     * Turn a new entry into a partial one of an add-on. The token column holds a hash the
     * add-on finds the same row by later.
     *
     * @param string $lifecycleStatus A status registered through `ivyforms/entry/partial_lifecycle_statuses`.
     * @param string $tokenHash SHA-256 hash of the add-on's token.
     *
     * @throws InvalidArgumentException When the status is not registered.
     */
    public function startPartial(string $lifecycleStatus, string $tokenHash): void
    {
        if (!array_key_exists($lifecycleStatus, PartialLifecycleHelper::addOnStatuses())) {
            throw new InvalidArgumentException('Unknown partial lifecycle status: ' . $lifecycleStatus);
        }

        $this->entry->lifecycleStatus = $lifecycleStatus;
        $this->entry->resumeTokenHash = $tokenHash;
    }

    /**
     * Move a not-submitted entry (a draft or an add-on's partial entry) to a registered add-on
     * status, also its current one to change only the expiry. The expiring-soon time and the
     * progress metadata are cleared; the token hash stays.
     *
     * @param string $lifecycleStatus A status registered through `ivyforms/entry/partial_lifecycle_statuses`.
     * @param string|null $expiresAt Site time, `Y-m-d H:i:s`, or null for no expiry.
     *
     * @throws InvalidArgumentException When the entry is submitted or the status is not registered.
     */
    public function changePartialStatus(string $lifecycleStatus, ?string $expiresAt): void
    {
        $exceptionStrings = BackendStrings::getExceptionStrings();
        if (!$this->isPartial()) {
            throw new InvalidArgumentException($exceptionStrings['entry_already_submitted']);
        }
        if (!array_key_exists($lifecycleStatus, PartialLifecycleHelper::addOnStatuses())) {
            throw new InvalidArgumentException(sprintf($exceptionStrings['unknown_partial_status'], $lifecycleStatus));
        }

        $this->entry->lifecycleStatus = $lifecycleStatus;
        $this->entry->expiresAt = $expiresAt;
        $this->entry->expiryWarningAt = null;
        $this->entry->draftMeta = [];
    }

    /**
     * Get the expiry date of a draft entry (site time, `Y-m-d H:i:s`).
     *
     * @return string|null The expiry date or null if not set.
     */
    public function getExpiresAt(): ?string
    {
        return $this->entry->getExpiresAt();
    }

    /**
     * Get the time from which a draft counts as expiring soon (site time, `Y-m-d H:i:s`).
     *
     * @return string|null The warning time or null if not set.
     */
    public function getExpiryWarningAt(): ?string
    {
        return $this->entry->getExpiryWarningAt();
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
        return $this->entry->getResumeTokenHash();
    }

    /**
     * Get the draft progress metadata (current page, completed pages, ...).
     *
     * @return array<string, mixed>
     */
    public function getDraftMeta(): array
    {
        return $this->entry->getDraftMeta();
    }

    /**
     * Turn a new entry into a draft that can be resumed with the token behind `$resumeTokenHash`.
     *
     * @param array<string, mixed> $draftMeta
     */
    public function startDraft(
        string $resumeTokenHash,
        string $expiresAt,
        string $expiryWarningAt,
        array $draftMeta
    ): void {
        $this->entry->lifecycleStatus = self::LIFECYCLE_DRAFT;
        $this->entry->resumeTokenHash = $resumeTokenHash;
        $this->refreshDraft($expiresAt, $expiryWarningAt, $draftMeta);
    }

    /**
     * Extend a draft after another save. The resume token stays the same.
     *
     * @param array<string, mixed> $draftMeta
     */
    public function refreshDraft(string $expiresAt, string $expiryWarningAt, array $draftMeta): void
    {
        $this->entry->expiresAt = $expiresAt;
        $this->entry->expiryWarningAt = $expiryWarningAt;
        $this->entry->draftMeta = $draftMeta;
    }

    /**
     * Point a draft at a new resume token; the previous link stops working.
     */
    public function rotateResumeToken(string $resumeTokenHash): void
    {
        $this->entry->resumeTokenHash = $resumeTokenHash;
    }

    /**
     * Finalize a draft as a submitted entry. The resume token, expiry and progress metadata are
     * cleared, so the resume link stops working.
     */
    public function markSubmitted(): void
    {
        $this->entry->lifecycleStatus = self::LIFECYCLE_SUBMITTED;
        $this->entry->expiresAt = null;
        $this->entry->expiryWarningAt = null;
        $this->entry->resumeTokenHash = null;
        $this->entry->draftMeta = [];
    }

    /**
     * Whether the draft is in its expiring-soon window at `$now` (site time, `Y-m-d H:i:s`).
     */
    public function isExpiringSoon(string $now): bool
    {
        $warningAt = $this->getExpiryWarningAt();
        $expiresAt = $this->getExpiresAt();

        return $this->isDraft()
            && $warningAt !== null
            && $expiresAt !== null
            && $warningAt <= $now
            && $expiresAt > $now;
    }

    /**
     * A resume token is a bearer credential, so guests and logged-out visitors may use it. A
     * draft bound to a WordPress user still rejects a different logged-in user.
     */
    public function canBeResumedBy(int $currentUserId): bool
    {
        $boundUserId = (int) ($this->getUserId() ?? 0);

        return $boundUserId <= 0 || $currentUserId <= 0 || $boundUserId === $currentUserId;
    }

    /**
     * Convert the entry entity to an array.
     *
     * When `$raw` is true, the array is shaped for DB persistence and includes the hashed resume
     * token and the draft progress metadata. When `$raw` is false, the array is shaped for API
     * responses: neither is exposed, only `hasResumeToken` and `expiringSoon`.
     *
     * @param bool $raw If true, returns raw values (for DB), otherwise formatted for response.
     * @return array<string, mixed> The form entity as an array.
     */
    public function toArray(bool $raw = false): array
    {
        $data = [
            'id'            => $this->getId(),
            'formId'        => $this->getFormId(),
            'userId'        => $this->getUserId(),
            'author'        => get_userdata($this->getUserId())->user_nicename ?? '',
            'dateCreated'   => $this->getDateCreated(),
            'dateEdited'    => $this->getDateEdited(),
            'dateTrashed'   => $this->getDateTrashed(),
            'status'        => $this->getStatus(),
            'ipAddress'     => $this->getIpAddress(),
            'userAgent'     => $raw
                ? $this->getUserAgent()
                : EntryHelper::getBrowserName((string) $this->getUserAgent()),
            'sourceURL'     => $this->getSourceURL(),
            'starred'       => $this->isStarred(),
            'lifecycleStatus' => $this->getLifecycleStatus(),
            'expiresAt'     => $this->getExpiresAt(),
        ];

        if ($raw) {
            $data['expiryWarningAt'] = $this->getExpiryWarningAt();
            $data['resumeTokenHash'] = $this->getResumeTokenHash();
            $data['draftMeta'] = $this->getDraftMeta();

            return $data;
        }

        $data['hasResumeToken'] = $this->getResumeTokenHash() !== null;
        $data['expiringSoon'] = $this->isExpiringSoon(current_time('mysql'));

        return $data;
    }
}

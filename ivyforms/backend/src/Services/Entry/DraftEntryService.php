<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Entry;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Common\Exceptions\QueryExecutionException;
use IvyForms\Common\Exceptions\ValidationException;
use IvyForms\Common\Features\Features;
use IvyForms\Common\Helpers\EntryHelper;
use IvyForms\Common\Sanitizer\Sanitizer;
use IvyForms\Entity\Entry\Entry;
use IvyForms\Factory\Entry\EntryFactory;
use IvyForms\Repository\Entry\DraftEntryRepositoryInterface;
use IvyForms\Services\InstallActions\Migrations\AddPartialEntryColumnsToEntries;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Save & Continue draft entries.
 *
 * Lite owns the draft columns, so it also owns their rules: a resume token resolves only to a
 * draft of the same form that has not expired, a draft bound to a WordPress user rejects a
 * different logged-in user, and a draft becomes a submitted entry together with its answers in one
 * transaction. Add-ons (Pro) decide when to save a draft and render the UI; they create, resume,
 * finalize and delete drafts only through this service.
 *
 * Only the SHA-256 hash of a resume token is stored. The raw token is returned once, to the
 * add-on that puts it in the resume link.
 */
class DraftEntryService
{
    public const FEATURE_FLAG = 'save-and-continue';

    /** `ivyforms/entry/field/should_skip` context for answers saved with a draft. */
    public const FIELD_CONTEXT = 'draft';

    public const CLEANUP_HOOK = 'ivyforms_purge_expired_drafts';

    private const SOURCE_URL_MAX_LENGTH = 255;

    private DraftEntryRepositoryInterface $draftEntryRepository;
    private EntryService $entryService;

    public function __construct(DraftEntryRepositoryInterface $draftEntryRepository, EntryService $entryService)
    {
        $this->draftEntryRepository = $draftEntryRepository;
        $this->entryService = $entryService;
    }

    /**
     * Drafts can be saved and resumed: the release flag is on and the draft columns exist.
     */
    public function isEnabled(): bool
    {
        return Features::enabled(self::FEATURE_FLAG) && AddPartialEntryColumnsToEntries::ensureCurrent();
    }

    public static function hashResumeToken(string $resumeToken): string
    {
        return hash('sha256', $resumeToken);
    }

    /**
     * The draft a resume token points to, or null when the token is malformed or unknown, the
     * draft belongs to another form, has expired, was already submitted, or is bound to a
     * different logged-in user. Callers cannot tell these cases apart.
     *
     * @throws QueryExecutionException|ValidationException
     */
    public function findResumableDraft(int $formId, ?string $resumeToken): ?Entry
    {
        if ($formId <= 0 || Sanitizer::sanitizeResumeToken($resumeToken) === null || !$this->isEnabled()) {
            return null;
        }

        return $this->resumableByCurrentUser($this->draftEntryRepository->findResumableDraft(
            $formId,
            self::hashResumeToken((string) $resumeToken),
            current_time('mysql')
        ));
    }

    /**
     * Save a new draft with its answers.
     *
     * @param array<int, mixed> $formFields
     * @param array<string, mixed> $submissionData Sanitized values, as for a submission.
     * @param array<string, mixed> $draftMeta Progress state (current page, completed pages, ...).
     *
     * @return array{entryId: int, resumeToken: string, expiresAt: string}
     *
     * @throws InvalidArgumentException When drafts are not available.
     * @throws \Throwable When saving fails; nothing is stored then.
     */
    public function createDraft(
        int $formId,
        array $formFields,
        array $submissionData,
        array $draftMeta,
        int $expiryDays,
        ?string $sourceUrl
    ): array {
        $this->assertEnabled();

        $resumeToken = bin2hex(random_bytes(32));
        $expiry = $this->buildExpiry($expiryDays);

        $entryData = EntryHelper::buildEntryData($formId);
        $entryData['sourceURL'] = self::sanitizeSourceUrl($sourceUrl ?? (string) $entryData['sourceURL']);
        $draft = EntryFactory::create($entryData);
        $draft->startDraft(
            self::hashResumeToken($resumeToken),
            $expiry['expiresAt'],
            $expiry['expiryWarningAt'],
            $draftMeta
        );

        $entryId = $this->inTransaction(function () use ($draft, $formFields, $submissionData): int {
            $entryId = $this->entryService->getEntryManager()->createEntry($draft);
            $this->entryService->getEntryFieldManager()->addEntryFields(
                $formFields,
                $entryId,
                $submissionData,
                self::FIELD_CONTEXT
            );

            return $entryId;
        });

        return ['entryId' => $entryId, 'resumeToken' => $resumeToken, 'expiresAt' => $expiry['expiresAt']];
    }

    /**
     * Save new answers into the draft behind a resume token and extend its expiry. The token
     * stays the same.
     *
     * @param array<int, mixed> $formFields
     * @param array<string, mixed> $submissionData
     * @param array<string, mixed> $draftMeta
     *
     * @return array{entryId: int, resumeToken: string, expiresAt: string}|null Null when the token
     *     does not resolve ({@see self::findResumableDraft()}).
     *
     * @throws InvalidArgumentException When drafts are not available.
     * @throws \Throwable When saving fails; the draft keeps its previous answers then.
     */
    public function updateDraft(
        int $formId,
        string $resumeToken,
        array $formFields,
        array $submissionData,
        array $draftMeta,
        int $expiryDays
    ): ?array {
        $this->assertEnabled();
        $expiry = $this->buildExpiry($expiryDays);

        $entryId = $this->inTransaction(
            function () use ($formId, $resumeToken, $formFields, $submissionData, $draftMeta, $expiry): ?int {
                $draft = $this->lockDraft($formId, $resumeToken);
                if ($draft === null) {
                    return null;
                }

                $draft->refreshDraft($expiry['expiresAt'], $expiry['expiryWarningAt'], $draftMeta);
                $this->draftEntryRepository->saveLifecycle($draft);
                $this->replaceAnswers($draft->getId(), $formFields, $submissionData, self::FIELD_CONTEXT);

                return $draft->getId();
            }
        );

        return $entryId === null
            ? null
            : ['entryId' => $entryId, 'resumeToken' => $resumeToken, 'expiresAt' => $expiry['expiresAt']];
    }

    /**
     * Store a submission as an entry. The draft behind a resume token becomes that entry; without a
     * token, or when it does not resolve, a new entry is stored.
     *
     * @param array<int, mixed> $formFields
     * @param array<string, mixed> $submissionData
     *
     * @return int The entry id.
     *
     * @throws \Throwable When saving fails; a resumed draft stays as it was then, and a new entry
     *     is not kept without its answers.
     */
    public function submitEntry(int $formId, ?string $resumeToken, array $formFields, array $submissionData): int
    {
        // The resume token, expiry and progress metadata are cleared, and the entry is dated at submission.
        $entryId = $this->moveDraft(
            $formId,
            $resumeToken,
            $formFields,
            $submissionData,
            static function (Entry $draft): void {
                $draft->markSubmitted();
                $draft->setDateCreated(current_time('mysql'));
            }
        );
        if ($entryId !== null) {
            return $entryId;
        }

        return $this->createWithAnswers(
            EntryFactory::create(EntryHelper::buildEntryData($formId)),
            $formFields,
            $submissionData
        );
    }

    /**
     * Store a submission an add-on holds as a partial entry of its registered status. The draft
     * behind a resume token becomes that entry, dated at submission; otherwise a new entry is
     * stored. Answers are saved as for a submission.
     *
     * @param array<int, mixed> $formFields
     * @param array<string, mixed> $submissionData
     *
     * @return int The entry id.
     *
     * @throws InvalidArgumentException When the status is not registered.
     * @throws \Throwable When saving fails; nothing changes then.
     */
    public function holdEntry(
        int $formId,
        ?string $resumeToken,
        array $formFields,
        array $submissionData,
        string $lifecycleStatus
    ): int {
        $entryId = $this->moveDraft(
            $formId,
            $resumeToken,
            $formFields,
            $submissionData,
            static function (Entry $draft) use ($lifecycleStatus): void {
                $draft->changePartialStatus($lifecycleStatus, null);
                $draft->setDateCreated(current_time('mysql'));
            }
        );
        if ($entryId !== null) {
            return $entryId;
        }

        $entry = EntryFactory::create(EntryHelper::buildEntryData($formId));
        $entry->startPartial($lifecycleStatus, hash('sha256', random_bytes(32)));

        return $this->createWithAnswers($entry, $formFields, $submissionData);
    }

    /**
     * Apply `$transition` to the draft behind a resume token and replace its answers with the
     * submitted ones, under a row lock.
     *
     * @param array<int, mixed> $formFields
     * @param array<string, mixed> $submissionData
     * @param callable(Entry): void $transition
     *
     * @return int|null The entry id, or null when there is no token or it does not resolve.
     *
     * @throws \Throwable When saving fails; the draft stays as it was then.
     */
    private function moveDraft(
        int $formId,
        ?string $resumeToken,
        array $formFields,
        array $submissionData,
        callable $transition
    ): ?int {
        if (Sanitizer::sanitizeResumeToken($resumeToken) === null || !$this->isEnabled()) {
            return null;
        }

        return $this->inTransaction(
            function () use ($formId, $resumeToken, $formFields, $submissionData, $transition): ?int {
                $draft = $this->lockDraft($formId, (string) $resumeToken);
                if ($draft === null) {
                    return null;
                }

                $transition($draft);
                $this->draftEntryRepository->saveLifecycle($draft);
                $this->replaceAnswers($draft->getId(), $formFields, $submissionData, 'submit');

                return $draft->getId();
            }
        );
    }

    /**
     * @param array<int, mixed> $formFields
     * @param array<string, mixed> $submissionData
     *
     * @throws \Throwable When saving fails; the entry is not kept without its answers then.
     */
    private function createWithAnswers(Entry $entry, array $formFields, array $submissionData): int
    {
        return $this->inTransaction(function () use ($entry, $formFields, $submissionData): int {
            $entryId = $this->entryService->getEntryManager()->createEntry($entry);
            $this->entryService->getEntryFieldManager()->addEntryFields($formFields, $entryId, $submissionData);

            return $entryId;
        });
    }

    /**
     * Give a draft a new resume token. The previous link stops working.
     *
     * @return string The new raw token.
     *
     * @throws InvalidArgumentException When the entry is not a draft.
     * @throws QueryExecutionException
     */
    public function rotateResumeToken(Entry $draft): string
    {
        if (!$draft->isDraft()) {
            throw new InvalidArgumentException(BackendStrings::getExceptionStrings()['entry_not_draft']);
        }

        $resumeToken = bin2hex(random_bytes(32));
        $draft->rotateResumeToken(self::hashResumeToken($resumeToken));
        $this->draftEntryRepository->saveLifecycle($draft);

        return $resumeToken;
    }

    /**
     * Delete a draft and its answers. A submitted entry is never deleted here, and `null` (no
     * resumable draft) is ignored.
     *
     * @throws QueryExecutionException|InvalidArgumentException
     */
    public function deleteDraft(?Entry $draft): void
    {
        if ($draft === null) {
            return;
        }

        // Answers and entry row go together, so a failed second delete cannot leave an empty draft.
        $this->inTransaction(function () use ($draft): void {
            $this->draftEntryRepository->deleteDraft($draft->getId());
        });
    }

    /**
     * Drafts of a WordPress user, or holding the email address in an answer (privacy tools).
     *
     * @return Entry[]
     *
     * @throws QueryExecutionException|InvalidArgumentException
     */
    public function findDraftsByUserOrEmail(int $userId, string $email, int $limit, int $offset): array
    {
        if (!AddPartialEntryColumnsToEntries::isCurrent()) {
            return [];
        }

        return $this->draftEntryRepository->findDraftsByUserOrEmail($userId, $email, $limit, $offset);
    }

    /**
     * The page a draft was saved from, kept to build its resume link: only a URL on this site,
     * without resume or nonce parameters.
     */
    public static function sanitizeSourceUrl(?string $sourceUrl): string
    {
        $sourceUrl = esc_url_raw(trim((string) $sourceUrl));
        if ($sourceUrl === '' || wp_validate_redirect($sourceUrl, '') === '') {
            return '';
        }

        $sourceUrl = remove_query_arg(
            ['ivyforms_resume', 'ivyforms_form', '_wpNonce', '_wp_http_referer'],
            $sourceUrl
        );

        if (strlen($sourceUrl) > self::SOURCE_URL_MAX_LENGTH) {
            // Long tracking parameters must not cost the resume link: the page's own URL still opens the form.
            $postId = url_to_postid($sourceUrl);
            $sourceUrl = $postId > 0 ? (string) get_permalink($postId) : (string) strtok($sourceUrl, '?#');
        }

        return strlen($sourceUrl) <= self::SOURCE_URL_MAX_LENGTH ? $sourceUrl : '';
    }

    /**
     * @throws QueryExecutionException|ValidationException
     */
    private function lockDraft(int $formId, string $resumeToken): ?Entry
    {
        return $this->resumableByCurrentUser($this->draftEntryRepository->lockResumableDraft(
            $formId,
            self::hashResumeToken($resumeToken),
            current_time('mysql')
        ));
    }

    private function resumableByCurrentUser(?Entry $draft): ?Entry
    {
        return $draft !== null && $draft->canBeResumedBy(get_current_user_id()) ? $draft : null;
    }

    /**
     * @param array<int, mixed> $formFields
     * @param array<string, mixed> $submissionData
     */
    private function replaceAnswers(int $entryId, array $formFields, array $submissionData, string $context): void
    {
        $entryFieldManager = $this->entryService->getEntryFieldManager();
        $entryFieldManager->deleteEntryFields($entryId);
        $entryFieldManager->addEntryFields($formFields, $entryId, $submissionData, $context);
    }

    /**
     * Expiry and the start of the expiring-soon window (the final ~10%, at least one day), in
     * site time like the other entry dates.
     *
     * @return array{expiresAt: string, expiryWarningAt: string}
     */
    private function buildExpiry(int $expiryDays): array
    {
        $expiryDays = max(1, $expiryDays);
        $warningDays = min($expiryDays, max(1, (int) round($expiryDays * 0.1)));
        $now = time();

        return [
            'expiresAt' => wp_date('Y-m-d H:i:s', $now + $expiryDays * DAY_IN_SECONDS),
            'expiryWarningAt' => wp_date('Y-m-d H:i:s', $now + ($expiryDays - $warningDays) * DAY_IN_SECONDS),
        ];
    }

    /**
     * @throws InvalidArgumentException
     */
    private function assertEnabled(): void
    {
        if (!$this->isEnabled()) {
            throw new InvalidArgumentException(BackendStrings::getExceptionStrings()['drafts_unavailable']);
        }
    }

    /**
     * Run `$callback` in a database transaction: committed when it returns, rolled back when it
     * throws.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     *
     * @throws \Throwable
     */
    private function inTransaction(callable $callback)
    {
        $this->draftEntryRepository->beginTransaction();

        try {
            $result = $callback();
        } catch (\Throwable $exception) {
            $this->draftEntryRepository->rollback();

            throw $exception;
        }

        $this->draftEntryRepository->commit();

        return $result;
    }
}

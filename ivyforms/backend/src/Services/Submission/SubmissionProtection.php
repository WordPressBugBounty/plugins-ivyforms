<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

declare(strict_types=1);

namespace IvyForms\Services\Submission;

use IvyForms\Common\Exceptions\ForbiddenException;
use IvyForms\Common\Exceptions\ValidationException;
use IvyForms\Services\Security\Akismet\AkismetSubmissionGuard;
use IvyForms\Services\Security\SecurityService;

/**
 * What stands between a public submission and its processing: the CAPTCHA check of the request
 * and the Akismet spam check of the answers. FormSubmissionService reaches both through this one
 * class.
 */
class SubmissionProtection
{
    private SecurityService $securityService;
    private AkismetSubmissionGuard $akismetSubmissionGuard;

    public function __construct(SecurityService $securityService, AkismetSubmissionGuard $akismetSubmissionGuard)
    {
        $this->securityService = $securityService;
        $this->akismetSubmissionGuard = $akismetSubmissionGuard;
    }

    /**
     * {@see SecurityService::validateFormSubmission()}
     *
     * @param array<string, mixed> $submissionData
     * @param array<object> $formFields
     *
     * @throws ForbiddenException If CAPTCHA validation fails
     */
    public function validateFormSubmission(array $submissionData, array $formFields): bool
    {
        return $this->securityService->validateFormSubmission($submissionData, $formFields);
    }

    /**
     * {@see AkismetSubmissionGuard::stopSpam()}
     *
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>|null The result that ends a spam submission, or null to go on.
     *
     * @throws ValidationException When the form rejects spam.
     * @throws \Throwable When the spam entry cannot be stored.
     */
    public function stopSpam(array $context, ?object $paymentField, bool $held): ?array
    {
        return $this->akismetSubmissionGuard->stopSpam($context, $paymentField, $held);
    }

    /**
     * {@see AkismetSubmissionGuard::stopUnchargedSpam()}
     *
     * @param array<string, mixed> $context
     * @param array<string, mixed> $paymentOutcome
     *
     * @return array<string, mixed>|null The result that ends a spam submission, or null to go on.
     *
     * @throws ValidationException When the form rejects spam.
     * @throws \Throwable When the spam entry cannot be stored.
     */
    public function stopUnchargedSpam(array $context, array $paymentOutcome): ?array
    {
        return $this->akismetSubmissionGuard->stopUnchargedSpam($context, $paymentOutcome);
    }

    /**
     * {@see AkismetSubmissionGuard::rememberLastCheck()}
     */
    public function rememberSpamCheck(int $entryId, int $formId): void
    {
        $this->akismetSubmissionGuard->rememberLastCheck($entryId, $formId);
    }
}

<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Security\Akismet;

/**
 * Outcome of checking one submission with Akismet.
 */
final class AkismetCheckResult
{
    private bool $spam;

    /** @var array<string, string>|null */
    private ?array $commentFields;

    /**
     * @param array<string, string>|null $commentFields
     */
    private function __construct(bool $spam, ?array $commentFields)
    {
        $this->spam = $spam;
        $this->commentFields = $commentFields;
    }

    /**
     * The submission was not checked: Akismet is off for the form, has no valid key, or gave no
     * usable answer. It is processed like any other submission.
     */
    public static function notChecked(): self
    {
        return new self(false, null);
    }

    /**
     * @param array<string, string> $commentFields The check body, without the API key.
     */
    public static function ham(array $commentFields): self
    {
        return new self(false, $commentFields);
    }

    /**
     * @param array<string, string> $commentFields The check body, without the API key.
     */
    public static function spam(array $commentFields): self
    {
        return new self(true, $commentFields);
    }

    public function isSpam(): bool
    {
        return $this->spam;
    }

    /**
     * The body Akismet answered, to keep with the entry for a later spam or ham report.
     *
     * @return array<string, string>|null Null when the submission was not checked.
     */
    public function getCommentFields(): ?array
    {
        return $this->commentFields;
    }
}

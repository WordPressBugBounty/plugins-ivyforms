<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Common\Exceptions;

use Exception;

/**
 * ValidationException class
 */
class ValidationException extends Exception
{
    /** @var array<string, string|array{code: string}> */
    private array $fieldErrors;

    private string $errorCode = '';

    /** @var array<string, mixed> */
    private array $errorData;

    /**
     * ValidationException constructor.
     *
     * @param string         $message
     * @param int            $code
     * @param Exception|null $previous
     * @param array<string, string|array{code: string}> $fieldErrors
     * @param array<string, mixed> $errorData Extra payload merged into the REST error `data` object.
     */
    public function __construct(
        $message = 'validation_failed',
        $code = 0,
        ?Exception $previous = null,
        array $fieldErrors = [],
        array $errorData = []
    ) {
        parent::__construct($message, $code, $previous);
        $this->fieldErrors = $fieldErrors;
        $this->errorData = $errorData;
    }

    /**
     * @return array<string, string|array{code: string}>
     */
    public function getFieldErrors(): array
    {
        return $this->fieldErrors;
    }

    /**
     * Machine-readable code returned to the public form (for example file_upload_failed).
     */
    public function setErrorCode(string $errorCode): void
    {
        $this->errorCode = $errorCode;
    }

    /**
     * @return string
     */
    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    /**
     * @return array<string, mixed>
     */
    public function getErrorData(): array
    {
        return $this->errorData;
    }
}

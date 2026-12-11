<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See LICENCE.md for license details.
 */

namespace IvyForms\Services\Entry\Hooks;

use IvyForms\Services\Entry\EntryPersonalDataService;
use IvyForms\Services\Entry\EntryService;
use IvyForms\Services\Translations\BackendStrings;
use WP_Error;

/**
 * Adds IvyForms entries to Tools > Export Personal Data and Tools > Erase Personal Data, and
 * keeps the visitor's IP address out of placeholders for a form that does not store it.
 */
class EntryPersonalDataHook
{
    private EntryPersonalDataService $personalDataService;
    private EntryService $entryService;

    /** Whether the form submitted in this request does not store the visitor's IP address. */
    private bool $hideUserIp = false;

    public function __construct(EntryPersonalDataService $personalDataService, EntryService $entryService)
    {
        $this->personalDataService = $personalDataService;
        $this->entryService = $entryService;
    }

    public function register(): void
    {
        add_filter('wp_privacy_personal_data_exporters', [$this, 'registerExporter']);
        add_filter('wp_privacy_personal_data_erasers', [$this, 'registerEraser']);
        add_action('ivyforms/form/before_submission', [$this, 'rememberSubmittedForm']);
        add_filter('ivyforms/placeholder/user_ip', [$this, 'filterUserIp']);
    }

    /**
     * The submission's notifications, confirmations and integrations build their placeholders
     * after this, in the same request.
     *
     * @param mixed $formId
     */
    public function rememberSubmittedForm($formId): void
    {
        $this->hideUserIp = $this->entryService->getEntryManager()->formDoesNotStoreIp((int) $formId);
    }

    /**
     * A form that does not store the IP address does not send it in emails or integrations either.
     *
     * @param mixed $userIp
     * @return mixed
     */
    public function filterUserIp($userIp)
    {
        return $this->hideUserIp ? '' : $userIp;
    }

    /**
     * @param mixed $exporters The registered exporters; another plugin's filter may break the list
     * @return array<string, mixed>
     */
    public function registerExporter($exporters): array
    {
        $exporters = is_array($exporters) ? $exporters : [];
        $exporters[EntryPersonalDataService::TOOL_ID] = [
            'exporter_friendly_name' => BackendStrings::getEntriesStrings()['personal_data_tool_name'],
            'callback'               => [$this, 'exportPersonalData'],
        ];

        return $exporters;
    }

    /**
     * @param mixed $erasers The registered erasers; another plugin's filter may break the list
     * @return array<string, mixed>
     */
    public function registerEraser($erasers): array
    {
        $erasers = is_array($erasers) ? $erasers : [];
        $erasers[EntryPersonalDataService::TOOL_ID] = [
            'eraser_friendly_name' => BackendStrings::getEntriesStrings()['personal_data_tool_name'],
            'callback'             => [$this, 'erasePersonalData'],
        ];

        return $erasers;
    }

    /**
     * A failed read is reported to WordPress, which shows it on the request, instead of an
     * export that silently leaves entries out.
     *
     * @param mixed $email
     * @param mixed $page
     * @return array{data: list<array<string, mixed>>, done: bool}|WP_Error
     */
    public function exportPersonalData($email, $page = 1)
    {
        try {
            return $this->personalDataService->export((string) $email, (int) $page);
        } catch (\Throwable $exception) {
            return self::failure($exception);
        }
    }

    /**
     * @param mixed $email
     * @return array{items_removed: bool, items_retained: bool, messages: list<string>, done: bool}|WP_Error
     */
    public function erasePersonalData($email)
    {
        try {
            return $this->personalDataService->erase((string) $email);
        } catch (\Throwable $exception) {
            return self::failure($exception);
        }
    }

    private static function failure(\Throwable $exception): WP_Error
    {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('IvyForms: personal data request failed: ' . $exception->getMessage());
        }

        return new WP_Error(
            'ivyforms_personal_data_failed',
            BackendStrings::getEntriesStrings()['personal_data_read_failed']
        );
    }
}

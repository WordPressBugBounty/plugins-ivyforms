<?php

namespace IvyForms\Services\Changelog;

class ChangelogService
{
    /**
     * Get changelog data with translated strings.
     *
     * @return array{
     *     version: string,
     *     release_date: string,
     *     features: array<array{text: string}>,
     *     improvements: array<array{text: string}>,
     *     bugfixes: array<array{text: string}>
     * }
     */
    public static function getChangelogData(): array
    {
        $changelogData = [
            'version' => IVYFORMS_VERSION,
            'release_date' => '2026-11-23',
            'features' => [
                [
                    'text' => __(
                        'Added a Dashboard page with an overview of your forms, entries, and recent activity.',
                        'ivyforms'
                    ),
                ],
                [
                    'text' => __(
                        'Added the Hidden field for passing values such as URL parameters with each submission.',
                        'ivyforms'
                    ),
                ],
                [
                    'text' => __(
                        'Added a History panel to the form builder for going back to earlier versions of a form.',
                        'ivyforms'
                    ),
                ],
                [
                    'text' => __(
                        'Added Trash for forms and entries, so deleted items can be restored or deleted permanently.',
                        'ivyforms'
                    ),
                ],
                [
                    'text' => __(
                        'Added style controls for colors, fonts, and spacing to the IvyForms Gutenberg block.',
                        'ivyforms'
                    ),
                ],
                [
                    'text' => __(
                        'Added a notifications panel in the header with IvyForms updates and announcements.',
                        'ivyforms'
                    ),
                ],
                [
                    'text' => __(
                        'Added a View/Download Uploaded Files permission to control who can open uploaded files.',
                        'ivyforms'
                    ),
                ],
            ],
            'improvements' => [
                ['text' => __('Added Undo and Redo to the Styles tab of the form builder.', 'ivyforms')],
                ['text' => __('Improved the form builder so its header stays visible while scrolling.', 'ivyforms')],
            ],
            'bugfixes' => [
                ['text' => __('Fixed Payments list pagination loading the wrong page.', 'ivyforms')],
                [
                    'text' => __(
                        'Fixed Payments list search returning no results and the Status filter having no effect.',
                        'ivyforms'
                    ),
                ],
                ['text' => __('Fixed sorting payments by Customer showing an empty table.', 'ivyforms')],
                [
                    'text' => __(
                        'Fixed the saved payment currency showing USD after reload and resetting on the next save.',
                        'ivyforms'
                    ),
                ],
            ],
        ];

        /**
         * Filter changelog data to allow Pro plugin to add its own changelog entries
         *
         * @param array $changelogData The changelog data array
         * @return array Modified changelog data
         */
        return apply_filters('ivyforms/changelog/get_data', $changelogData);
    }

    /**
     * Lite changelog sections for the response, or empty ones when the Lite notes are not shown.
     *
     * @param array<string, mixed> $changelogData
     * @return array{features: mixed[], improvements: mixed[], bugfixes: mixed[]}
     */
    public static function getLiteSections(array $changelogData, bool $include): array
    {
        $sections = [];
        foreach (['features', 'improvements', 'bugfixes'] as $section) {
            $sections[$section] = $include ? (array) ($changelogData[$section] ?? []) : [];
        }

        /** @var array{features: mixed[], improvements: mixed[], bugfixes: mixed[]} $sections */
        return $sections;
    }
}

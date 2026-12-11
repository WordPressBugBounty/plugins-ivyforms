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
            'release_date' => '2026-12-09',
            'features' => [
                ['text' => __('Added an Akismet integration that checks form submissions for spam.', 'ivyforms')],
                [
                    'text' => __(
                        'Added dynamic choices that fill Dropdown and Checkbox options from posts, pages, or terms.',
                        'ivyforms'
                    ),
                ],
                [
                    'text' => __(
                        'Added field prefill from shortcode parameters, so one form can start with different values.',
                        'ivyforms'
                    ),
                ],
                [
                    'text' => __(
                        'Added field prefill from URL parameters (ivy_var1, ivy_var2, ...), such as email links.',
                        'ivyforms'
                    ),
                ],
            ],
            'improvements' => [
                ['text' => __('Improved the Payments page layout on phones and narrow screens.', 'ivyforms')],
                [
                    'text' => __(
                        'Improved visitor IP detection so forwarded IP headers are trusted only from known proxies.',
                        'ivyforms'
                    ),
                ],
            ],
            'bugfixes' => [
                [
                    'text' => __(
                        'Fixed email notifications showing Radio, Checkbox, and Dropdown values instead of labels.',
                        'ivyforms'
                    ),
                ],
                [
                    'text' => __(
                        'Fixed the charged amount not matching the form Total with several Product and Quantity pairs.',
                        'ivyforms'
                    ),
                ],
                [
                    'text' => __(
                        'Fixed Payments Export CSV ignoring the Status filter and stopping at 100 payments.',
                        'ivyforms'
                    ),
                ],
                ['text' => __('Fixed the last column of the exported payments CSV having no name.', 'ivyforms')],
                [
                    'text' => __(
                        'Fixed several security issues in permissions, file uploads, and Google Sheets.',
                        'ivyforms'
                    ),
                ],
                ['text' => __('Fixed a content injection issue reported through Patchstack.', 'ivyforms')],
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

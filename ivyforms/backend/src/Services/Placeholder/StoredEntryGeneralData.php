<?php

/**
 * @copyright © Melograno Venture Studio. All rights reserved.
 * @licence   See COPYING.md for license details.
 */

namespace IvyForms\Services\Placeholder;

use IvyForms\Entity\Entry\Entry;
use IvyForms\Services\Settings\SettingsService;

/**
 * Placeholder data for notifications sent again for a stored entry (Pro "Resend notification").
 */
class StoredEntryGeneralData
{
    private SettingsService $settingsService;

    public function __construct(SettingsService $settingsService)
    {
        $this->settingsService = $settingsService;
    }

    /**
     * General placeholder data for a stored entry, as it was on submission: the submitter's IP,
     * browser and account, the page the form was on and the submission date, not the current
     * request's. The visitor's referrer is not stored, so `referer_url` stays empty.
     *
     * @return array<string, string|int>
     */
    public function build(Entry $entry): array
    {
        $dateFormat = $this->settingsService->getDateTimeFormats()['dateFormat'];
        // On submission `date` is date() of that moment; entries store the site's local time.
        $submittedAt = strtotime(get_gmt_from_date($entry->getDateCreated()));

        $generalData = [
            'site_url' => get_bloginfo('url'),
            'site_title' => get_bloginfo('name'),
            'admin_email' => $this->settingsService->getAdminEmail(),
            'date' => date(
                $dateFormat !== '' ? $dateFormat : 'F j, Y',
                $submittedAt !== false ? $submittedAt : time()
            ),
            'user_ip' => (string) $entry->getIpAddress(),
            'user_agent' => (string) $entry->getUserAgent(),
            'referer_url' => '',
            'entry_id' => $entry->getId(),
        ];

        $postId = $entry->getSourceURL() ? url_to_postid((string) $entry->getSourceURL()) : 0;
        $post = $postId > 0 ? get_post($postId) : null;
        // The source URL comes from the submitter, so only expose a post they could open themselves.
        if ($post && PlaceholderPostAccess::isReadableBy($post, (int) $entry->getUserId())) {
            $generalData['post_id'] = $post->ID;
            $generalData['post_title'] = $post->post_title;
            $generalData['post_permalink'] = get_permalink($post->ID);
        }

        $user = $entry->getUserId() ? get_userdata((int) $entry->getUserId()) : false;
        if ($user) {
            $generalData['user_id'] = $user->ID;
            $generalData['user_name'] = $user->user_login;
            $generalData['user_email'] = $user->user_email;
            $generalData['user_first_name'] = $user->user_firstname;
            $generalData['user_last_name'] = $user->user_lastname;
        }

        return $generalData;
    }
}

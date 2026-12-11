<?php

namespace IvyForms\Services\Slack;

/**
 * The Slack channels one WP user may see. Slack's privacy rules: everyone sees
 * public channels and DM targets, but only members see a private channel.
 * The WP user is matched to their Slack user by email; without a match they
 * see no private channels.
 */
class SlackChannelDirectory
{
    /** The token lacks users:read.email (installed before it was requested). */
    public const NOTICE_RECONNECT = 'reconnect';

    /** No active Slack user has the WP user's email. */
    public const NOTICE_NO_SLACK_USER = 'no_slack_user';

    private SlackApiClient $apiClient;
    private SlackChannelNormalizer $channelNormalizer;

    public function __construct(SlackApiClient $apiClient, SlackChannelNormalizer $channelNormalizer)
    {
        $this->apiClient = $apiClient;
        $this->channelNormalizer = $channelNormalizer;
    }

    /**
     * @return array{
     *     channels: array<int, array<string, mixed>>,
     *     hiddenChannelIds: array<int, string>,
     *     privateChannelsNotice: string
     * }|null Null when Slack could not be reached and nothing is cached.
     *         hiddenChannelIds are the private channels the bot is in but the user is not.
     */
    public function getForCurrentUser(): ?array
    {
        $userId = get_current_user_id();
        if ($userId <= 0) {
            return null;
        }

        $cached = SlackChannelCache::get($userId);

        return $cached ?? $this->refreshForCurrentUser();
    }

    /**
     * Fetch the list from Slack, skipping the cache.
     *
     * @return array<string, mixed>|null See getForCurrentUser().
     */
    public function refreshForCurrentUser(): ?array
    {
        $user = wp_get_current_user();
        if ($user->ID <= 0) {
            return null;
        }

        $directory = $this->build((string) $user->user_email);
        if ($directory === null) {
            // A failed request must not empty the picker, so keep the last
            // list Slack gave for this user. Membership is unknown until Slack
            // answers again (the user may have left), so private channels hide.
            $lastDirectory = SlackChannelCache::getIncludingExpired($user->ID);

            return $lastDirectory !== null ? $this->withoutPrivateChannels($lastDirectory) : null;
        }

        SlackChannelCache::set($user->ID, $directory);

        return $directory;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function build(string $email): ?array
    {
        $workspace = $this->fetchWorkspace($email);
        if ($workspace === null) {
            return null;
        }

        [$publicChannels, $privateChannels, $membership, $members] = $workspace;

        $memberChannels = [];
        $hiddenChannelIds = [];
        foreach ($privateChannels as $channel) {
            $channelId = (string) ($channel['id'] ?? '');
            if (in_array($channelId, $membership['channelIds'], true)) {
                $memberChannels[] = $channel;
            } elseif ($channelId !== '') {
                $hiddenChannelIds[] = $channelId;
            }
        }

        return [
            'channels'              => $this->channelNormalizer->buildChannelPickerEntries(
                array_merge($publicChannels, $memberChannels),
                $members
            ),
            'hiddenChannelIds'      => $hiddenChannelIds,
            'privateChannelsNotice' => $membership['notice'],
        ];
    }

    /**
     * Public and private channels the bot is in, the user's private
     * membership and the workspace members (DM targets).
     *
     * @return array{
     *     0: array<int, array<string, mixed>>,
     *     1: array<int, array<string, mixed>>,
     *     2: array{channelIds: array<int, string>, notice: string},
     *     3: array<int, array<string, mixed>>
     * }|null Null when any request failed: a partial list (e.g. without DM targets) must not be cached.
     */
    private function fetchWorkspace(string $email): ?array
    {
        $publicChannels = $this->apiClient->listConversations('public_channel');
        $privateChannels = $publicChannels !== null ? $this->apiClient->listConversations('private_channel') : null;
        $membership = $privateChannels !== null ? $this->findPrivateMembership($email) : null;
        $members = $membership !== null ? $this->apiClient->listMembers() : null;

        return $members !== null ? [$publicChannels, $privateChannels, $membership, $members] : null;
    }

    /**
     * @param array<string, mixed> $directory
     * @return array<string, mixed> The directory with its private channels moved to hiddenChannelIds.
     */
    private function withoutPrivateChannels(array $directory): array
    {
        $publicEntries = [];
        $hiddenChannelIds = is_array($directory['hiddenChannelIds'] ?? null) ? $directory['hiddenChannelIds'] : [];
        foreach (is_array($directory['channels'] ?? null) ? $directory['channels'] : [] as $channel) {
            if (!empty($channel['isPrivate'])) {
                $hiddenChannelIds[] = (string) $channel['id'];
                continue;
            }

            $publicEntries[] = $channel;
        }

        $directory['channels'] = $publicEntries;
        $directory['hiddenChannelIds'] = array_values(array_unique($hiddenChannelIds));

        return $directory;
    }

    /**
     * @return array{channelIds: array<int, string>, notice: string}|null Null when Slack could not be reached.
     */
    private function findPrivateMembership(string $email): ?array
    {
        if ($email === '') {
            return ['channelIds' => [], 'notice' => self::NOTICE_NO_SLACK_USER];
        }

        $response = $this->apiClient->lookupUserByEmail($email);
        $slackError = (string) ($response['error'] ?? '');
        if ($response === null || in_array($slackError, SlackApiClient::RETRYABLE_SLACK_ERRORS, true)) {
            return null;
        }

        $slackUserId = $this->activeSlackUserId($response);
        if ($slackUserId === '') {
            return [
                'channelIds' => [],
                'notice'     => $slackError === 'missing_scope' ? self::NOTICE_RECONNECT : self::NOTICE_NO_SLACK_USER,
            ];
        }

        $channelIds = $this->apiClient->listUserPrivateChannelIds($slackUserId);

        return $channelIds !== null ? ['channelIds' => $channelIds, 'notice' => ''] : null;
    }

    /**
     * @param array<string, mixed> $lookupResponse users.lookupByEmail response.
     */
    private function activeSlackUserId(array $lookupResponse): string
    {
        $slackUser = is_array($lookupResponse['user'] ?? null) ? $lookupResponse['user'] : [];
        if (empty($lookupResponse['ok']) || !empty($slackUser['deleted'])) {
            return '';
        }

        return (string) ($slackUser['id'] ?? '');
    }
}

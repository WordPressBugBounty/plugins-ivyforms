<?php

namespace IvyForms\Services\Slack;

use IvyForms\Common\Exceptions\InvalidArgumentException;
use IvyForms\Services\Translations\BackendStrings;

/**
 * Keeps private Slack channels from WP users who are not members of them in
 * Slack. Such a channel stays on its feed, which keeps sending to it, but the
 * user sees it without its name and cannot remove or add it.
 */
class SlackFeedChannelAccess
{
    private SlackChannelDirectory $channelDirectory;

    /**
     * @var array{
     *     hiddenChannelIds: array<int, string>,
     *     visibleChannelIds: array<int, string>,
     *     privateChannelIds: array<int, string>,
     *     available: bool
     * }|null
     */
    private ?array $access = null;

    public function __construct(SlackChannelDirectory $channelDirectory)
    {
        $this->channelDirectory = $channelDirectory;
    }

    /**
     * The feed as the current user may see it: hidden channels lose their
     * names and are marked `hidden`.
     *
     * @param array<string, mixed> $feed
     * @return array<string, mixed>
     */
    public function redactFeed(array $feed): array
    {
        $channels = is_array($feed['channels'] ?? null) ? $feed['channels'] : [];
        foreach ($channels as $index => $channel) {
            if (!is_array($channel) || !$this->isHidden($channel)) {
                continue;
            }

            $channels[$index] = [
                'id'     => (string) $channel['id'],
                'name'   => '',
                'type'   => (string) ($channel['type'] ?? 'channel'),
                'hidden' => true,
            ];

            if ($index === 0) {
                $feed['channelName'] = null;
            }
        }

        $feed['channels'] = $channels;

        return $feed;
    }

    /**
     * Keeps the stored feed's hidden channels as they are, whatever the request
     * sent for them, and refuses a new private channel the user is not in.
     *
     * @param array<string, mixed> $storedFeed The feed before the save; empty for a new feed.
     * @param array<string, mixed> $data       Sanitized feed params.
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException
     */
    public function protectHiddenChannels(array $storedFeed, array $data): array
    {
        $storedChannels = is_array($storedFeed['channels'] ?? null) ? $storedFeed['channels'] : [];
        $channels = $this->requestedChannels($storedChannels, $data);
        if ($channels === null) {
            return $data;
        }

        $keptChannels = array_values(array_filter(
            $storedChannels,
            fn ($channel): bool => is_array($channel) && $this->isHidden($channel)
        ));
        $keptChannelIds = array_column($keptChannels, 'id');

        $requestedChannels = [];
        foreach ($channels as $channel) {
            if (in_array($channel['id'], $keptChannelIds, true)) {
                continue;
            }

            $this->assertCanSave($channel, array_column($storedChannels, 'id'));
            $requestedChannels[] = $this->withPrivateMarker($channel, $storedChannels);
        }

        $data['channels'] = array_merge($keptChannels, $requestedChannels);

        return $data;
    }

    /**
     * @param array<string, mixed> $channel
     * @param array<int, string>   $storedChannelIds
     *
     * @throws InvalidArgumentException
     */
    private function assertCanSave(array $channel, array $storedChannelIds): void
    {
        if ($this->isHidden($channel)) {
            throw new InvalidArgumentException(
                BackendStrings::getSlackStrings()['slack_private_channel_not_allowed']
            );
        }

        // Without the user's channel list, a new channel may be private and
        // not theirs. Channels the feed already has keep saving.
        if (!$this->getAccess()['available'] && !in_array($channel['id'], $storedChannelIds, true)) {
            throw new InvalidArgumentException(BackendStrings::getSlackStrings()['slack_channels_unavailable']);
        }
    }

    /**
     * The channels a save ends up with, as SlackFeedFactory picks them:
     * non-empty `channels`, else the legacy `channelId`, else the stored
     * channels. Null when the save leaves the stored channels as they are.
     *
     * @param array<int, mixed>    $storedChannels
     * @param array<string, mixed> $data
     * @return array<int, array<string, mixed>>|null
     */
    private function requestedChannels(array $storedChannels, array $data): ?array
    {
        $channels = is_array($data['channels'] ?? null) ? $data['channels'] : null;
        if ($channels !== null && $channels !== []) {
            return $channels;
        }

        $legacyChannelId = (string) ($data['channelId'] ?? '');
        if ($legacyChannelId === '') {
            return $channels;
        }

        if ($channels === null && $storedChannels !== []) {
            return null;
        }

        return [['id' => $legacyChannelId, 'name' => (string) ($data['channelName'] ?? '')]];
    }

    /**
     * A private channel keeps its marker, so it is still hidden from
     * non-members after the bot leaves it. A request without the marker
     * cannot clear it.
     *
     * @param array<string, mixed> $channel
     * @param array<int, mixed>    $storedChannels
     * @return array<string, mixed>
     */
    private function withPrivateMarker(array $channel, array $storedChannels): array
    {
        $storedPrivateIds = array_column(array_filter(
            $storedChannels,
            static fn ($storedChannel): bool => is_array($storedChannel) && !empty($storedChannel['isPrivate'])
        ), 'id');

        unset($channel['isPrivate']);
        if (
            in_array($channel['id'], $this->getAccess()['privateChannelIds'], true)
            || in_array($channel['id'], $storedPrivateIds, true)
        ) {
            $channel['isPrivate'] = true;
        }

        return $channel;
    }

    /**
     * @param array<string, mixed> $channel
     */
    private function isHidden(array $channel): bool
    {
        $access = $this->getAccess();
        $channelId = (string) ($channel['id'] ?? '');
        // Before the type: a request may send a hidden channel as `im`.
        if (in_array($channelId, $access['hiddenChannelIds'], true)) {
            return true;
        }

        if (($channel['type'] ?? '') === 'im') {
            return false;
        }

        // Saved as private, but no longer among the channels the bot reports
        // (it left, or Slack is unreachable): hide unless the user still sees it.
        return !empty($channel['isPrivate']) && !in_array($channelId, $access['visibleChannelIds'], true);
    }

    /**
     * @return array{
     *     hiddenChannelIds: array<int, string>,
     *     visibleChannelIds: array<int, string>,
     *     privateChannelIds: array<int, string>,
     *     available: bool
     * }
     */
    private function getAccess(): array
    {
        if ($this->access !== null) {
            return $this->access;
        }

        $directory = $this->channelDirectory->getForCurrentUser();
        $visibleChannels = $directory['channels'] ?? [];
        $this->access = [
            'hiddenChannelIds'  => $directory['hiddenChannelIds'] ?? [],
            'visibleChannelIds' => array_column($visibleChannels, 'id'),
            'privateChannelIds' => array_column(array_filter(
                $visibleChannels,
                static fn (array $channel): bool => !empty($channel['isPrivate'])
            ), 'id'),
            // False when Slack could not be reached and nothing is cached for the user.
            'available'         => $directory !== null,
        ];

        return $this->access;
    }
}

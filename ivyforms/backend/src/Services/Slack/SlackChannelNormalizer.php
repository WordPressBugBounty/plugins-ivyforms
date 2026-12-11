<?php

namespace IvyForms\Services\Slack;

/**
 * Normalizes Slack conversations.list / users.list payloads for the channel picker.
 */
class SlackChannelNormalizer
{
    /**
     * @param array<int, array<string, mixed>>      $conversations
     * @param array<int, array<string, mixed>>|null $users
     * @return array<int, array{id: string, name: string, type: string, isPrivate?: bool}>
     */
    public function buildChannelPickerEntries(array $conversations, ?array $users): array
    {
        $channels = [];
        foreach ($conversations as $channel) {
            $normalized = $this->normalizeChannelEntry($channel);
            if ($normalized !== null) {
                $channels[] = $normalized;
            }
        }

        if (!is_array($users)) {
            return $channels;
        }

        return array_merge($channels, $this->normalizeUsersAsDirectMessages($users));
    }

    /**
     * @param array<string, mixed> $channel
     * @return array{id: string, name: string, type: string, isPrivate: bool}|null
     */
    public function normalizeChannelEntry(array $channel): ?array
    {
        $id = isset($channel['id']) ? (string) $channel['id'] : '';
        $name = isset($channel['name']) ? (string) $channel['name'] : '';
        if ($id === '' || $name === '') {
            return null;
        }

        return [
            'id'        => $id,
            'name'      => $name,
            'type'      => 'channel',
            'isPrivate' => !empty($channel['is_private']),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $users
     * @return array<int, array{id: string, name: string, type: string}>
     */
    public function normalizeUsersAsDirectMessages(array $users): array
    {
        $directMessages = [];
        foreach ($users as $user) {
            if (!$this->isSelectableDirectMessageUser($user)) {
                continue;
            }

            $userId = (string) $user['id'];
            $directMessages[] = [
                'id'   => $userId,
                'name' => $this->displayNameFromSlackUser($user, $userId),
                'type' => 'im',
            ];
        }

        return $directMessages;
    }

    /**
     * @param array<string, mixed> $user
     */
    private function isSelectableDirectMessageUser(array $user): bool
    {
        if (empty($user['id']) || !empty($user['deleted']) || !empty($user['is_bot'])) {
            return false;
        }

        // Slackbot and apps are not useful DM notification targets.
        if ((string) $user['id'] === 'USLACKBOT' || !empty($user['is_app_user'])) {
            return false;
        }

        return true;
    }

    /**
     * @param array<string, mixed> $user
     */
    private function displayNameFromSlackUser(array $user, string $fallback): string
    {
        $profile = is_array($user['profile'] ?? null) ? $user['profile'] : [];
        foreach (['display_name', 'real_name'] as $profileKey) {
            $value = (string) ($profile[$profileKey] ?? '');
            if ($value !== '') {
                return $value;
            }
        }

        $username = (string) ($user['name'] ?? '');

        return $username !== '' ? $username : $fallback;
    }
}

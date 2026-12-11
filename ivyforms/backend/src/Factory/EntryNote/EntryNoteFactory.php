<?php

namespace IvyForms\Factory\EntryNote;

use IvyForms\Entity\EntryNote\EntryNote as EntryNoteEntity;
use IvyForms\ValueObjects\EntryNote\EntryNote;

class EntryNoteFactory
{
    /**
     * @param array<string, mixed> $data
     */
    public static function create(array $data): EntryNoteEntity
    {
        $content = $data['content'] ?? [];
        if (is_string($content)) {
            $decoded = json_decode($content, true);
            $content = is_array($decoded) ? $decoded : [];
        }

        $userId = (int) ($data['userId'] ?? 0);

        return new EntryNoteEntity(new EntryNote(
            isset($data['id']) ? (int) $data['id'] : null,
            (int) ($data['entryId'] ?? 0),
            (string) ($data['type'] ?? ''),
            is_array($content) ? $content : [],
            $userId > 0 ? $userId : null,
            (string) ($data['dateCreated'] ?? '')
        ));
    }
}

<?php

namespace IvyForms\ValueObjects\EntryNote;

/**
 * Entry note value object.
 */
final class EntryNote
{
    public ?int $id;
    public int $entryId;
    /** What the note records, e.g. `notification_resent` for a system note. */
    public string $type;
    /** @var array<string, mixed> */
    public array $content;
    public ?int $userId;
    public string $dateCreated;

    /**
     * @param array<string, mixed> $content
     */
    public function __construct(
        ?int $id,
        int $entryId,
        string $type,
        array $content,
        ?int $userId,
        string $dateCreated
    ) {
        $this->id          = $id;
        $this->entryId     = $entryId;
        $this->type        = $type;
        $this->content     = $content;
        $this->userId      = $userId;
        $this->dateCreated = $dateCreated;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'entryId'     => $this->entryId,
            'type'        => $this->type,
            'content'     => $this->content,
            'userId'      => $this->userId,
            'dateCreated' => $this->dateCreated,
        ];
    }
}

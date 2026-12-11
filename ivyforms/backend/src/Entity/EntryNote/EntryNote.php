<?php

namespace IvyForms\Entity\EntryNote;

use IvyForms\ValueObjects\EntryNote\EntryNote as EntryNoteValueObject;

class EntryNote
{
    private EntryNoteValueObject $note;

    public function __construct(EntryNoteValueObject $note)
    {
        $this->note = $note;
    }

    public function getId(): ?int
    {
        return $this->note->id;
    }

    public function setId(int $id): void
    {
        $this->note->id = $id;
    }

    public function getEntryId(): int
    {
        return $this->note->entryId;
    }

    public function getType(): string
    {
        return $this->note->type;
    }

    /**
     * @return array<string, mixed>
     */
    public function getContent(): array
    {
        return $this->note->content;
    }

    public function getUserId(): ?int
    {
        return $this->note->userId;
    }

    public function getDateCreated(): string
    {
        return $this->note->dateCreated;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->note->toArray();
    }
}

<?php

namespace Hoochicken\Module\Qlcontact\Site\Helper;

class Category
{
    private int $id;
    private string $title;
    private string $description;
    /** @var Contact[] */
    private array $contacts = [];

    public function __construct(int $id, string $title, string $description)
    {
        $this->id = $id;
        $this->title = $title;
        $this->description = $description;
    }

    /**
     * Builds a category from a database row; NULL columns become ''.
     */
    public static function init(array $data): self
    {
        return new self((int) ($data['id'] ?? 0), (string) ($data['title'] ?? ''), (string) ($data['description'] ?? ''));
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    /**
     * @return Contact[]
     */
    public function getContacts(): array
    {
        return $this->contacts;
    }

    public function hasContacts(): bool
    {
        return count($this->contacts) > 0;
    }

    /**
     * @param Contact[] $contacts
     */
    public function setContacts(array $contacts): void
    {
        $this->contacts = array_values($contacts);
    }

    public function setContact(Contact $contact): void
    {
        $this->contacts[] = $contact;
    }
}

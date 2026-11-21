<?php

namespace Hoochicken\Module\Qlcontact\Site\Helper;

class Contact
{
    private int $id;
    private string $name;
    private string $email;
    private string $telephone;
    private string $mobile;
    private string $position;
    private string $misc;
    private int $catId;
    private string $image;

    public function __construct(int $id, string $name, string $email, string $mobile, string $telephone, string $position, string $misc, int $catId, string $image)
    {
        $this->id = $id;
        $this->name = $name;
        $this->email = $email;
        $this->telephone = $telephone;
        $this->mobile = $mobile;
        $this->position = $position;
        $this->misc = $misc;
        $this->catId = $catId;
        $this->setImage($image);
    }

    /**
     * Builds a contact from a database row; NULL columns (allowed in #__contact_details) become ''.
     */
    public static function init(array $data): self
    {
        return new self(
            (int) ($data['id'] ?? 0),
            (string) ($data['name'] ?? ''),
            (string) ($data['email'] ?? ''),
            (string) ($data['mobile'] ?? ''),
            (string) ($data['telephone'] ?? ''),
            (string) ($data['position'] ?? ''),
            (string) ($data['misc'] ?? ''),
            (int) ($data['catid'] ?? 0),
            (string) ($data['image'] ?? '')
        );
    }

    public function getMisc(): string
    {
        return $this->misc;
    }

    public function setMisc(string $misc): void
    {
        $this->misc = $misc;
    }

    public function hasMisc(): bool
    {
        return '' !== trim(strip_tags($this->misc));
    }

    public function getPosition(): string
    {
        return $this->position;
    }

    public function setPosition(string $position): void
    {
        $this->position = $position;
    }

    public function hasPosition(): bool
    {
        return '' !== trim($this->position);
    }

    public function getTelephone(): string
    {
        return $this->telephone;
    }

    public function setTelephone(string $telephone): void
    {
        $this->telephone = $telephone;
    }

    public function hasTelephone(): bool
    {
        return '' !== $this->getTelephoneNormalized();
    }

    public function getTelephoneNormalized(): string
    {
        return $this->normalizeTelephoneNumber($this->telephone);
    }

    public function getMobile(): string
    {
        return $this->mobile;
    }

    public function setMobile(string $mobile): void
    {
        $this->mobile = $mobile;
    }

    public function hasMobile(): bool
    {
        return '' !== $this->getMobileNormalized();
    }

    public function getMobileNormalized(): string
    {
        return $this->normalizeTelephoneNumber($this->mobile);
    }

    public function normalizeTelephoneNumber(string $phone): string
    {
        return (string) preg_replace('/[^\d+]/', '', $phone);
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function hasEmail(): bool
    {
        return '' !== trim($this->email);
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getCatId(): int
    {
        return $this->catId;
    }

    public function setCatId(int $catId): void
    {
        $this->catId = $catId;
    }

    /**
     * Image path relative to the site root, without Joomla's "#joomlaImage://..." suffix.
     */
    public function getImage(): string
    {
        return $this->image;
    }

    public function hasImage(): bool
    {
        return '' !== $this->image;
    }

    /**
     * Image URL usable in src="", independent of the current page's URL depth.
     */
    public function getImageUrl(string $rootUrl = ''): string
    {
        if (!$this->hasImage() || preg_match('#^(https?:)?//#i', $this->image)) {
            return $this->image;
        }
        return rtrim($rootUrl, '/') . '/' . ltrim($this->image, '/');
    }

    public function existsImage(string $basePath = ''): bool
    {
        if (!$this->hasImage()) {
            return false;
        }
        $imagePath = rtrim($basePath, '/') . '/' . ltrim(rawurldecode($this->image), '/');
        return is_file($imagePath);
    }

    public function setImage(string $image): void
    {
        $this->image = explode('#', trim($image))[0];
    }
}

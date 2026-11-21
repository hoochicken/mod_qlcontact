<?php

/**
 * @package        mod_qlcontact
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcontact\Tests\Unit\Helper;

use Hoochicken\Module\Qlcontact\Site\Helper\Contact;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Contact::class)]
final class ContactTest extends TestCase
{
    public static function row(array $override = []): array
    {
        return array_merge([
            'id' => '7',
            'catid' => '3',
            'name' => 'Jane Doe',
            'position' => 'Pastor',
            'mobile' => '+49 (0)170 / 123 45',
            'telephone' => '07621 98-76',
            'email' => 'jane@example.org',
            'misc' => '<p>Office hours</p>',
            'image' => 'images/team/jane.jpg#joomlaImage://local-images/team/jane.jpg?width=200&height=200',
        ], $override);
    }

    public function testInitMapsDatabaseRow(): void
    {
        $contact = Contact::init(self::row());

        $this->assertSame(7, $contact->getId());
        $this->assertSame(3, $contact->getCatId());
        $this->assertSame('Jane Doe', $contact->getName());
        $this->assertSame('Pastor', $contact->getPosition());
        $this->assertSame('+49 (0)170 / 123 45', $contact->getMobile());
        $this->assertSame('07621 98-76', $contact->getTelephone());
        $this->assertSame('jane@example.org', $contact->getEmail());
        $this->assertSame('<p>Office hours</p>', $contact->getMisc());
        $this->assertSame('images/team/jane.jpg', $contact->getImage());
    }

    public function testInitAcceptsNullColumns(): void
    {
        // #__contact_details allows NULL for most columns; this used to throw a TypeError
        $contact = Contact::init(self::row([
            'position' => null, 'mobile' => null, 'telephone' => null,
            'email' => null, 'misc' => null, 'image' => null,
        ]));

        $this->assertSame('', $contact->getPosition());
        $this->assertSame('', $contact->getMobile());
        $this->assertSame('', $contact->getTelephone());
        $this->assertSame('', $contact->getEmail());
        $this->assertSame('', $contact->getMisc());
        $this->assertSame('', $contact->getImage());
        $this->assertFalse($contact->hasPosition());
        $this->assertFalse($contact->hasMobile());
        $this->assertFalse($contact->hasTelephone());
        $this->assertFalse($contact->hasEmail());
        $this->assertFalse($contact->hasMisc());
        $this->assertFalse($contact->hasImage());
    }

    public function testInitAcceptsMissingColumns(): void
    {
        $contact = Contact::init(['id' => 1]);

        $this->assertSame(1, $contact->getId());
        $this->assertSame(0, $contact->getCatId());
        $this->assertSame('', $contact->getName());
    }

    /** @return array<string, array{string, string}> */
    public static function phoneNumbers(): array
    {
        return [
            'international' => ['+49 (0)170 / 123 45', '+49017012345'],
            'dashes' => ['07621 98-76', '076219876'],
            'empty' => ['', ''],
            'text only' => ['n/a', ''],
        ];
    }

    #[DataProvider('phoneNumbers')]
    public function testNormalizeTelephoneNumber(string $input, string $expected): void
    {
        $contact = Contact::init(self::row(['telephone' => $input, 'mobile' => $input]));

        $this->assertSame($expected, $contact->getTelephoneNormalized());
        $this->assertSame($expected, $contact->getMobileNormalized());
        $this->assertSame('' !== $expected, $contact->hasTelephone());
        $this->assertSame('' !== $expected, $contact->hasMobile());
    }

    public function testHasEmailReturnsBool(): void
    {
        $this->assertTrue(Contact::init(self::row())->hasEmail());
        $this->assertFalse(Contact::init(self::row(['email' => '   ']))->hasEmail());
    }

    public function testHasMiscIgnoresEmptyEditorMarkup(): void
    {
        $this->assertTrue(Contact::init(self::row())->hasMisc());
        $this->assertFalse(Contact::init(self::row(['misc' => '<p> </p>']))->hasMisc());
    }

    public function testSetImageStripsJoomlaImageSuffix(): void
    {
        $contact = Contact::init(self::row());
        $contact->setImage('  images/a.png#joomlaImage://x  ');
        $this->assertSame('images/a.png', $contact->getImage());

        $contact->setImage('images/b.png');
        $this->assertSame('images/b.png', $contact->getImage());
    }

    public function testGetImageUrlIsRootRelative(): void
    {
        $contact = Contact::init(self::row());

        // relative "images/..." would break on nested SEF urls like /team/board
        $this->assertSame('/images/team/jane.jpg', $contact->getImageUrl(''));
        $this->assertSame('/subdir/images/team/jane.jpg', $contact->getImageUrl('/subdir'));
        $this->assertSame('/subdir/images/team/jane.jpg', $contact->getImageUrl('/subdir/'));
    }

    public function testGetImageUrlKeepsExternalUrls(): void
    {
        $contact = Contact::init(self::row(['image' => 'https://cdn.example.org/a.jpg']));
        $this->assertSame('https://cdn.example.org/a.jpg', $contact->getImageUrl('/subdir'));

        $contact = Contact::init(self::row(['image' => '']));
        $this->assertSame('', $contact->getImageUrl('/subdir'));
    }

    public function testExistsImage(): void
    {
        $base = sys_get_temp_dir() . '/qlcontact_' . uniqid();
        mkdir($base . '/images/my team', 0777, true);
        touch($base . '/images/my team/jane.jpg');

        try {
            $this->assertTrue(Contact::init(self::row(['image' => 'images/my team/jane.jpg#joomlaImage://x']))->existsImage($base));
            $this->assertTrue(Contact::init(self::row(['image' => 'images/my%20team/jane.jpg']))->existsImage($base . '/'));
            $this->assertFalse(Contact::init(self::row(['image' => 'images/missing.jpg']))->existsImage($base));
            $this->assertFalse(Contact::init(self::row(['image' => 'images/my team']))->existsImage($base), 'directory is no image');
            $this->assertFalse(Contact::init(self::row(['image' => '']))->existsImage($base), 'empty image must not match the base dir');
        } finally {
            unlink($base . '/images/my team/jane.jpg');
            rmdir($base . '/images/my team');
            rmdir($base . '/images');
            rmdir($base);
        }
    }

    public function testSetters(): void
    {
        $contact = Contact::init(self::row());
        $contact->setId(9);
        $contact->setCatId(4);
        $contact->setName('John');
        $contact->setEmail('john@example.org');
        $contact->setTelephone('1');
        $contact->setMobile('2');
        $contact->setPosition('Deacon');
        $contact->setMisc('x');

        $this->assertSame(9, $contact->getId());
        $this->assertSame(4, $contact->getCatId());
        $this->assertSame('John', $contact->getName());
        $this->assertSame('john@example.org', $contact->getEmail());
        $this->assertSame('1', $contact->getTelephone());
        $this->assertSame('2', $contact->getMobile());
        $this->assertSame('Deacon', $contact->getPosition());
        $this->assertSame('x', $contact->getMisc());
    }
}

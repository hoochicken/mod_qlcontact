<?php

/**
 * @package        mod_qlcontact
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcontact\Tests\Unit\Helper;

use Hoochicken\Module\Qlcontact\Site\Helper\Category;
use Hoochicken\Module\Qlcontact\Site\Helper\Contact;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Category::class)]
#[UsesClass(Contact::class)]
final class CategoryTest extends TestCase
{
    public function testInitMapsDatabaseRow(): void
    {
        $category = Category::init(['id' => '12', 'title' => 'Board', 'description' => '<p>desc</p>']);

        $this->assertSame(12, $category->getId());
        $this->assertSame('Board', $category->getTitle());
        $this->assertSame('<p>desc</p>', $category->getDescription());
        $this->assertSame([], $category->getContacts());
        $this->assertFalse($category->hasContacts());
    }

    public function testInitAcceptsNullDescription(): void
    {
        $category = Category::init(['id' => 1, 'title' => 'Board', 'description' => null]);

        $this->assertSame('', $category->getDescription());
    }

    public function testSetContactsReindexes(): void
    {
        $a = Contact::init(ContactTest::row(['id' => 1]));
        $b = Contact::init(ContactTest::row(['id' => 2]));
        $category = new Category(1, 'x', '');

        // array_filter() keeps keys, e.g. [3 => $a, 7 => $b]
        $category->setContacts([3 => $a, 7 => $b]);
        $this->assertSame([$a, $b], $category->getContacts());
        $this->assertTrue($category->hasContacts());

        $c = Contact::init(ContactTest::row(['id' => 3]));
        $category->setContact($c);
        $this->assertSame([$a, $b, $c], $category->getContacts());
    }

    public function testSetters(): void
    {
        $category = new Category(1, 'a', 'b');
        $category->setId(2);
        $category->setTitle('c');
        $category->setDescription('d');

        $this->assertSame(2, $category->getId());
        $this->assertSame('c', $category->getTitle());
        $this->assertSame('d', $category->getDescription());
    }
}

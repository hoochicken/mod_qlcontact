<?php

/**
 * @package        mod_qlcontact
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcontact\Tests\Unit\Helper;

use Hoochicken\Module\Qlcontact\Site\Helper\Category;
use Hoochicken\Module\Qlcontact\Site\Helper\Contact;
use Hoochicken\Module\Qlcontact\Site\Helper\DataLoader;
use Hoochicken\Module\Qlcontact\Site\Helper\Database;
use Hoochicken\Module\Qlcontact\Site\Helper\ParametersBasic;
use Hoochicken\Module\Qlcontact\Site\Helper\ParametersCustom;
use Joomla\Registry\Registry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DataLoader::class)]
#[UsesClass(Category::class)]
#[UsesClass(Contact::class)]
#[UsesClass(Database::class)]
#[UsesClass(ParametersBasic::class)]
#[UsesClass(ParametersCustom::class)]
final class DataLoaderTest extends TestCase
{
    private static function params(array $params): ParametersCustom
    {
        return new ParametersCustom(new Registry($params), new \stdClass());
    }

    public function testSingleContact(): void
    {
        $contact = Contact::init(ContactTest::row());
        $database = $this->createMock(Database::class);
        $database->expects($this->once())->method('getContactById')->with(7)->willReturn($contact);
        $database->expects($this->never())->method('getCategoryById');
        $database->expects($this->never())->method('getSubcategories');

        $data = (new DataLoader($database))->load(self::params(['display_type' => 'single', 'single' => '7']));

        $this->assertSame(['contact' => $contact, 'category' => null, 'subcategories' => []], $data);
    }

    public function testCategoryWithContacts(): void
    {
        $category = new Category(3, 'Board', '');
        $contact = Contact::init(ContactTest::row());
        $database = $this->createMock(Database::class);
        $database->method('getCategoryById')->with(3)->willReturn($category);
        $database->expects($this->once())->method('getContactsByCategoryId')->with([3])->willReturn([$contact]);

        $data = (new DataLoader($database))->load(self::params(['display_type' => 'category', 'category' => 3]));

        $this->assertSame($category, $data['category']);
        $this->assertSame([$contact], $category->getContacts());
        $this->assertNull($data['contact']);
        $this->assertSame([], $data['subcategories']);
    }

    public function testMissingCategoryDoesNotCrash(): void
    {
        // unpublished / deleted / not yet chosen category used to fatal with "getId() on null"
        $database = $this->createMock(Database::class);
        $database->method('getCategoryById')->willReturn(null);
        $database->expects($this->never())->method('getContactsByCategoryId');

        $data = (new DataLoader($database))->load(self::params(['display_type' => 'category', 'category' => 99]));

        $this->assertNull($data['category']);
    }

    public function testSubcategories(): void
    {
        $a = new Category(5, 'A', '');
        $b = new Category(6, 'B', '');
        $contacts = [Contact::init(ContactTest::row(['catid' => 6]))];
        $database = $this->createMock(Database::class);
        $database->method('getSubcategories')->with(2)->willReturn([$a, $b]);
        $database->expects($this->once())->method('getContactsByCategoryId')->with([5, 6])->willReturn($contacts);
        $database->expects($this->once())->method('mapContactsToCategories')->with([$a, $b], $contacts)->willReturn([$a, $b]);

        $data = (new DataLoader($database))->load(self::params(['display_type' => 'subcategories', 'parent_category' => 2]));

        $this->assertSame([$a, $b], $data['subcategories']);
        $this->assertNull($data['category']);
        $this->assertNull($data['contact']);
    }

    public function testNoSubcategoriesRunsNoContactQuery(): void
    {
        $database = $this->createMock(Database::class);
        $database->method('getSubcategories')->willReturn([]);
        $database->expects($this->never())->method('getContactsByCategoryId');

        $data = (new DataLoader($database))->load(self::params(['display_type' => 'subcategories', 'parent_category' => 2]));

        $this->assertSame([], $data['subcategories']);
    }
}

<?php

/**
 * @package        mod_qlcontact
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcontact\Tests\Unit\Helper;

use Hoochicken\Module\Qlcontact\Site\Helper\Category;
use Hoochicken\Module\Qlcontact\Site\Helper\Contact;
use Hoochicken\Module\Qlcontact\Site\Helper\Database;
use Hoochicken\Module\Qlcontact\Site\Helper\MessageCollection;
use Hoochicken\Module\Qlcontact\Site\Helper\MessageItem;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\Mysqli\MysqliQuery;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Database::class)]
#[UsesClass(Category::class)]
#[UsesClass(Contact::class)]
#[UsesClass(MessageCollection::class)]
#[UsesClass(MessageItem::class)]
final class DatabaseTest extends TestCase
{
    /** SQL strings passed to setQuery() */
    private array $queries = [];

    private function database(mixed $assoc = null, mixed $assocList = []): Database
    {
        $db = $this->createStub(DatabaseInterface::class);
        $db->method('getQuery')->willReturnCallback(fn() => new MysqliQuery());
        $db->method('setQuery')->willReturnCallback(function ($query) use (&$db) {
            $this->queries[] = preg_replace('/\s+/', ' ', trim((string) $query));
            return $db;
        });
        $db->method('loadAssoc')->willReturn($assoc);
        $db->method('loadAssocList')->willReturn($assocList);

        return new Database($db, new MessageCollection());
    }

    public function testGetCategoryById(): void
    {
        $database = $this->database(['id' => '4', 'title' => 'Board', 'description' => null]);

        $category = $database->getCategoryById(4);

        $this->assertInstanceOf(Category::class, $category);
        $this->assertSame(4, $category->getId());
        $this->assertSame('Board', $category->getTitle());
        $this->assertStringContainsString('FROM #__categories', $this->queries[0]);
        $this->assertStringContainsString('id = 4', $this->queries[0]);
        $this->assertStringContainsString('published = 1', $this->queries[0]);
        $this->assertCount(1, $database->getSqls());
        $this->assertSame($this->queries[0], preg_replace('/\s+/', ' ', trim($database->getSqls()[0]->getMessage())));
    }

    public function testGetCategoryByIdReturnsNullWhenNotFound(): void
    {
        $this->assertNull($this->database(null)->getCategoryById(4));
    }

    public function testGetCategoryByIdSkipsQueryWithoutId(): void
    {
        $this->assertNull($this->database(['id' => 1, 'title' => 'x', 'description' => ''])->getCategoryById(0));
        $this->assertSame([], $this->queries);
    }

    public function testGetSubcategories(): void
    {
        $database = $this->database(null, [
            ['id' => '5', 'title' => 'A', 'description' => ''],
            ['id' => '6', 'title' => 'B', 'description' => ''],
        ]);

        $categories = $database->getSubcategories(2);

        $this->assertSame([5, 6], array_map(fn(Category $c) => $c->getId(), $categories));
        $this->assertStringContainsString('parent_id = 2', $this->queries[0]);
        $this->assertStringContainsString('ORDER BY lft ASC', $this->queries[0]);
    }

    public function testGetSubcategoriesHandlesNullResult(): void
    {
        $this->assertSame([], $this->database(null, null)->getSubcategories(2));
        $this->assertSame([], $this->database()->getSubcategories(0));
    }

    public function testGetContactsByCategoryId(): void
    {
        $database = $this->database(null, [ContactTest::row(['id' => 1]), ContactTest::row(['id' => 2])]);

        $contacts = $database->getContactsByCategoryId([3, '4', 3, 0]);

        $this->assertSame([1, 2], array_map(fn(Contact $c) => $c->getId(), $contacts));
        $this->assertStringContainsString('FROM #__contact_details', $this->queries[0]);
        $this->assertStringContainsString('catid IN(3,4)', $this->queries[0]);
        $this->assertStringContainsString('con_position AS position', $this->queries[0]);
        $this->assertStringContainsString('email_to AS email', $this->queries[0]);
        $this->assertStringContainsString('ORDER BY ordering ASC', $this->queries[0]);
    }

    public function testGetContactsByCategoryIdWithoutCategoriesRunsNoQuery(): void
    {
        $database = $this->database();
        $this->assertSame([], $database->getContactsByCategoryId([]));
        $this->assertSame([], $database->getContactsByCategoryId([0]));
        $this->assertSame([], $this->queries);
    }

    public function testGetContactById(): void
    {
        $contact = $this->database(ContactTest::row(['id' => '11']))->getContactById(11);

        $this->assertSame(11, $contact->getId());
        $this->assertStringContainsString('id = 11', $this->queries[0]);
        $this->assertNull($this->database(null)->getContactById(11));
        $this->assertNull($this->database(ContactTest::row())->getContactById(0));
    }

    public function testMapContactsToCategories(): void
    {
        $a = new Category(1, 'A', '');
        $b = new Category(2, 'B', '');
        $c = new Category(3, 'C', '');
        $c1 = Contact::init(ContactTest::row(['id' => 10, 'catid' => 1]));
        $c2 = Contact::init(ContactTest::row(['id' => 11, 'catid' => 2]));
        $c3 = Contact::init(ContactTest::row(['id' => 12, 'catid' => 1]));

        $result = $this->database()->mapContactsToCategories([$a, $b, $c], [$c1, $c2, $c3]);

        $this->assertSame([$a, $b, $c], $result);
        $this->assertSame([$c1, $c3], $a->getContacts());
        $this->assertSame([$c2], $b->getContacts());
        $this->assertSame([], $c->getContacts());
    }
}

<?php

/**
 * @package        mod_qlcontact
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Hoochicken\Module\Qlcontact\Tests\Unit\Helper;

use Hoochicken\Module\Qlcontact\Site\Helper\MessageCollection;
use Hoochicken\Module\Qlcontact\Site\Helper\MessageItem;
use Hoochicken\Module\Qlcontact\Site\Helper\ParametersBasic;
use Hoochicken\Module\Qlcontact\Site\Helper\ParametersCustom;
use Joomla\Registry\Registry;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ParametersBasic::class)]
#[CoversClass(ParametersCustom::class)]
#[CoversClass(MessageCollection::class)]
#[CoversClass(MessageItem::class)]
final class ParametersTest extends TestCase
{
    private static function params(array $params, array $module = []): ParametersCustom
    {
        return new ParametersCustom(new Registry($params), (object) $module);
    }

    /** @return array<string, array{string, bool, bool, bool}> */
    public static function displayTypes(): array
    {
        return [
            'single' => ['single', true, false, false],
            'category' => ['category', false, true, false],
            'subcategories' => ['subcategories', false, false, true],
            'unknown' => ['foo', false, false, false],
        ];
    }

    #[DataProvider('displayTypes')]
    public function testDisplayType(string $type, bool $contact, bool $category, bool $subcategories): void
    {
        $params = self::params(['display_type' => $type]);

        $this->assertSame($contact, $params->isDisplayTypeContact());
        $this->assertSame($category, $params->isDisplayTypeCategory());
        $this->assertSame($subcategories, $params->isDisplayTypeSubcategories());
    }

    public function testDisplayTypeDefaultsToCategory(): void
    {
        $this->assertTrue(self::params([])->isDisplayTypeCategory());
    }

    public function testIdsAreCastToInt(): void
    {
        $params = self::params(['single' => '5', 'category' => '8', 'parent_category' => '9']);

        $this->assertSame(5, $params->getContact());
        $this->assertSame(8, $params->getCategory());
        $this->assertSame(9, $params->getParentCategory());

        $empty = self::params(['single' => '', 'category' => '']);
        $this->assertSame(0, $empty->getContact());
        $this->assertSame(0, $empty->getCategory());
        $this->assertSame(0, $empty->getParentCategory());
    }

    public function testItemClasses(): void
    {
        $this->assertSame('col-md-4', self::params([])->getContactItemClass('col-md-4'));
        $this->assertSame('col-md-12', self::params([])->getCategoryItemClass('col-md-12'));

        $params = self::params(['contact_item_class' => 'a', 'category_item_class' => 'b']);
        $this->assertSame('a', $params->getContactItemClass('x'));
        $this->assertSame('b', $params->getCategoryItemClass('x'));
    }

    public function testDisplayFlagsOnlyApplyToTheirDisplayType(): void
    {
        $flags = [
            'category_display_title' => 1, 'category_display_contacts' => 1,
            'subcategories_display_title' => 1, 'subcategories_display_contacts' => 1,
        ];

        $category = self::params(['display_type' => 'category'] + $flags);
        $this->assertTrue($category->isCategoryAndDisplayTitle());
        $this->assertTrue($category->isCategoryAndDisplayContacts());
        $this->assertFalse($category->isSubcategoriesAndDisplayTitle());
        $this->assertFalse($category->isSubcategoriesAndDisplayContacts());

        $sub = self::params(['display_type' => 'subcategories'] + $flags);
        $this->assertFalse($sub->isCategoryAndDisplayTitle());
        $this->assertFalse($sub->isCategoryAndDisplayContacts());
        $this->assertTrue($sub->isSubcategoriesAndDisplayTitle());
        $this->assertTrue($sub->isSubcategoriesAndDisplayContacts());

        $off = self::params(['display_type' => 'category', 'category_display_title' => '0']);
        $this->assertFalse($off->isCategoryAndDisplayTitle());
        $this->assertFalse($off->isCategoryAndDisplayContacts());
    }

    public function testBasicParameters(): void
    {
        $params = self::params(
            ['debug' => '1', 'header_tag' => 'h2', 'module_tag' => 'section', 'moduleclass_sfx' => ' a"b', 'layout' => '_:default'],
            ['title' => 'Team', 'showtitle' => 1]
        );

        $this->assertTrue($params->isDebug());
        $this->assertTrue($params->displayTitle());
        $this->assertSame('Team', $params->getTitle());
        $this->assertSame('h2', $params->getTitleTag());
        $this->assertSame('section', $params->getModuleTag());
        $this->assertSame(' a&quot;b', $params->getModuleClassSuffix());
        $this->assertSame(' a"b', $params->getModuleClassSuffix(false));
        $this->assertSame('_:default', $params->getLayout());
        $this->assertSame('default message', $params->getMessage());

        $defaults = self::params([]);
        $this->assertFalse($defaults->isDebug());
        $this->assertFalse($defaults->displayTitle());
        $this->assertSame('h3', $defaults->getTitleTag());
        $this->assertSame('div', $defaults->getModuleTag());
        $this->assertSame('default', $defaults->getLayout());
    }

    public function testErrors(): void
    {
        $params = self::params([]);
        $this->assertFalse($params->existsErrors());

        $errors = new MessageCollection();
        $params->setErrors($errors);
        $this->assertFalse($params->existsErrors());

        $errors->add(new MessageItem('broken', 'error'));
        $this->assertTrue($params->existsErrors());
        $this->assertSame('broken', $params->getErrors()->get()[0]->getMessage());
        $this->assertSame('error', $params->getErrors()->get()[0]->getType());
    }
}

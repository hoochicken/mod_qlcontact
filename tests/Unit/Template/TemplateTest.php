<?php

/**
 * @package        mod_qlcontact
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Renders the sub layouts (contact, category, subcategories) with real helper objects.
 * default.php is not rendered here as it needs the web asset manager of a running application.
 */

namespace Hoochicken\Module\Qlcontact\Tests\Unit\Template;

use Hoochicken\Module\Qlcontact\Site\Helper\Category;
use Hoochicken\Module\Qlcontact\Site\Helper\Contact;
use Hoochicken\Module\Qlcontact\Site\Helper\ParametersBasic;
use Hoochicken\Module\Qlcontact\Site\Helper\ParametersCustom;
use Hoochicken\Module\Qlcontact\Tests\Unit\Helper\ContactTest;
use Joomla\Registry\Registry;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class TemplateTest extends TestCase
{
    private const TMPL = __DIR__ . '/../../../tmpl';

    private static function render(string $layout, array $vars, array $params = []): string
    {
        $parametersCustom = new ParametersCustom(new Registry($params), new \stdClass());
        $vars += [
            'parametersBasic' => new ParametersBasic(new Registry($params), new \stdClass()),
            'parametersCustom' => $parametersCustom,
            'BASE_PATH' => sys_get_temp_dir() . '/qlcontact_nonexistent',
            'ROOT_URL' => '',
        ];

        $render = static function (string $__file, array $__vars): string {
            extract($__vars);
            ob_start();
            require $__file;
            return (string) ob_get_clean();
        };

        return $render(self::TMPL . "/$layout.php", $vars);
    }

    public function testContactCard(): void
    {
        $html = self::render('contact', ['contact' => Contact::init(ContactTest::row())]);

        $this->assertStringContainsString('<h2>Jane Doe </h2>', $html);
        $this->assertStringContainsString('Pastor', $html);
        $this->assertStringContainsString('href="mailto:jane@example.org"', $html);
        $this->assertStringContainsString('href="tel:076219876">07621 98-76</a>', $html);
        $this->assertStringContainsString('href="tel:+49017012345"', $html);
        $this->assertStringContainsString('<p>Office hours</p>', $html);
        $this->assertStringContainsString('col-md-4', $html);
        $this->assertStringNotContainsString('<img', $html, 'image file does not exist');
    }

    public function testContactCardHidesEmptyFields(): void
    {
        $contact = Contact::init(ContactTest::row([
            'position' => null, 'mobile' => '', 'telephone' => null, 'email' => '', 'misc' => null, 'image' => null,
        ]));

        $html = self::render('contact', ['contact' => $contact]);

        $this->assertStringContainsString('Jane Doe', $html);
        $this->assertStringNotContainsString('tel:', $html);
        $this->assertStringNotContainsString('mailto:', $html);
        $this->assertStringNotContainsString('class="position"', $html);
        $this->assertStringNotContainsString('class="misc"', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    public function testContactCardEscapesPlainTextFields(): void
    {
        $contact = Contact::init(ContactTest::row(['name' => 'Tom & "Jerry" <b>', 'position' => '<script>x</script>']));

        $html = self::render('contact', ['contact' => $contact], ['contact_item_class' => '"><x']);

        $this->assertStringContainsString('Tom &amp; &quot;Jerry&quot; &lt;b&gt;', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('"><x', $html);
    }

    public function testContactImageUsesRootRelativeUrl(): void
    {
        $base = sys_get_temp_dir() . '/qlcontact_' . uniqid();
        mkdir($base . '/images', 0777, true);
        touch($base . '/images/jane.jpg');

        try {
            $contact = Contact::init(ContactTest::row(['image' => 'images/jane.jpg#joomlaImage://local-images/jane.jpg']));
            $html = self::render('contact', ['contact' => $contact, 'BASE_PATH' => $base, 'ROOT_URL' => '/site']);

            $this->assertStringContainsString('<img src="/site/images/jane.jpg" title="Jane Doe" alt="Jane Doe"/>', $html);
        } finally {
            unlink($base . '/images/jane.jpg');
            rmdir($base . '/images');
            rmdir($base);
        }
    }

    public function testContactDebugShowsId(): void
    {
        $html = self::render('contact', ['contact' => Contact::init(ContactTest::row())], ['debug' => 1]);

        $this->assertStringContainsString('Jane Doe (7)', $html);
    }

    public function testNoContactRendersNothing(): void
    {
        $this->assertSame('', trim(self::render('contact', ['contact' => null])));
    }

    public function testCategoryWithTitleAndContacts(): void
    {
        $category = new Category(3, 'Board & Co', '<p>The board</p>');
        $category->setContacts([Contact::init(ContactTest::row()), Contact::init(ContactTest::row(['id' => 8, 'name' => 'John Roe']))]);

        $html = self::render('category', ['category' => $category], [
            'display_type' => 'category', 'category_display_title' => 1, 'category_display_contacts' => 1,
        ]);

        $this->assertStringContainsString('<h3>Board &amp; Co </h3>', $html);
        $this->assertStringContainsString('<p>The board</p>', $html);
        $this->assertStringContainsString('Jane Doe', $html);
        $this->assertStringContainsString('John Roe', $html);
        $this->assertSame(2, substr_count($html, 'contact-card'));
    }

    public function testCategoryWithoutFlagsShowsNeitherTitleNorContacts(): void
    {
        $category = new Category(3, 'Board', '');
        $category->setContacts([Contact::init(ContactTest::row())]);

        $html = self::render('category', ['category' => $category], ['display_type' => 'category']);

        $this->assertStringContainsString('qlcontact category', $html);
        $this->assertStringNotContainsString('<h3>', $html);
        $this->assertStringNotContainsString('contact-card', $html);
    }

    public function testMissingCategoryRendersNothing(): void
    {
        $this->assertSame('', trim(self::render('category', ['category' => null], ['display_type' => 'category'])));
    }

    public function testSubcategories(): void
    {
        $a = new Category(5, 'Alpha', '');
        $a->setContacts([Contact::init(ContactTest::row(['catid' => 5]))]);
        $b = new Category(6, 'Beta', '');

        $html = self::render('subcategories', ['subcategories' => [$a, $b]], [
            'display_type' => 'subcategories', 'subcategories_display_title' => 1, 'subcategories_display_contacts' => 1,
        ]);

        $this->assertStringContainsString('<div class="categories">', $html);
        $this->assertStringContainsString('<h3>Alpha </h3>', $html);
        $this->assertStringContainsString('<h3>Beta </h3>', $html);
        $this->assertSame(1, substr_count($html, 'contact-card'));
        $this->assertLessThan(strpos($html, 'Beta'), strpos($html, 'Jane Doe'));
    }

    public function testNoSubcategoriesRendersNothing(): void
    {
        $this->assertSame('', trim(self::render('subcategories', ['subcategories' => []])));
    }
}

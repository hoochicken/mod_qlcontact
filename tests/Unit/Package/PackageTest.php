<?php

/**
 * @package        mod_qlcontact
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Consistency checks between manifest, code, language files and media,
 * i.e. the things that break silently on install or update.
 */

namespace Hoochicken\Module\Qlcontact\Tests\Unit\Package;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class PackageTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';

    private static function manifest(): \SimpleXMLElement
    {
        $xml = simplexml_load_file(self::ROOT . '/mod_qlcontact.xml');
        self::assertInstanceOf(\SimpleXMLElement::class, $xml, 'mod_qlcontact.xml is not valid XML');

        return $xml;
    }

    /** @return array<string, string> */
    private static function ini(string $file): array
    {
        $strings = parse_ini_file(self::ROOT . "/language/en-GB/$file", false, INI_SCANNER_RAW);
        self::assertIsArray($strings, "$file is not a valid ini file");

        return $strings;
    }

    public function testManifestIsASiteModuleWithServiceProvider(): void
    {
        $xml = self::manifest();

        $this->assertSame('module', (string) $xml['type']);
        $this->assertSame('site', (string) $xml['client']);
        $this->assertSame('upgrade', (string) $xml['method']);
        $this->assertSame('Hoochicken\Module\Qlcontact', (string) $xml->namespace);
        $this->assertSame('src', (string) $xml->namespace['path']);
        $this->assertSame('services', (string) $xml->xpath('//files/folder[@module="mod_qlcontact"]')[0]);
        $this->assertFileExists(self::ROOT . '/services/provider.php');
        $this->assertFileExists(self::ROOT . '/src/Dispatcher/Dispatcher.php');
    }

    public function testServiceProviderNamespacesMatchManifest(): void
    {
        $provider = file_get_contents(self::ROOT . '/services/provider.php');
        $namespace = str_replace('\\', '\\\\', (string) self::manifest()->namespace);

        $this->assertStringContainsString("new ModuleDispatcherFactory('\\\\$namespace')", $provider);
        $this->assertStringContainsString("new HelperFactory('\\\\$namespace\\\\Site\\\\Helper')", $provider);
    }

    public function testFilesAndFoldersListedInManifestExist(): void
    {
        $xml = self::manifest();
        $entries = [];
        foreach ($xml->files->children() as $node) {
            $entries[] = (string) $node;
        }

        $this->assertSame(array_unique($entries), $entries, 'duplicate entries in <files>');
        foreach ($entries as $entry) {
            $this->assertFileExists(self::ROOT . '/' . $entry);
        }
        foreach ($xml->languages->language as $language) {
            $this->assertFileExists(self::ROOT . '/' . $language);
        }
    }

    public function testMediaIsInstalledWhereTheLayoutLoadsIt(): void
    {
        $media = self::manifest()->media;
        $this->assertSame('mod_qlcontact', (string) $media['destination']);

        $source = self::ROOT . '/' . $media['folder'];
        $this->assertDirectoryExists($source, 'media source folder of the manifest');

        $installed = [];
        foreach ($media->children() as $node) {
            $path = $source . '/' . $node;
            $node->getName() === 'folder' ? $this->assertDirectoryExists($path) : $this->assertFileExists($path);
            $installed[] = (string) $node;
        }

        // registerAndUseStyle(..., 'mod_qlcontact/styles.css') resolves to media/mod_qlcontact/css/styles.css
        $this->assertStringContainsString("'mod_qlcontact/styles.css'", file_get_contents(self::ROOT . '/tmpl/default.php'));
        $this->assertContains('css', $installed);
        $this->assertFileExists($source . '/css/styles.css');
    }

    public function testWebAssetFileMatchesMedia(): void
    {
        $assets = json_decode(file_get_contents(self::ROOT . '/assets/joomla.asset.json'), true, 512, JSON_THROW_ON_ERROR);
        $folders = ['script' => 'js', 'style' => 'css'];

        foreach ($assets['assets'] as $asset) {
            [$extension, $file] = explode('/', $asset['uri'], 2);
            $this->assertSame('mod_qlcontact', $extension);
            $this->assertFileExists(self::ROOT . "/assets/{$folders[$asset['type']]}/$file", $asset['name']);
        }
    }

    public function testAllManifestLanguageKeysAreTranslated(): void
    {
        $xml = file_get_contents(self::ROOT . '/mod_qlcontact.xml');
        preg_match_all('/\bMOD_QLCONTACT_[A-Z0-9_]+/', $xml, $matches);
        $strings = self::ini('mod_qlcontact.ini') + self::ini('mod_qlcontact.sys.ini');

        $missing = array_diff(array_unique($matches[0]), array_keys($strings));
        $this->assertSame([], array_values($missing), 'language keys used in the manifest but not translated');
    }

    public function testSysIniHasNameAndDescription(): void
    {
        $sys = self::ini('mod_qlcontact.sys.ini');

        $this->assertArrayHasKey('MOD_QLCONTACT_TITLE', $sys);
        $this->assertArrayHasKey('MOD_QLCONTACT_XML_DESCRIPTION', $sys);
    }

    public function testDisplayTypeOptionsMatchParameterChecks(): void
    {
        $options = array_map('strval', self::manifest()->xpath('//field[@name="display_type"]/option/@value'));
        $code = file_get_contents(self::ROOT . '/src/Helper/ParametersCustom.php');

        foreach (array_filter($options) as $option) {
            $this->assertStringContainsString("'$option' === \$this->getDisplayType()", $code);
        }
    }

    /** @return iterable<string, array{string}> */
    public static function phpFiles(): iterable
    {
        $root = realpath(self::ROOT);
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $path = str_replace('\\', '/', $file->getPathname());
            $relative = substr($path, \strlen($root) + 1);
            if ($file->getExtension() !== 'php' || preg_match('#^(vendor|\.git|tests)/#', $relative)) {
                continue;
            }
            yield $relative => [$path];
        }
    }

    #[DataProvider('phpFiles')]
    public function testPhpFileLints(string $path): void
    {
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $output, $code);
        $this->assertSame(0, $code, implode("\n", $output));
    }
}

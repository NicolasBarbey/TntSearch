<?php

declare(strict_types=1);

namespace TntSearch\Tests\Unit\I18n;

use PHPUnit\Framework\TestCase;

/**
 * Every text the module translates in its own domain has a French version.
 */
final class FrenchCatalogTest extends TestCase
{
    public function testEveryTextIsTranslated(): void
    {
        $module = \dirname(__DIR__, 3);
        $catalog = require $module.'/I18n/fr_FR.php';
        $texts = [];

        foreach ($this->files($module) as $file) {
            $source = (string) file_get_contents($file);
            $pattern = str_ends_with($file, '.twig')
                ? '/\'((?:\\\\.|[^\'\\\\])+)\'\|trans\(\{[^}]*\}, \'tntsearch\'\)/'
                : '/trans\(\s*\'((?:\\\\.|[^\'\\\\])+)\',\s*\[[^\]]*\],\s*TntSearch::DOMAIN_NAME/';
            preg_match_all($pattern, $source, $found);
            array_push($texts, ...array_map(stripslashes(...), $found[1]));
        }

        self::assertContains('No search log found.', $texts);
        self::assertContains('Searches (TntSearch engine)', $texts);
        self::assertSame([], array_values(array_diff(array_unique($texts), array_keys($catalog))));
    }

    /**
     * @return iterable<string>
     */
    private function files(string $module): iterable
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($module, \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $path = (string) $file;

            if (preg_match('/\.(php|twig)$/', $path) && !preg_match('#/(Tests|I18n|vendor|Model/(Base|Map))/#', substr($path, \strlen($module)))) {
                yield $path;
            }
        }
    }
}

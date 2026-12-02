<?php

namespace Tests\Unit\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Enforces the DDD dependency rule: the Domain layer is plain PHP and never
 * reaches into the framework or the Infra layer.
 */
final class LayerTest extends TestCase
{
    private const FORBIDDEN_IN_DOMAIN = ['Illuminate\\', 'Laravel\\', 'Infra\\', 'App\\', 'Symfony\\', 'Database\\'];

    private const FORBIDDEN_HELPERS = ['app(', 'config(', 'env(', 'now(', 'request(', 'auth(', 'cache(', 'logger('];

    #[DataProvider('domainFiles')]
    public function test_domain_does_not_depend_on_framework_or_infra(string $file): void
    {
        $code = (string) file_get_contents($file);

        foreach (self::FORBIDDEN_IN_DOMAIN as $namespace) {
            $this->assertStringNotContainsString(
                $namespace, $code,
                "{$file} references {$namespace}. Depend on a Domain contract and implement it in Infra.",
            );
        }

        foreach (self::FORBIDDEN_HELPERS as $helper) {
            $this->assertDoesNotMatchRegularExpression(
                '/(?<![\w>:$])'.preg_quote($helper, '/').'/', $code,
                "{$file} calls the Laravel helper {$helper}). Pass the value in instead.",
            );
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function domainFiles(): iterable
    {
        $root = dirname(__DIR__, 3).'/src/Domain';

        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() === 'php') {
                yield substr($file->getPathname(), strlen($root) + 1) => [$file->getPathname()];
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace Mdgascar\MalagasyIntl\Tests\Conformance;

use Mdgascar\MalagasyIntl\MalagasyIntlException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * Runs every vector in spec/modules/<module>/tests.yaml against the PHP API.
 * A module is "done" in PHP when all of its vectors pass here.
 */
final class SpecVectorsTest extends TestCase
{
    private const string MODULES_DIR = __DIR__ . '/../../spec/modules';

    /**
     * @return array<string, array<string, \Closure>>
     */
    private static function functions(): array
    {
        /** @var array<string, array<string, \Closure>> */
        return require __DIR__ . '/functions.php';
    }

    /**
     * @return iterable<string, array{\Closure, array<string, mixed>}>
     */
    public static function vectors(): iterable
    {
        foreach (self::functions() as $module => $moduleFunctions) {
            /** @var list<array<string, mixed>> $vectors */
            $vectors = Yaml::parseFile(self::MODULES_DIR . "/{$module}/tests.yaml");
            foreach ($vectors as $index => $vector) {
                $name = \is_string($vector['fn'] ?? null) ? $vector['fn'] : array_key_first($moduleFunctions);
                yield "{$module} #{$index} {$name}" => [$moduleFunctions[$name], $vector];
            }
        }
    }

    /**
     * @param array<string, mixed> $vector
     */
    #[DataProvider('vectors')]
    public function testVector(\Closure $function, array $vector): void
    {
        $arguments = [$vector['input'], ...(\is_array($vector['args'] ?? null) ? $vector['args'] : [])];

        if (!\array_key_exists('error', $vector)) {
            self::assertSame($vector['expected'], $function(...$arguments));

            return;
        }
        self::assertSame($vector['error'], self::errorCodeOf(static fn(): mixed => $function(...$arguments)));
    }

    private static function errorCodeOf(\Closure $call): string
    {
        try {
            $call();
        } catch (MalagasyIntlException $exception) {
            return $exception->errorCode->value;
        } catch (\TypeError|\ValueError) {
            return 'INVALID_TYPE';
        }

        return 'no error thrown';
    }
}

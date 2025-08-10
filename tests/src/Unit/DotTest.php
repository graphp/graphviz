<?php

declare(strict_types = 1);

namespace Graphp\GraphViz\Tests\Unit;

use Graphp\Graph\Graph;
use Graphp\GraphViz\Dot;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Dot::class)]
final class DotTest extends TestCase
{

    /**
     * @return array<string, mixed>
     */
    public static function casesGetOutput(): array
    {
        return [
            'empty' => [
                'expected' => <<< 'TEXT'
                    graph {
                    }

                    TEXT,
                'graph' => new Graph(),
            ],
        ];
    }

    #[DataProvider('casesGetOutput')]
    public function testGetOutput(string $expected, Graph $graph): void
    {
        $dot = new Dot();
        self::assertSame($expected, $dot->getOutput($graph));
    }
}

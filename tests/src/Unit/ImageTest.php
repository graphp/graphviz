<?php

declare(strict_types = 1);

namespace Graphp\GraphViz\Tests\Unit;

use Graphp\Graph\Graph;
use Graphp\GraphViz\GraphViz;
use Graphp\GraphViz\Image;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Image::class)]
final class ImageTest extends TestCase
{

    public function testSetFormat(): void
    {
        $graph = new Graph();

        $image = new Image();
        self::assertStringStartsNotWith(
            '<?xml',
            $image->getOutput($graph),
            'By default it is PNG',
        );

        $graphViz = new GraphViz();
        $graphViz->setFormat('svg');
        $image = new Image($graphViz);
        self::assertStringStartsWith(
            '<?xml',
            $image->getOutput($graph),
            'Inherited format is used.',
        );

        $image = new Image();
        $image->setFormat('svg');
        self::assertStringStartsWith(
            '<?xml',
            $image->getOutput($graph),
            'Format is overridden to SVG.',
        );
    }
}

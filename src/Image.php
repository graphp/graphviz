<?php

declare(strict_types=1);

namespace Graphp\GraphViz;

use Graphp\Graph\Graph;

/**
 * @api
 */
class Image
{
    private GraphViz $graphviz;

    public function __construct(?GraphViz $graphviz = null)
    {
        if ($graphviz === null) {
            $graphviz = new GraphViz();
            $graphviz->setFormat('png');
        }

        $this->graphviz = $graphviz;
    }

    public function getOutput(Graph $graph): string
    {
        return $this->graphviz->createImageData($graph);
    }

    /**
     * set the image output format to use
     *
     * @param string $type
     *   png, svg
     *
     * @uses GraphViz::setFormat()
     */
    public function setFormat(string $type): static
    {
        $this->graphviz->setFormat($type);

        return $this;
    }
}

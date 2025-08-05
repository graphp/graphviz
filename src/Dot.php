<?php

declare(strict_types=1);

namespace Graphp\GraphViz;

use Graphp\Graph\Graph;

/**
 * @api
 */
class Dot
{
    private GraphViz $graphviz;

    public function __construct(?GraphViz $graphviz = null)
    {
        if ($graphviz === null) {
            $graphviz = new GraphViz();
        }

        $this->graphviz = $graphviz;
    }

    public function getOutput(Graph $graph): string
    {
        return $this->graphviz->createScript($graph);
    }
}

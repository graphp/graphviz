<?php

declare(strict_types=1);

// $ php -S localhost:8080 examples/02-html.php

use Graphp\Graph\Graph;
use Graphp\GraphViz\GraphViz;

require __DIR__ . '/../vendor/autoload.php';

$graph = new Graph();
$graph->setAttribute('graphviz.graph.rankdir', 'LR');

$hello = $graph->createVertex()->setAttribute('id', 'hello');
$world = $graph->createVertex()->setAttribute('id', 'wörld');
$graph->createEdgeDirected($hello, $world);

$graphviz = new GraphViz();
$graphviz->setFormat('svg');

echo '<!DOCTYPE html>
<html lang="en">
<head>
<title>hello wörld</title>
<body>', $graphviz->createImageHtml($graph), '</body></html>';

<?php

declare(strict_types=1);

namespace Graphp\GraphViz;

use Graphp\Graph\Edge;
use Graphp\Graph\EdgeDirected;
use Graphp\Graph\Entity;
use Graphp\Graph\Graph;
use Graphp\Graph\Vertex;

/**
 * @api
 */
class GraphViz
{
    /**
     * file output format to use
     *
     * @see GraphViz::setFormat()
     */
    private string $format = 'png';

    /**
     * Either the name of full path to GraphViz layout.
     *
     * @see GraphViz::setExecutable()
     */
    private string $executable = 'dot';

    /**
     * string to use as indentation for dot output
     *
     * @see GraphViz::createScript()
     */
    private string $formatIndent = '  ';

    private string $attributeFlow = 'flow';

    private string $attributeCapacity = 'capacity';

    private string $attributeWeight = 'weight';

    private string $attributeBalance = 'balance';

    const int DELAY_OPEN = 2;

    const string EOL = PHP_EOL;

    public function __construct()
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $this->executable = 'dot.exe';
        }
    }

    /**
     * Change the executable to use.
     *
     * Usually, your graphviz executables should be located in your $PATH
     * environment variable and invoking a mere `dot` is sufficient. If you
     * have no access to your $PATH variable, use this method to set the path
     * to your graphviz dot executable.
     *
     * This should contain '.exe' on windows.
     * - /full/path/to/bin/dot
     * - neato
     * - dot.exe
     * - c:\path\to\bin\dot.exe
     */
    public function setExecutable(string $executable): static
    {
        $this->executable = $executable;

        return $this;
    }

    /**
     * return executable to use
     *
     * @see GraphViz::setExecutable()
     */
    public function getExecutable(): string
    {
        return $this->executable;
    }

    /**
     * set graph image output format
     *
     * @param string $format
     *   png, svg, ps2, etc. (see 'man dot' for details on parameter '-T')
     */
    public function setFormat(string $format): static
    {
        $this->format = $format;

        return $this;
    }

    /**
     * create and display image for this graph
     *
     * @uses GraphViz::createImageFile()
     */
    public function display(Graph $graph): void
    {
        // echo "Generate picture ...";
        $tmp = $this->createImageFile($graph);

        static $next = 0;
        if ($next > microtime(true)) {
            // wait some time between calling xdg-open because earlier calls will be ignored otherwise
            //echo '[delay flooding xdg-open]' . PHP_EOL;
            sleep(self::DELAY_OPEN);
        }

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // open image in untitled, temporary background shell
            exec('start "" ' . escapeshellarg($tmp) . ' >NUL');
        } elseif (strtoupper(PHP_OS) === 'DARWIN') {
            // open image in background (redirect stdout to /dev/null, sterr to stdout and run in background)
            exec('open ' . escapeshellarg($tmp) . ' > /dev/null 2>&1 &');
        } else {
            // open image in background (redirect stdout to /dev/null, sterr to stdout and run in background)
            exec('xdg-open ' . escapeshellarg($tmp) . ' > /dev/null 2>&1 &');
        }

        $next = microtime(true) + (float) self::DELAY_OPEN;
    }

    /**
     * create image file data contents for this graph
     *
     * @param Graph $graph
     *   graph to display
     *
     * @uses GraphViz::createImageFile()
     */
    public function createImageData(Graph $graph): string
    {
        $file = $this->createImageFile($graph);
        $data = file_get_contents($file);
        unlink($file);

        return $data === false ? '' : $data;
    }

    /**
     * create base64-encoded image src target data to be used for html images
     *
     * @param Graph $graph graph to display
     *
     * @uses GraphViz::createImageData()
     */
    public function createImageSrc(Graph $graph): string
    {
        $format = $this->format;
        if ($this->format === 'svg' || $this->format === 'svgz') {
            $format = 'svg+xml;charset=' . $graph->getAttribute('graphviz.graph.charset', 'UTF-8');
        }

        return 'data:image/' . $format . ';base64,' . base64_encode($this->createImageData($graph));
    }

    /**
     * create image html code for this graph
     *
     * @param Graph $graph graph to display
     *
     * @uses GraphViz::createImageSrc()
     */
    public function createImageHtml(Graph $graph): string
    {
        if ($this->format === 'svg' || $this->format === 'svgz') {
            return '<object type="image/svg+xml" data="' . $this->createImageSrc($graph) . '"></object>';
        }

        return '<img src="' . $this->createImageSrc($graph) . '" />';
    }

    /**
     * create image file for this graph
     *
     * @param Graph $graph
     *   graph to display
     *
     * @return string
     *   filename
     *
     * @throws \UnexpectedValueException on error
     *
     * @uses GraphViz::createScript()
     */
    public function createImageFile(Graph $graph): string
    {
        $script = $this->createScript($graph);

        $tmp = tempnam(sys_get_temp_dir(), 'graphviz');
        if ($tmp === false) {
            throw new \UnexpectedValueException('Unable to get temporary file name for graphviz script');
        }

        $ret = file_put_contents($tmp, $script, LOCK_EX);
        if ($ret === false) {
            throw new \UnexpectedValueException('Unable to write graphviz script to temporary file');
        }

        $ret = 0;

        $executable = $this->getExecutable();
        $dstFilePath = $tmp . '.' . $this->format;
        $command = sprintf(
            "%s -T %s %s -o %s",
            escapeshellcmd($executable),
            escapeshellarg($this->format),
            escapeshellarg($tmp),
            escapeshellarg($dstFilePath),
        );
        system($command, $ret);
        unlink($tmp);

        if ($ret !== 0) {
            throw new \UnexpectedValueException(sprintf(
                'Unable to invoke "%s" to create image file (code %d)',
                $executable,
                $ret,
            ));
        }

        return $dstFilePath;
    }

    /**
     * create graphviz script representing this graph
     *
     * @param Graph $graph graph to display

     * @uses Directed::hasDirected()
     * @uses Graph::getVertices()
     * @uses Graph::getEdges()
     */
    public function createScript(Graph $graph): string
    {
        $hasDirectedEdges = false;
        foreach ($graph->getEdges() as $edge) {
            if ($edge instanceof EdgeDirected) {
                $hasDirectedEdges = true;
                break;
            }
        }

        /*
         * The website [http://www.graphviz.org/content/dot-language] uses the term `ID` when displaying
         * the abstract grammar for the DOT language.
         * But the man pages for dot use the term `name` when describing the graph file language.
         */
        $name = $graph->getAttribute('graphviz.name');
        if ($name !== null) {
            $name = $this->escape($name) . ' ';
        }

        $script = ($hasDirectedEdges ? 'di' : '') . 'graph ' . $name . '{' . self::EOL;

        // add global attributes
        foreach (['graph', 'node', 'edge'] as $key) {
            if ($layout = $this->getAttributesPrefixed($graph, 'graphviz.' . $key . '.')) {
                $script .= $this->formatIndent . $key . ' ' . $this->escapeAttributes($layout) . self::EOL;
            }
        }

        // build an array to map vertex hashes to vertex IDs for output
        $tid = 0;
        $vids = [];

        $groups = [];
        foreach ($graph->getVertices() as $vertex) {
            $groups[$vertex->getAttribute('group', 0)][] = $vertex;

            $id = $vertex->getAttribute('id');
            if ($id === null) {
                $id = ++$tid;
            }

            $vids[\spl_object_hash($vertex)] = $id;
        }

        // only cluster vertices into groups if there are at least 2 different groups
        if (count($groups) > 1) {
            $indent = str_repeat($this->formatIndent, 2);
            $gid = 0;
            // put each group of vertices in a separate subgraph cluster
            foreach ($groups as $group => $vertices) {
                $script .= $this->formatIndent
                    . 'subgraph cluster_'
                    . $gid++
                    . ' {'
                    . self::EOL
                    . $indent . 'label = '
                    . $this->escape((string) $group)
                    . self::EOL;
                foreach ($vertices as $vertex) {
                    $vid = $vids[\spl_object_hash($vertex)];
                    $layout = $this->getLayoutVertex($vertex, $vid);

                    $script .= $indent . $this->escape((string) $vid);
                    if ($layout) {
                        $script .= ' ' . $this->escapeAttributes($layout);
                    }
                    $script .= self::EOL;
                }
                $script .= '  }' . self::EOL;
            }
        } else {
            // explicitly add all isolated vertices (vertices with no edges) and vertices with special layout set
            // other vertices wil be added automatically due to below edge definitions
            foreach ($graph->getVertices() as $vertex) {
                $vid = $vids[\spl_object_hash($vertex)];
                $layout = $this->getLayoutVertex($vertex, $vid);

                if ($layout || !$vertex->getEdges()) {
                    $script .= $this->formatIndent . $this->escape((string) $vid);
                    if ($layout) {
                        $script .= ' ' . $this->escapeAttributes($layout);
                    }
                    $script .= self::EOL;
                }
            }
        }

        $edgeop = $hasDirectedEdges ? ' -> ' : ' -- ';

        // add all edges as directed edges
        foreach ($graph->getEdges() as $edge) {
            $vertices = $edge->getVertices();
            assert(isset($vertices[0]) && isset($vertices[1]));

            $script .= $this->formatIndent
                . $this->escape((string) $vids[\spl_object_hash($vertices[0])])
                . $edgeop
                . $this->escape((string) $vids[\spl_object_hash($vertices[1])]);

            $layout = $this->getLayoutEdge($edge);

            // omit arrow head if this is an undirected edge in a mixed graph
            if ($hasDirectedEdges && !$edge instanceof EdgeDirected) {
                $layout['dir'] = 'none';
            }
            if ($layout) {
                $script .= ' ' . $this->escapeAttributes($layout);
            }

            $script .= self::EOL;
        }
        $script .= '}' . self::EOL;

        return $script;
    }

    /**
     * escape given string value and wrap in quotes if needed
     *
     * @link http://graphviz.org/content/dot-language
     */
    private function escape(string $id): string
    {
        // see @link: There is no semantic difference between abc_2 and "abc_2"
        // numeric or simple string, no need to quote (only for simplicity)
        if (preg_match('/^(?:\-?(?:\.\d+|\d+(?:\.\d+)?))$/i', $id)) {
            return $id;
        }

        $pairs = [
            '&' => '&amp;',
            '<' => '&lt;',
            '>' => '&gt;',
            '"' => '&quot;',
            "'" => '&apos;',
            '\\' => '\\\\',
            "\n" => '\\l',
        ];

        return sprintf('"%s"', strtr($id, $pairs));
    }

    /**
     * get escaped attribute string for given array of (unescaped) attributes
     *
     * @param array<mixed> $attrs
     *
     * @uses GraphViz::escape()
     */
    private function escapeAttributes(array $attrs): string
    {
        $script = '[';
        $first = true;
        foreach ($attrs as $name => $value) {
            settype($name, 'string');
            settype($value, 'string');

            if ($first) {
                $first = false;
            } else {
                $script .= ' ';
            }

            if (str_ends_with($name, '_html')) {
                // HTML-like labels need to be wrapped in angle brackets
                $name = \substr($name, 0, -5);
                $value = '<' . $value . '>';
            } elseif (str_ends_with($name, '_record')) {
                // record labels need to be quoted
                $name = \substr($name, 0, -7);
                $value = '"' . addcslashes($value, '"') . '"';
            } else {
                // all normal attributes need to be escaped and/or quoted
                $value = $this->escape($value);
            }

            $script .= $name . '=' . $value;
        }
        $script .= ']';

        return $script;
    }

    /**
     * @return array<string, mixed>
     */
    private function getLayoutVertex(Vertex $vertex, int|float|string $vid): array
    {
        $layout = $this->getAttributesPrefixed($vertex, 'graphviz.');

        $balance = $vertex->getAttribute($this->attributeBalance);
        if ($balance !== null) {
            if ($balance > 0) {
                $balance = '+' . $balance;
            }
            if (!isset($layout['label'])) {
                $layout['label'] = (string) $vid;
            }
            $layout['label'] .= " ($balance)";
        }

        return $layout;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getLayoutEdge(Edge $edge): array
    {
        $layout = $this->getAttributesPrefixed($edge, 'graphviz.');

        // use flow/capacity/weight as edge label
        $label = null;

        $flow = $edge->getAttribute($this->attributeFlow);
        $capacity = $edge->getAttribute($this->attributeCapacity);
        // flow is set
        if ($flow !== null) {
            // NULL capacity = infinite capacity
            $label = $flow . '/' . ($capacity === null ? '∞' : $capacity);
            // capacity set, but not flow (assume zero flow)
        } elseif ($capacity !== null) {
            $label = '0/' . $capacity;
        }

        $weight = $edge->getAttribute($this->attributeWeight);
        // weight is set
        if ($weight !== null) {
            if ($label === null) {
                $label = $weight;
            } else {
                $label .= '/' . $weight;
            }
        }

        if ($label !== null) {
            if (isset($layout['label'])) {
                $layout['label'] .= ' ' . $label;
            } else {
                $layout['label'] = $label;
            }
        }

        return $layout;
    }

    /**
     * @param \Graphp\Graph\Graph|\Graphp\Graph\Vertex|\Graphp\Graph\Edge $entity
     * @param string $prefix
     *
     * @return array<string, mixed>
     */
    private function getAttributesPrefixed(Entity $entity, string $prefix): array
    {
        $len = \strlen($prefix);
        $attributes = [];
        foreach ($entity->getAttributes() as $name => $value) {
            if (str_starts_with($name, $prefix)) {
                $attributes[substr($name, $len)] = $value;
            }
        }

        return $attributes;
    }
}

<?php

declare(strict_types=1);

namespace Orchid\Tests;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMNodeList;
use DOMXPath;
use Illuminate\View\View;
use Orchestra\Testbench\TestCase;
use Orchid\Screen\Layout;
use Orchid\Screen\Repository;

/**
 * Class TestUnitCase.
 */
abstract class TestUnitCase extends TestCase
{
    use Environment;

    protected function buildView(Layout $layout, Repository $repository): View
    {
        $view = $layout->build($repository);
        $this->assertInstanceOf(View::class, $view);

        return $view;
    }

    protected function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML($html);

        return new DOMXPath($document);
    }

    /** @return DOMNodeList<DOMElement> */
    protected function elements(DOMXPath $xpath, string $expression, ?DOMNode $context = null): DOMNodeList
    {
        /** @var DOMNodeList<DOMElement>|false $nodes */
        $nodes = $xpath->query($expression, $context);
        $this->assertNotFalse($nodes, "Invalid XPath expression [{$expression}].");

        return $nodes;
    }

    protected function firstElement(DOMXPath $xpath, string $expression): DOMElement
    {
        $element = $this->elements($xpath, $expression)->item(0);
        $this->assertInstanceOf(DOMElement::class, $element);

        return $element;
    }
}

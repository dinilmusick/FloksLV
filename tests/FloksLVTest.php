<?php

declare(strict_types=1);

namespace FloksLV\Tests;

use FloksLV\FloksRuntime;
use PHPUnit\Framework\TestCase;

final class FloksLVTest extends TestCase
{
    public function testFloksParity(): void
    {
        $rt = new FloksRuntime();
        $this->assertTrue($rt->validateContract('f1', 'canvas-ui'));
        $this->assertFalse($rt->validateContract('f2', 'unknown'));

        $rt->mountPanel('nav', 'Navigation');
        $this->assertSame(['nav:Navigation'], $rt->renderSummary());

        $rt->addNode('n1', 10, 20, 100, 50);
        $rt->addNode('n2', 200, 20);
        $rt->connect('n1', 'n2', 'next');
        $this->assertSame('n1', $rt->hitTest(50, 40));
        $this->assertTrue($rt->moveNode('n1', 300, 300));
        $this->assertNull($rt->hitTest(50, 40));
        $rt->pan(15, -5);
        $this->assertSame([15.0, -5.0], $rt->viewportPan());
    }
}

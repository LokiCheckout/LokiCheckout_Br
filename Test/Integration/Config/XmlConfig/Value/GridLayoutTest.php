<?php
declare(strict_types=1);

namespace LokiCheckout\Br\Test\Integration\Config\XmlConfig\Value;

use LokiCheckout\Br\Test\Integration\ObjectManagerTrait;
use LokiCheckout\Core\Config\XmlConfig;
use PHPUnit\Framework\TestCase;

class GridLayoutTest extends TestCase
{
    use ObjectManagerTrait;

    public function testGetGridByCountryId(): void
    {
        $xmlConfig = $this->get(XmlConfig::class);
        $grid = $xmlConfig->getGridLayout('default_grid')->getGridByCountryId('BR');

        $this->assertSame('brazil', $grid->getName());
        $this->assertSame('default', $grid->getParent());
    }
}

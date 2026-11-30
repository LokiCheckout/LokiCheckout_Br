<?php
declare(strict_types=1);

namespace LokiCheckout\Br\Test\Integration\Config\XmlConfig\Value\GridLayout;

use LokiCheckout\Br\Test\Integration\ObjectManagerTrait;
use LokiCheckout\Core\Config\XmlConfig;
use LokiCheckout\Core\Config\XmlConfig\Value\GridLayout\Grid;
use Magento\TestFramework\Fixture\Cache;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GridTest extends TestCase
{
    use ObjectManagerTrait;

    #[Cache('config', false)]
    public function testCountryIdSpansFullWidth(): void
    {
        $block = $this->getGrid('brazil')->getBlock('country_id');
        $this->assertSame(12, $block->getColSpan());
        $this->assertSame(12, $block->getMdColSpan());
    }

    #[Cache('config', false)]
    #[DataProvider('getInheritedBlockAliases')]
    public function testBlocksAreInheritedFromDefaultGrid(string $blockAlias): void
    {
        $brazilianBlock = $this->getGrid('brazil')->getBlock($blockAlias);
        $defaultBlock = $this->getGrid('default')->getBlock($blockAlias);

        $this->assertSame($defaultBlock->getColSpan(), $brazilianBlock->getColSpan());
        $this->assertSame($defaultBlock->getMdColSpan(), $brazilianBlock->getMdColSpan());
        $this->assertSame($defaultBlock->getSortOrder(), $brazilianBlock->getSortOrder());
    }

    /**
     * @return array<int, array{string}>
     */
    public static function getInheritedBlockAliases(): array
    {
        return [
            ['postcode'],
            ['city'],
            ['street0'],
            ['street1'],
            ['street2'],
            ['street3'],
            ['region'],
            ['telephone'],
        ];
    }

    private function getGrid(string $gridName): Grid
    {
        $gridLayout = $this->get(XmlConfig::class)->getGridLayout('default_grid');
        $this->assertContains($gridName, $gridLayout->getGridNames());

        return $gridLayout->getGridByName($gridName);
    }
}

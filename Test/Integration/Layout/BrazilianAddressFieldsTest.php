<?php
declare(strict_types=1);

namespace LokiCheckout\Br\Test\Integration\Layout;

use Loki\Components\Util\Controller\LayoutLoader;
use LokiCheckout\Br\Test\Integration\ObjectManagerTrait;
use LokiCheckout\Core\Config\Config;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\DataObject;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\LayoutInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use PHPUnit\Framework\TestCase;

#[DataFixture(GuestCartFixture::class, as: 'cart')]
#[AppArea('frontend')]
class BrazilianAddressFieldsTest extends TestCase
{
    use ObjectManagerTrait;

    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    #[ConfigFixture('customer/address/street_lines', '4', 'store', 'default')]
    public function testBrazilianFieldsWithDefaultSkin(): void
    {
        $layout = $this->getLayout('BR', 'BR');
        foreach (['shipping', 'billing'] as $addressType) {
            $this->assertBrazilianFields($layout, $addressType);
            $this->assertNumberAndComplementSideBySide($layout, $addressType);
        }
    }

    #[ConfigFixture('loki_checkout/general/theme', 'onestep', 'store', 'default')]
    #[ConfigFixture('customer/address/street_lines', '4', 'store', 'default')]
    public function testBrazilianFieldsWithOnestepSkin(): void
    {
        $layout = $this->getLayout('BR', 'BR');
        foreach (['shipping', 'billing'] as $addressType) {
            $this->assertBrazilianFields($layout, $addressType);
            $this->assertNumberAndComplementNotSideBySide($layout, $addressType);
        }
    }

    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    #[ConfigFixture('customer/address/street_lines', '4', 'store', 'default')]
    public function testMixedCountriesWithBrazilianBillingAddress(): void
    {
        $layout = $this->getLayout('DE', 'BR');
        $this->assertBrazilianFields($layout, 'billing');
        $this->assertNumberAndComplementSideBySide($layout, 'billing');
        $this->assertNotBrazilianFields($layout, 'shipping');
        $this->assertNumberAndComplementNotSideBySide($layout, 'shipping');
        $this->assertGridNames($layout, 'billing', 'shipping');
    }

    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    #[ConfigFixture('customer/address/street_lines', '4', 'store', 'default')]
    public function testMixedCountriesWithBrazilianShippingAddress(): void
    {
        $layout = $this->getLayout('BR', 'DE');
        $this->assertBrazilianFields($layout, 'shipping');
        $this->assertNumberAndComplementSideBySide($layout, 'shipping');
        $this->assertNotBrazilianFields($layout, 'billing');
        $this->assertNumberAndComplementNotSideBySide($layout, 'billing');
        $this->assertGridNames($layout, 'shipping', 'billing');
    }

    private function assertBrazilianFields(LayoutInterface $layout, string $addressType): void
    {
        foreach ($this->getExpectedLabels() as $field => $expectedLabel) {
            $block = $this->getBlock($layout, $addressType, $field);
            $this->assertEquals($expectedLabel, (string)$block->getFieldLabel(), $block->getNameInLayout());
        }

        $postcode = $this->getBlock($layout, $addressType, 'postcode');
        $this->assertEquals('12345-678', $postcode->getPlaceholder());
        $this->assertEquals('99999-999', $postcode->getFieldAttributes()['x-mask'] ?? null);
    }

    private function assertNotBrazilianFields(LayoutInterface $layout, string $addressType): void
    {
        $labels = ['street1' => 'Number', 'street2' => 'Complement', 'street3' => 'Neighborhood'];
        foreach ($labels as $field => $label) {
            $block = $this->getBlock($layout, $addressType, $field);
            $this->assertNotEquals($label, (string)$block->getFieldLabel(), $block->getNameInLayout());
        }

        $postcode = $this->getBlock($layout, $addressType, 'postcode');
        $this->assertNotEquals('12345-678', (string)$postcode->getPlaceholder());
        $this->assertNotEquals('99999-999', $postcode->getFieldAttributes()['x-mask'] ?? null);
    }

    private function assertNumberAndComplementSideBySide(LayoutInterface $layout, string $addressType): void
    {
        foreach (['street1', 'street2'] as $field) {
            $block = $this->getBlock($layout, $addressType, $field);
            $this->assertEquals(6, (int)$block->getColSpan(), $block->getNameInLayout().' col_span');
            $this->assertEquals(3, (int)$block->getMdColSpan(), $block->getNameInLayout().' md_col_span');
        }
    }

    private function assertNumberAndComplementNotSideBySide(LayoutInterface $layout, string $addressType): void
    {
        foreach (['street1', 'street2'] as $field) {
            $block = $this->getBlock($layout, $addressType, $field);
            $this->assertNotEquals(3, (int)$block->getMdColSpan(), $block->getNameInLayout().' md_col_span');
        }
    }

    private function assertGridNames(
        LayoutInterface $layout,
        string $brazilianAddressType,
        string $otherAddressType
    ): void {
        $config = $this->get(Config::class);
        $brazilianForm = $layout->getBlock('loki-checkout.'.$brazilianAddressType.'.address.form');
        $otherForm = $layout->getBlock('loki-checkout.'.$otherAddressType.'.address.form');
        $this->assertInstanceOf(AbstractBlock::class, $brazilianForm);
        $this->assertInstanceOf(AbstractBlock::class, $otherForm);
        $this->assertEquals('brazil', $config->getGrid($brazilianForm)->getName());
        $this->assertNotEquals('brazil', $config->getGrid($otherForm)->getName());
    }

    /**
     * @return array<string, string>
     */
    private function getExpectedLabels(): array
    {
        return [
            'street0' => 'Street',
            'street1' => 'Number',
            'street2' => 'Complement',
            'street3' => 'Neighborhood',
            'postcode' => 'Postcode',
            'region' => 'State',
        ];
    }

    private function getBlock(LayoutInterface $layout, string $addressType, string $field): AbstractBlock
    {
        $blockName = 'loki-checkout.'.$addressType.'.address.'.$field;
        $block = $layout->getBlock($blockName);
        $this->assertInstanceOf(AbstractBlock::class, $block, $blockName);

        return $block;
    }

    private function getLayout(string $shippingCountryId, string $billingCountryId): LayoutInterface
    {
        $fixture = $this->get(DataFixtureStorageManager::class)->getStorage()->get('cart');
        $this->assertInstanceOf(DataObject::class, $fixture);

        $cart = $this->get(CartRepositoryInterface::class)->get((int)$fixture->getId());
        $this->assertInstanceOf(Quote::class, $cart);
        $cart->getShippingAddress()->setCountryId($shippingCountryId);
        $cart->getBillingAddress()->setCountryId($billingCountryId);

        $checkoutState = $this->get(CheckoutState::class);
        $checkoutState->setQuote($cart);
        $quoteId = $cart->getId();
        $this->assertIsNumeric($quoteId);
        $checkoutState->setQuoteId((int)$quoteId);
        $this->get(CheckoutSession::class)->replaceQuote($cart);

        return $this->get(LayoutLoader::class)->load(['checkout_index_index'], [], true);
    }
}

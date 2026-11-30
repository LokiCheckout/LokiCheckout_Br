<?php
declare(strict_types=1);

namespace LokiCheckout\Br\Test\Integration\I18n;

use LokiCheckout\Br\Test\Integration\ObjectManagerTrait;
use Magento\Framework\App\Area;
use Magento\Framework\TranslateInterface;
use Magento\TestFramework\Fixture\AppArea;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend')]
class TranslationTest extends TestCase
{
    use ObjectManagerTrait;

    #[DataProvider('getTranslations')]
    public function testBrazilianTranslation(string $text, string $expectedTranslation): void
    {
        $translate = $this->create(TranslateInterface::class);
        $translate->setLocale('pt_BR');
        $translate->loadData(Area::AREA_FRONTEND, true);

        $translations = $translate->getData();
        $this->assertArrayHasKey($text, $translations, 'No Brazilian translation for "'.$text.'"');
        $this->assertSame($expectedTranslation, $translations[$text]);
    }

    /**
     * @return array<int, array{string, string}>
     */
    public static function getTranslations(): array
    {
        return [
            ['Street', 'Rua'],
            ['Number', 'Número'],
            ['Complement', 'Complemento'],
            ['Neighborhood', 'Bairro'],
            ['Postcode', 'CEP'],
            ['State', 'Estado'],
            ['State/Province', 'Estado'],
        ];
    }
}

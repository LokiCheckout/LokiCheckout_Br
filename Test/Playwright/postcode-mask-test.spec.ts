import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import brConfig, {THEMES, withTheme} from './config/config';
import {skipIfThemeIsMissing, switchCountry} from './helpers/brazil';

const expectations = [
    {input: '12345678', expected: '12345-678'},
    {input: '12a345b6789', expected: '12345-678'},
];

for (const theme of THEMES) {
    test.describe(`postcode-mask (${theme})`, function () {
        test.beforeEach(async function ({page}) {
            await skipIfThemeIsMissing(page, test, theme);
        });

        for (const expectation of expectations) {
            test(`should mask "${expectation.input}" to "${expectation.expected}"`, async function ({page, context}) {
                await setupCheckout(page, context, withTheme(brConfig, theme));
                await switchCountry(page, 'shipping', 'BR');

                const postcodeField = new Field(page, 'shipping.postcode');
                await postcodeField.getLocator().clear();
                await postcodeField.getLocator().pressSequentially(expectation.input);
                await expect(postcodeField.getLocator()).toHaveValue(expectation.expected);
            });
        }

        test('should not mask the postcode outside Brazil', async function ({page, context}) {
            await setupCheckout(page, context, withTheme(brConfig, theme));
            await switchCountry(page, 'shipping', 'BR');
            await switchCountry(page, 'shipping', 'US');

            const postcodeField = new Field(page, 'shipping.postcode');
            await expect(postcodeField.getLocator()).not.toHaveAttribute('x-mask');
            await postcodeField.getLocator().clear();
            await postcodeField.getLocator().pressSequentially('12345678');
            await expect(postcodeField.getLocator()).toHaveValue('12345678');
        });
    });
}

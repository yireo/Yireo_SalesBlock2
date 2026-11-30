import {test, expect, Browser, BrowserContext, Page} from '@playwright/test';

export {test, expect};

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const COOKIE_NAME = 'salesblock_test';
export const MATCHER_NAME = 'Test cookie matcher';

export const PRODUCT_SKU = 'salesblock2-product';
export const PRODUCT_URL = '/' + PRODUCT_SKU + '.html';

const address = {
    firstname: 'John',
    lastname: 'Doe',
    street: ['Main Street 1'],
    city: 'Amsterdam',
    postcode: '1000AA',
    country_id: 'NL',
    telephone: '0123456789',
    email: 'john.doe@example.com',
};

export type Rule = {
    label: string;
    value: string;
    frontendLabel?: string;
    enabled?: boolean;
};

const token = () => process.env.TEST_TOKEN;
const adminPath = () => '/' + (process.env.MAGENTO_BACKEND_FRONTNAME || 'admin');

/**
 * Configure the store via the Loki_FunctionalTests endpoint. The theme is always passed,
 * because the endpoint falls back to Magento/luma otherwise.
 */
export async function configure(page: Page, theme: string, settings: Record<string, string | number> = {}) {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {
            config: JSON.stringify({
                theme,
                product: {sku: PRODUCT_SKU, name: 'SalesBlock2 Product', price: 10, tax_class_id: 0},
                config: {
                    'carriers/flatrate/active': 1,
                    'payment/checkmo/active': 1,
                    'checkout/cart/redirect_to_cart': 0,
                    'admin/security/use_form_key': 0,
                    'salesblock/settings/enabled': 1,
                    'salesblock/settings/destroy_cart': 1,
                    ...settings,
                },
            }),
        },
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
}

export async function newContext(browser: Browser, cookieValue?: string): Promise<BrowserContext> {
    const context = await browser.newContext({baseURL: process.env.TEST_URL, ignoreHTTPSErrors: true});
    if (cookieValue) {
        await context.addCookies([{name: COOKIE_NAME, value: cookieValue, url: process.env.TEST_URL!}]);
    }

    return context;
}

export async function setBlockCookie(page: Page, value: string) {
    await page.context().addCookies([{name: COOKIE_NAME, value, url: process.env.TEST_URL!}]);
}

export async function adminLogin(page: Page) {
    await page.goto(adminPath());
    const username = page.locator('#username');
    if (await username.isVisible()) {
        await username.fill(process.env.MAGENTO_ADMIN_USER || 'admin@loki-checkout.com');
        await page.locator('#login').fill(process.env.MAGENTO_ADMIN_PASSWORD || 'P@ssw0rd1234');
        await page.getByRole('button', {name: 'Sign in', exact: true}).click();
        await expect(page.locator('.page-wrapper')).toBeVisible();
    }
}

export async function openRuleGrid(page: Page) {
    await page.goto(adminPath() + '/salesblock/rule/index/');
    await expect(page.locator('.page-title')).toContainText('SalesBlock Rules');
    await page.locator('[data-component="salesblock_rule_grid.salesblock_rule_grid.salesblock_rule_columns"]')
        .waitFor({state: 'hidden'});
}

/**
 * Fill in the rule form, including a condition with the cookie matcher of Yireo_SalesBlock2TestFixture
 */
export async function fillRuleForm(page: Page, rule: Rule) {
    await page.goto(adminPath() + '/salesblock/rule/form/');
    await expect(page.locator('input[name="label"]')).toBeVisible();

    await page.locator('input[name="label"]').fill(rule.label);
    if (rule.enabled === false) {
        await page.locator('input[name="status"] + label').click();
        await expect(page.locator('input[name="status"]')).not.toBeChecked();
    }

    await page.getByRole('button', {name: 'Add new condition'}).click();
    const condition = page.locator('select.salesblock-rule-condition').last();
    await condition.selectOption({label: MATCHER_NAME});
    await page.locator('input.salesblock-rule-condition').last().fill(rule.value);

    if (rule.frontendLabel) {
        await page.locator('input[name="frontend_label"]').fill(rule.frontendLabel);
    }
}

export async function createRule(page: Page, rule: Rule) {
    await adminLogin(page);
    await fillRuleForm(page, rule);
    await page.locator('#save').click();
    await expect(page.locator('.message-success')).toContainText('Rule has been saved');
}

/**
 * Select the grid rows of the rules with the given label and apply a mass action
 */
export async function applyMassAction(page: Page, label: string, action: 'Enable' | 'Disable' | 'Delete') {
    await openRuleGrid(page);
    const rows = page.locator('.data-grid tbody tr.data-row').filter({hasText: label});
    await expect(rows.first()).toBeVisible();
    for (const row of await rows.all()) {
        await row.locator('input.admin__control-checkbox').check({force: true});
    }

    await page.locator('.admin__data-grid-header .action-select').first().click();
    await page.locator('.admin__data-grid-header .action-menu-item').filter({hasText: action}).first().click();
    await expect(page.locator('.message-success')).toBeVisible();
}

export async function addToCart(page: Page) {
    await page.goto(PRODUCT_URL + '?salesblock=' + Date.now());
    await page.locator('#product-addtocart-button').click();
    await page.waitForLoadState('networkidle');
}

export async function getCartCount(page: Page): Promise<number> {
    const response = await page.request.get('/customer/section/load/?sections=cart&force_new_section_timestamp=true&_=' + Date.now());
    const data = JSON.parse(await response.text());

    return Number(data.cart?.summary_count ?? 0);
}

export function messages(page: Page, type: 'error' | 'warning' | 'success', text: string) {
    return page.locator(`.message.${type}`).filter({hasText: text});
}

async function rest(page: Page, path: string, data?: Record<string, any>) {
    return page.request.post('/rest/default/V1/' + path, {data: data ?? {}});
}

async function restOk(page: Page, path: string, data?: Record<string, any>) {
    const response = await rest(page, path, data);
    const body = await response.text();
    expect(response.ok(), `REST ${path} failed: ${body.slice(0, 500)}`).toBeTruthy();

    return JSON.parse(body);
}

/**
 * Place a guest order via the REST API (flat rate, check / money order) and return the final response
 */
export async function placeGuestOrder(page: Page) {
    const cartId = await restOk(page, 'guest-carts');
    await restOk(page, `guest-carts/${cartId}/items`, {cartItem: {sku: PRODUCT_SKU, qty: 1, quote_id: cartId}});
    await restOk(page, `guest-carts/${cartId}/shipping-information`, {
        addressInformation: {
            shipping_address: address,
            billing_address: address,
            shipping_carrier_code: 'flatrate',
            shipping_method_code: 'flatrate',
        },
    });

    return rest(page, `guest-carts/${cartId}/payment-information`, {
        email: address.email,
        paymentMethod: {method: 'checkmo'},
        billingAddress: address,
    });
}

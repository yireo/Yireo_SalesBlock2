import {
    test,
    expect,
    configure,
    createRule,
    newContext,
    setBlockCookie,
    addToCart,
    getCartCount,
    messages,
    placeGuestOrder,
} from './salesblock';

const BLOCKED_VALUE = 'blocked';
const BLOCKED_MESSAGE = 'Sorry, blocked may not buy';
const DISABLED_RULE_VALUE = 'disabled-rule';

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineSalesBlockTests(theme: string) {
    test.beforeAll(async function ({browser}) {
        const context = await newContext(browser);
        const page = await context.newPage();

        try {
            await configure(page, theme);
            await createRule(page, {label: 'Playwright blocked', value: BLOCKED_VALUE, frontendLabel: 'Sorry, %cookie% may not buy'});
            await createRule(page, {label: 'Playwright disabled', value: DISABLED_RULE_VALUE, enabled: false});
        } finally {
            await context.close();
        }
    });

    test('allows a visitor without a matching rule to add a product', async function ({page}) {
        await configure(page, theme);
        await addToCart(page);

        await expect(messages(page, 'error', BLOCKED_MESSAGE)).toHaveCount(0);
        expect(await getCartCount(page)).toBe(1);
    });

    test('blocks a matching visitor from adding a product with a single message', async function ({page}) {
        await configure(page, theme);
        await setBlockCookie(page, BLOCKED_VALUE);
        await addToCart(page);

        await expect(messages(page, 'error', BLOCKED_MESSAGE)).toHaveCount(1);
        expect(await getCartCount(page)).toBe(0);
    });

    test('empties the cart of a matching visitor on the cart page', async function ({page}) {
        await configure(page, theme, {'salesblock/settings/destroy_cart': 1});
        await addToCart(page);
        expect(await getCartCount(page)).toBe(1);

        await setBlockCookie(page, BLOCKED_VALUE);
        await page.goto('/checkout/cart/');

        await expect(messages(page, 'warning', BLOCKED_MESSAGE).first()).toBeVisible();
        expect(await getCartCount(page)).toBe(0);
    });

    test('keeps the cart of a matching visitor when destroying the cart is disabled', async function ({page}) {
        await configure(page, theme, {'salesblock/settings/destroy_cart': 0});
        await addToCart(page);
        expect(await getCartCount(page)).toBe(1);

        await setBlockCookie(page, BLOCKED_VALUE);
        await page.goto('/checkout/cart/');

        await expect(messages(page, 'warning', BLOCKED_MESSAGE).first()).toBeVisible();
        expect(await getCartCount(page)).toBe(1);
    });

    test('redirects a matching visitor from the checkout to the cart', async function ({page}) {
        await configure(page, theme, {'salesblock/settings/destroy_cart': 0});
        await addToCart(page);
        expect(await getCartCount(page)).toBe(1);

        await setBlockCookie(page, BLOCKED_VALUE);
        await page.goto('/checkout/');

        await expect(page).toHaveURL(/\/checkout\/cart\/?$/);
        await expect(messages(page, 'warning', BLOCKED_MESSAGE).first()).toBeVisible();
    });

    test('blocks a matching visitor from placing an order', async function ({page}) {
        await configure(page, theme);
        await setBlockCookie(page, BLOCKED_VALUE);

        const response = await placeGuestOrder(page);
        expect(response.ok(), 'Order is refused').toBeFalsy();
        expect((await response.json()).message).toBe(BLOCKED_MESSAGE);
    });

    test('allows a visitor without a matching rule to place an order', async function ({page}) {
        await configure(page, theme);

        const response = await placeGuestOrder(page);
        expect(response.ok(), 'Order is placed: ' + (await response.text()).slice(0, 500)).toBeTruthy();
    });

    test('allows a matching visitor to buy when the module is disabled', async function ({page}) {
        await configure(page, theme, {'salesblock/settings/enabled': 0});
        await setBlockCookie(page, BLOCKED_VALUE);
        await addToCart(page);

        await expect(messages(page, 'error', BLOCKED_MESSAGE)).toHaveCount(0);
        expect(await getCartCount(page)).toBe(1);
    });

    test('ignores disabled rules', async function ({page}) {
        await configure(page, theme);
        await setBlockCookie(page, DISABLED_RULE_VALUE);
        await addToCart(page);

        expect(await getCartCount(page)).toBe(1);
    });
}

import {
    test,
    expect,
    configure,
    adminLogin,
    openRuleGrid,
    fillRuleForm,
    createRule,
    applyMassAction,
    LUMA_THEME,
    MATCHER_NAME,
} from './salesblock';

export function defineSalesBlockAdminTests() {
    test('shows the rule grid', async function ({page}) {
        await configure(page, LUMA_THEME);
        await adminLogin(page);
        await openRuleGrid(page);

        await expect(page.locator('.message-warning')).toHaveCount(0);
    });

    test('warns in the rule grid when the module is disabled', async function ({page}) {
        await configure(page, LUMA_THEME, {'salesblock/settings/enabled': 0});
        try {
            await adminLogin(page);
            await openRuleGrid(page);

            await expect(page.locator('.message-warning'))
                .toContainText('SalesBlock is currently disabled by setting in the Store Configuration');
        } finally {
            await configure(page, LUMA_THEME);
        }
    });

    test('creates a rule with a condition via the form', async function ({page}) {
        const label = 'Admin rule ' + Date.now();
        await configure(page, LUMA_THEME);
        await createRule(page, {label, value: 'admin-value'});

        const row = page.locator('.data-grid tbody tr.data-row').filter({hasText: label});
        await expect(row).toHaveCount(1);
        await expect(row).toContainText(MATCHER_NAME + ' = admin-value');

        await applyMassAction(page, label, 'Delete');
    });

    test('removes a condition in the form', async function ({page}) {
        await configure(page, LUMA_THEME);
        await adminLogin(page);
        await fillRuleForm(page, {label: 'Unsaved', value: 'foo'});
        await expect(page.locator('select.salesblock-rule-condition')).toHaveCount(1);

        await page.locator('div:has(> select.salesblock-rule-condition) button.action-close').click();
        await expect(page.locator('select.salesblock-rule-condition')).toHaveCount(0);
    });

    test('refuses to save a rule without a label', async function ({page}) {
        await configure(page, LUMA_THEME);
        await adminLogin(page);
        await fillRuleForm(page, {label: '', value: 'foo'});
        await page.locator('#save').click();

        await expect(page).toHaveURL(/salesblock\/rule\/form/);
        await expect(page.locator('.message-success')).toHaveCount(0);
    });

    test('disables, enables and deletes rules via mass actions', async function ({page}) {
        const label = 'Mass action rule ' + Date.now();
        await configure(page, LUMA_THEME);
        await createRule(page, {label, value: 'mass-action'});

        await applyMassAction(page, label, 'Disable');
        await expect(page.locator('.message-success')).toContainText('1 rules disabled');
        await expect(page.locator('.data-grid tbody tr.data-row').filter({hasText: label})).toContainText('Disabled');

        await applyMassAction(page, label, 'Enable');
        await expect(page.locator('.message-success')).toContainText('1 rules enabled');
        await expect(page.locator('.data-grid tbody tr.data-row').filter({hasText: label})).toContainText('Enabled');

        await applyMassAction(page, label, 'Delete');
        await expect(page.locator('.message-success')).toContainText('1 rules deleted');
        await expect(page.locator('.data-grid tbody tr.data-row').filter({hasText: label})).toHaveCount(0);
    });
}

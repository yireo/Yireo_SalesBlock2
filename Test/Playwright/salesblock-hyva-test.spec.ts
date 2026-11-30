import {test, HYVA_THEME} from './lib/salesblock';
import {defineSalesBlockTests} from './lib/salesblock-tests';

test.use({trace: 'off', video: 'off', screenshot: 'off'});

test.describe('SalesBlock storefront (Hyva)', function () {
    defineSalesBlockTests(HYVA_THEME);
});

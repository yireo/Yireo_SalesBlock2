import {test, LUMA_THEME} from './lib/salesblock';
import {defineSalesBlockTests} from './lib/salesblock-tests';

test.use({trace: 'off', video: 'off', screenshot: 'off'});

test.describe('SalesBlock storefront (Luma)', function () {
    defineSalesBlockTests(LUMA_THEME);
});

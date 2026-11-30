import {test} from './lib/salesblock';
import {defineSalesBlockAdminTests} from './lib/salesblock-admin-tests';

test.use({trace: 'off', video: 'off', screenshot: 'off'});

test.describe('SalesBlock admin', function () {
    defineSalesBlockAdminTests();
});

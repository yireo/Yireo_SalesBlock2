#!/bin/bash
# Install the fixture module Yireo_SalesBlock2TestFixture, needed by the Playwright tests (never in production)
set -e
MODULE_DIR=$(cd "$(dirname "$(readlink -f "$0")")" && pwd)

composer config repositories.yireo-salesblock2-test-fixture path "$MODULE_DIR/Fixture/SalesBlock2TestFixture"
composer show yireo/magento2-salesblock2-test-fixture >/dev/null 2>&1 \
  || composer require -n -- yireo/magento2-salesblock2-test-fixture:@dev
bin/magento module:enable Yireo_SalesBlock2TestFixture

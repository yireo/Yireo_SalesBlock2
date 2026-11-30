# The Playwright tests need the fixture module Yireo_SalesBlock2TestFixture, which adds a cookie-based matcher
case "${GITHUB_JOB:-$CI_JOB_NAME}" in playwright*)
  composer config repositories.local-source path /tmp/magento/package-source
  composer config repositories.local-source-fixture path /tmp/magento/package-source/Fixture/SalesBlock2TestFixture
  composer require -n -- yireo/magento2-salesblock2:@dev yireo/magento2-salesblock2-test-fixture:@dev
  ;;
esac

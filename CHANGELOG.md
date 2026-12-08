# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [3.0.0] - 08 December 2026
### Changed
- BREAKING: Blocked visitors are now redirected via an observer on `controller_action_predispatch_checkout_index_index`, so checkouts with their own controller (like Loki Checkout) are covered too; the plugin `Yireo\SalesBlock2\Plugin\CheckoutControllerQuoteReset` is removed
- BREAKING: A rule with multiple conditions now only blocks when all conditions match (previously only the first condition effectively counted)
- BREAKING: Removed `Configuration::getUrl()`, the deprecated `Data::getUrl()` and the dependency on `Magento_Cms`
- Configuration flags are now read on store scope

### Fixed
- Form input was lost after a failed rule save in the admin
- The blocked add-to-cart message was shown twice
- Rules were not reloaded after resetting the rule service
- A rule match without a rule caused an error instead of falling back to the match message

## [2.3.0] - 25 November 2026
### Added
- Rule conditions are now validated on save and in the CLI command (structure, known matchers, control characters)

### Changed
- Requires `monolog/monolog` for the dedicated logger
- Admin actions that change rules (save, validate, delete, enable, disable) now only accept POST requests

### Fixed
- Stored XSS through unescaped condition values in the rule grid
- Guest email addresses were never detected, so guest checkouts were not blocked
- A cached customer email could leak into later checks in the same process
- Debug output also ended up in `system.log` and `debug.log`, and logging only worked in the frontend area
- Log lines are sanitised and email addresses are masked in the debug log
- A rule with malformed stored conditions caused a TypeError on every add-to-cart, cart, checkout and order save
- The rule form save button sent a GET request without form data
- Existing orders of a blocked customer could no longer be invoiced, refunded or edited
- The configuration settings could not be granted to restricted admin roles
- The add-to-cart plugin also applied to other cart implementations than the quote
- Destroying a blocked quote looped recursively and showed duplicate warnings
- Rule mass actions ignored "Select All" and grid filters, and threw an uncaught exception for unknown rules
- The redirect for blocked checkouts ignored the store base URL and store codes in URLs

## [2.2.9] - 19 October 2026
### Fixed
- Loosen up constraint for `symfony/console`

## [2.2.8] - 19 October 2026
### Fixed
- Stop returning a value from command constructors
- Add `int` return type to CLI command `execute()` methods for Symfony Console compatibility

## [2.2.7] - 22 October 2025
### Fixed
- Change virtual type ending with Logger to prevent DI debug message
- PHP 8.4 compat
- Fix issue with rule not found by any matcher

## [2.2.6] - 14 August 2025
### Fixed
- Better fix

## [2.2.5] - 14 August 2025
### Fixed
- PHP 8.4 compat

## [2.2.4] - 11 April 2024
### Fixed
- Removed helper

## [2.2.3] - 11 April 2024
### Fixed
- Bug when no rules are matched by any matcher

## [2.2.2] - 9 April 2024
### Fixed
- Compat psr/log with Magento 2.4.7
- Rename Match/ folder to RuleMatch/ for PHP 8.2 compat

## [2.2.1] - 8 April 2028
- Failed release

## [2.2.0] - 16 April 2022
### Fixed
- PHP 8 compatibility (and therefore Magento 2.4.4)

## [2.1.5] - 16 March 2022
### Fixed
- Converted InstallSchema into DB schema XML

### Removed
- Remove deprecated unit tests

## [2.1.4] - 10 March 2022
### Removed
- Removed unneeded module version
- Remove button dep with CMS module

## [2.1.3] - 9 March 2022
### Fixed
- Fix broken namespace
>>>>>>> bd20f5d4773b621e93f13932581e6b2fc85fb677

## [2.1.2] - 2 March 2022
### Fixed
- Remove dep with SalesBlock2ByEmail module

## [2.1.1] - 2 March 2022
### Fixed
- Remove PHP dep from composer
- Add required utility to core package

## [2.1.0] - 18 February 2021
### Fixed
- Code compliance with Magento PHPCS
- Fixed issue with Guest Checkout email not being properly picked up

### Added
- Added additional event observer to guarantee blocking of guest orders
- Debugging with `var/log/yireo_salesblock.log` file

## [2.0.4] - 24 November 2020
### Fixed
- Issue when checkout is accessed directly
- Removed deprecated observer
- Set items_count to 0 as well to force "no-items" in cart

## [2.0.3] - 29 July 2020
### Added
- Magento 2.4 compatibility

## [2.0.2] - 15 July 2019
### Added
- `config.xml` with default settings
- Handy methods in rule repository
- Strict typing in rule repository and interface
- Integration test for rule repository
- Integration test for rule helper with simulation of IP and email matching

## [2.0.1] - 4 July 2019
### Added
- Add KeepAChangeLog support
- Move configuration to separate **Yireo** section

## [2.0.0] - November 2018
### Added
- Magento 2.3 compatibility
- Major rewrite to decouple rules from main module

## [1.0.1] - August 2018
### Added
- Create separate Configuration class instead of using Helper
- Add message in grid when module is disabled through setting

## [1.0.0] - August 2018
### Added
- Public release
- Composer support

## [0.0.3] - June 2019
### Added
- Beta testing on limited sites
- Improved exception handling

## [0.0.2] - November 2017
### Added
- Main migration of functionality
- Setup UiComponents
- Basic Integration Tests

## [0.0.1] - September 2017
### Added
- First draft

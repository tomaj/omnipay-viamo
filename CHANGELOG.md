# Change Log
All notable changes to this project will be documented in this file.
Updates should follow the [Keep a CHANGELOG](http://keepachangelog.com/) principles.

## [Unreleased][unreleased]

## [4.0.1] - 2026-12-29

A security release for 4.x. It runs on the same PHP and dependency versions as 4.0.0.

### Security

* `purchase()` refuses a value that contains `*`, the field separator of the request string, with `Omnipay\Common\Exception\InvalidRequestException` instead of signing it (`rurl` is still escaped as before). Such values were accepted in 4.0.0: remove `*` from messages built from customer input.
* The return URL and webhook signatures are compared with `hash_equals()` in constant time; a webhook signature that is not a string is rejected.
* Merchant keys are redacted from stack traces: the `$secret` of `ViamoSign::sign()` and the value of `setKey1()`/`setKey2()` are marked `#[\SensitiveParameter]`. A key that is not a hexadecimal string still raises a PHP warning and signs as before, but the warning is now an `E_USER_WARNING` that does not carry the key. Values passed in an `initialize()` or `purchase([...])` array are not covered; set `zend.exception_ignore_args=On`.

## [4.0.0] - 2026-03-27

### Changed

* **BREAKING CHANGE**: Requires PHP 8.3 or newer (was 8.1) ([#11](https://github.com/tomaj/omnipay-viamo/pull/11)).
* **BREAKING CHANGE**: Requires `endroid/qr-code` 6 (was 5). If your application uses `endroid/qr-code` directly, upgrade it to 6 as well ([#11](https://github.com/tomaj/omnipay-viamo/pull/11)).
* Requires `symfony/http-client` ^7.4 as the HTTP client for Omnipay ([#11](https://github.com/tomaj/omnipay-viamo/pull/11)).

## [3.1.1] - 2024-01-05

### Fixed

* Installation on PHP 8.1: the `symfony/http-client` ^7.0 requirement added in 3.1.0 needs PHP 8.2, so it is removed again, and `composer.lock` is no longer committed ([#10](https://github.com/tomaj/omnipay-viamo/pull/10)).

## [3.1.0] - 2024-01-05

### Changed

* **BREAKING CHANGE**: Requires PHP 8.1 or newer and `endroid/qr-code` 5 (was 3). The QR code is rendered with endroid's `PngWriter`; the `qr_data` (base64 PNG) in the purchase response is unchanged ([#9](https://github.com/tomaj/omnipay-viamo/pull/9)).
* Requires `symfony/http-client` ^7.0 ([#9](https://github.com/tomaj/omnipay-viamo/pull/9)).

## [3.0.1] - 2020-11-03

### Changed

* Development dependency update (`symfony/http-foundation` 4.4.16); no change in the library code ([#3](https://github.com/tomaj/omnipay-viamo/pull/3)).

## [3.0.0] - 2019-02-20

### Changed

* **BREAKING CHANGE**: Requires `omnipay/common` 3 (was 2). Follow the Omnipay 3 upgrade guide (HTTP client, `Omnipay\Common\Http\ClientInterface`).

## [1.0.1] - 2018-08-13

### Added

* The webhook response for a successful payment includes the Viamo `payment_id`.

## [1.0.0] - 2018-06-14

Initial release. Omnipay 2 gateway for Viamo mobile payments (Slovakia):

* `purchase()` builds the signed Viamo payment request (`BID`, amount, currency, `VS`/`CS`/`SS`, `RPT`, `MSG`, return URL) and returns a QR code (`qr_data` as a base64 PNG, `qr_url` for Viamo's QR API) and an app link (`viamo://`, `viamo-staging://` in test mode).
* `completePurchase()` verifies the `responseString` returned to the return URL (BID and AES signature with `key1`).
* `webhook()` verifies Viamo's payment notification (signed with `key2`) and returns the variable symbol and notification id.

[unreleased]: https://github.com/tomaj/omnipay-viamo/compare/4.0.1...4.x
[4.0.1]: https://github.com/tomaj/omnipay-viamo/compare/4.0.0...4.0.1
[4.0.0]: https://github.com/tomaj/omnipay-viamo/compare/3.1.1...4.0.0
[3.1.1]: https://github.com/tomaj/omnipay-viamo/compare/3.1.0...3.1.1
[3.1.0]: https://github.com/tomaj/omnipay-viamo/compare/3.0.1...3.1.0
[3.0.1]: https://github.com/tomaj/omnipay-viamo/compare/3.0.0...3.0.1
[3.0.0]: https://github.com/tomaj/omnipay-viamo/compare/1.0.1...3.0.0
[1.0.1]: https://github.com/tomaj/omnipay-viamo/compare/1.0.0...1.0.1
[1.0.0]: https://github.com/tomaj/omnipay-viamo/releases/tag/1.0.0

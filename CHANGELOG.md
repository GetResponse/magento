# Changelog

## [22.0.0]
### Feat
- Separated API permissions: all GetResponse API endpoints now require the `GetResponse Integration API` permission

**Important:** if your GetResponse integration uses Resource Access `Custom`
(System > Extensions > Integrations > API), select `GetResponse Integration API` after the upgrade.

## [21.8.0]
### Feat
- Improved validation of configuration updates
### Fix
- Use the storefront final price and regular previous price in product payloads

## [21.7.0]
### Feat
- Added product availability change tracking and the `updatedSince` parameter to the product availability endpoint

## [21.6.0]
### Feat
- Added store-scoped product availability settings (disabled by default)

## [21.5.0] - 2026-11-04
### Feat
- Added an API endpoint for retrieving product salability for a given store
  (resolved through Magento Inventory when enabled, legacy CatalogInventory otherwise).

## [21.4.4] - 2026-11-17
### Fix
- Moved the WebConnect tracking code snippet to the beginning of `head.additional` (REC-974)

## [21.4.3] - 2026-09-21
### Feat
- Added store ID to the newsletter subscriber API response

## [21.4.2] - 2026-09-16
### Feat
- Added customer ID (`externalId`) to webconnect tracking code (`setUserId`)
- Added `visitor_uuid` to order webhooks

## [21.4.1] - 2026-09-04
### Feat
- Added a 3-second timeout for HTTP requests to prevent long-running API calls.
- Added a 2-second connection timeout for HTTP requests to fail faster when the remote service is unreachable.

## [21.4.0] - 2026-08-27
### Feat
- Added an API endpoint for retrieving active newsletter subscribers without associated customers from the website
  associated with a given store scope
### Fix
- Fixed handling of deleted products in order factory

## [21.3.0] - 2026-08-04
### Feat
- Added API endpoints for retrieving catalog rule product prices
- Added product price API
### Fix
- Fix cart/order webhooks gross price when discount used

## [21.2.0] - 2026-07-22
### Feat
- Add page context in HTML to improve tracking

## [21.1.1] - 2026-07-10
### Fix
- Added fix for packagist tag inconsistency

## [21.1.0] - 2026-07-03
### Feat 
- Added API endpoint for unsubscribing subscriber by scope and email
- Removed customer extension
- Fixed infinite loop when reloading customer section data and added type guard to JSON parsing
- Fixed configuration save timeouts by clearing the cache once instead of on every saved property
- CSS cleanup
- Frontend events improvements
- Cache configuration improvements

## [21.0.2] - 2026-04-15
### Fix
- Fixed passing null to string parameter

## [21.0.1] - 2026-03-04
### Feat
- Integration status page updated with more details

## [21.0.0] - 2025-12-31
### Feat
- Removed old plugin version

## [20.9.3] - 2025-12-11
### Fix
- Added limitation for description and images

## [20.9.2] - 2025-12-31
### Fix
- Fixed WebConnect's viewItem event

## [20.9.1] - 2025-11-18
### Fix
- Fixed output escaping in template files

## [20.9.0] - 2025-10-04
### Feat
- Added support for Hyva

## [20.8.2] - 2025-01-29
### Fix
- Fixed subscriber identification from customer

## [20.8.1] - 2024-11-15
### Feat
- Fixed deprecated JavaScript function usage

## [20.8.0] - 2024-09-17
### Feat
- added nonce support in javascript snippets for Magento >= 2.4.7

## [20.7.5] - 2024-04-17
### Fix
- fixed address parameters type casting

## [20.7.4] - 2024-04-02
### Fix
- fixed passing null to string paramter

## [20.7.3] - 2024-03-20
### Fix
- fixed JavaScript issues in Tracking Code

## [20.7.2] - 2024-01-18
### Fix
- fixed product variant status update 

## [20.7.1] - 2024-01-19
### Fix
- changes for Magento validator - fixed template cache

## [20.7.0] - 2023-11-30
### Feat
- added cart update and order create events to Tracking Code

## [20.6.2] - 2023-11-15
### Feat
- set plugin in new mode by default

## [20.6.1] - 2023-07-03
### Fix
- fixed github issue with missing product
- fixed product id passed to recommendation event
- fixed javascript analytics function usage


## [20.6.0] - 2023-07-03
### Feat
- handled product status and promo price in callbacks

## [20.5.12] - 2023-05-16
### Fix
- added recommendation events
- 
## [20.5.11] - 2023-05-16
### Fix
- added handle view product, view category, likedItem, unlikeItem events

## [20.5.10] - 2023-05-10
### Fix
- added fix for newsletter subscription - name should be sent with email address.

## [20.5.9] - 2023-03-16
### Fix
- Fixed product quantity retrieving from stock with stock item id in place of product id

## [20.5.8] - 2023-02-17
### Fix
- added backward compatibility for Monolog changes between version 1.x and 2.x

## [20.5.7] - 2022-07-10
### Fix
- added doctype for php8.1 compatibility

## [20.5.6] - 2022-07-06
### Fix
- fixed error of missing object in observer

## [20.5.5] - 2022-03-14
### Fix
- fixed error when editing customer in admin panel

## [20.5.4] - 2022-03-02
### Fix
- added fix for short description and description
- changed orderNo field to order_number

## [20.5.3] - 2021-12-13
### Fix
- added fix customer serialization

## [20.5.2] - 2021-10-26
### Fix
- added fix for product short description and description

## [20.5.1] - 2021-10-04
### Changed
- gitlab-ci

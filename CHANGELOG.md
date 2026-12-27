# Changelog

## 1.8.0

2026-12-26

- Improved accessibility
- Dropped support of MariaDB 10.5, minimum required version is now 10.11 or MySQL 8.0
- Compatibility with PHP 8.6
- Switched to ESI compatibility date 
  [2026-11-19](https://developers.eveonline.com/api-explorer?compatibility_date=2026-11-19)
- Switched removed ESI endpoints to the new [SDE](https://developers.eveonline.com/docs/services/static-data/)
- Docker image: 
  - updated from PHP 8.2 to 8.5
  - adjusted security related headers
- The `@selectize/selectize` multi-select widget has been replaced by `tom-select`.
- Updated libraries

## 1.7.0

2026-11-21

- "Current payout this month" has been changed to "Payouts in request month"
- Updated libraries

## 1.6.1

2026-10-21

- Important PHP security update for the Docker image
- Change CCP -> Fenris Creations

## 1.6.0

2026-01-11

- New: Compatibility with PHP 8.5.
- Change: Changed ESI compatibility date to 2025-12-16.
- Change: Merge pull request #2: Show Last Editor column on Approved page
- Fix: Moved inline styles to CSS.
- Fix: Fixed the text colour of deleted modifiers and other places.
- Updated libraries.

## 1.5.0

2025-11-01

- Display the total payouts for the current month of the division on the request details page.
- Updated libraries.

## 1.4.0

2025-09-17

- PHP 8.4 compatibility.
- Compatibility with the new ESI API versioning system (compatibility date).
- Updated libraries.

## 1.3.2

2024-08-15

- Added arm64 Docker image.

## 1.3.1

2024-08-15

- Added robots.txt.
- Improved error logging.
- Fixed a fatal error.

## 1.3.0

2024-07-21

- Increased minimum required PHP version to 8.1.0 (from 8.0.0).
- Updated screenshot of kill report.
- Replaced choices.js with selectize.
- Fix: MySQL database column for a kill mail was sometimes too small.  
- Fix: Added missing trailing slash to ESI killmail URL.
- Updated Node.js for development environment.

## 1.2.0

2023-07-01

- It is now configurable how modifiers are applied, see 
  [README.md - Further Configuration](README.md#further-configuration). The default configuration uses the old method.
- Updated libraries.

## 1.1.0

2023-05-27

- New: Added `EVE_SRP_SESSION_SECURE` environment variable to configure the secure flag for the session cookie.
- Change: Moved log directory to `storage/logs`.
- Fix: It is now possible to use decimal values for the base payout and absolute modifiers.
- Fix: Some ESI URLs did not work.
- Other small improvements.

## 1.0.0

2023-05-07

Initial release with the following features:

- Submit requests.
- Add comments to requests.
- Base payout with modifiers.
- Lists with open, in progress and approved requests.
- Search function for all requests.
- Admin UI to manage divisions and set their permissions.
- Various options to customise the installation (texts, logo).
- Included providers: ESI and [Neucore](https://github.com/tkhamez/neucore).
- Optional [zKillboard](https://github.com/zKillboard/zKillboard) integration.
- Support for MySQL, MariaDB and PostgreSQL.

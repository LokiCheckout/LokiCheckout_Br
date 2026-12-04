# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.1] - 03 December 2026
### Changed
- Added the `loki-checkout-category-country` Composer keyword and declared the dependencies needed to run the module’s tests.

### Fixed
- Brazilian Portuguese checkout now shows Rua, Número, Complemento, Bairro, CEP and Estado instead of English address labels.

## [1.0.0] - 26 November 2026
### Added
- Initial release: Brazil (BR) address support for the Loki Checkout
- Brazilian address labels for billing and shipping (Street, Number, Complement, Neighborhood, State)
- Postcode placeholder and input mask (99999-999) for Brazilian addresses
- Brazil-specific grid layout, with Number and Complement fields side by side

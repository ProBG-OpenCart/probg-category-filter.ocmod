# ProBG Category Filter

Version: 1.0.1

OCMOD extension for OpenCart 3 administration (Catalog > Categories).

## Features

- Partial category and ancestor-name search across the full catalog.
- Filter-aware pagination and category edit links.
- Bulgarian (bg, bg-bg) and English (en-gb) language files.
- No database schema or storefront changes.

## Installation

Create a ZIP archive containing `install.xml` and the `upload/` directory at its root, named `probg-category-filter-v1.0.1.ocmod.zip`. Upload it via Extensions > Installer, refresh Extensions > Modifications, clear the Twig cache, then open Catalog > Categories. No separate module activation is required.

For upgrades, remove the previous modification before installing the new package. Refresh modifications and verify both administration and storefront. Back up the store before deployment.

## Compatibility

Target: OpenCart 3.x.

The [compatibility workflow](../../actions/workflows/compatibility.yml) tests the original upstream files for OpenCart 3.0.0.0, 3.0.1.1, 3.0.2.0, 3.0.3.0–3.0.3.9, 3.0.4.0, 3.0.4.1 and 3.0.5.0 using PHP 7.4 and 8.3.

It checks OCMOD operation matches and generated PHP syntax, language keys, category and ancestor search with MariaDB fixtures, pagination, sorting, URL/filter persistence, literal wildcard escaping and empty/invalid input. The template is checked structurally; these tests use isolated controller dependencies and do not install or render a full store. See GitHub Actions for actual run results. Validate on a staging store before production installation, especially when other OCMOD extensions modify the category list.

## Download

[Latest release and installation ZIP](../../releases/latest)

## Changelog

### 1.0.1

- Remove incompatible OCMOD search operations for category add, delete and repair links.
- Retain filter state through the existing URL construction.

## Author

[ProBG Web Studio](https://probg.com)

## Support the project

[![Buy me a coffee](https://img.shields.io/badge/Buy%20me%20a%20coffee-Revolut-191C1F?logo=revolut&logoColor=white)](https://revolut.me/vtotev)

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

Target: OpenCart 3.x. Validate on a staging store before production installation, especially when other OCMOD extensions modify the category list.

## Changelog

### 1.0.1

- Remove incompatible OCMOD search operations for category add, delete and repair links.
- Retain filter state through the existing URL construction.

## Author

[ProBG Web Studio](https://probg.com)

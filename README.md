# ProBG Category Filter

Version: 1.0.0

OCMOD extension for OpenCart 3 administration (Catalog > Categories).

## Features

- Partial category and ancestor-name search across the full catalog.
- Filter-aware pagination and category edit links.
- Bulgarian (bg, bg-bg) and English (en-gb) language files.
- No database schema or storefront changes.

## Installation

Create a ZIP archive containing `install.xml` and the `upload/` directory at its root, named `probg-category-filter-v1.0.0.ocmod.zip`. Upload it via Extensions > Installer, refresh Extensions > Modifications, clear the Twig cache, then open Catalog > Categories. No separate module activation is required.

## Compatibility

Target: OpenCart 3.x. Validate on a staging store before production installation, especially when other OCMOD extensions modify the category list.

## Author

[ProBG Web Studio](https://probg.com)

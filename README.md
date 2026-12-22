# Wikibase EDTF

[![GitHub Workflow Status](https://img.shields.io/github/actions/workflow/status/ProfessionalWiki/WikibaseEdtf/ci.yml?branch=master)](https://github.com/ProfessionalWiki/WikibaseEdtf/actions?query=workflow%3ACI)
[![Latest Stable Version](https://poser.pugx.org/professional-wiki/wikibase-edtf/v/stable)](https://packagist.org/packages/professional-wiki/wikibase-edtf)
[![Download count](https://poser.pugx.org/professional-wiki/wikibase-edtf/downloads)](https://packagist.org/packages/professional-wiki/wikibase-edtf)
[![License](https://poser.pugx.org/professional-wiki/wikibase-edtf/license)](LICENSE)

[MediaWiki] extension that adds support for the [Extended Date/Time Format (EDTF) Specification][EDTF] to [Wikibase] via a new data type.

[Professional Wiki] created and maintains Wikibase EDTF. We provide [Wikibase hosting], [Wikibase development], and [Wikibase consulting].

Wikibase EDTF is an open-source project that was made possible with the financial support of the Luxembourg Ministry of Culture. Contributions are welcome!

You can find a demo of this extension at https://edtf.wikibase.wiki

- [Usage](#usage)
	- [Entering values](#entering-values)
	- [RDF export](#rdf-export)
- [Installation](#installation)
- [Running the tests](#running-the-tests)
- [Release notes](#release-notes)

## Usage

<a href="https://www.youtube.com/watch?v=U5ndjtuDPf8"><img src=".github/youtube.png" width="430px" title="Play video" /></a>

### Entering values

Wikibase EDTF corrects [spaces next to separators, letter case, and `?~`][EDTF normalizing] in values that are typed or
written through the Action API: `[2020, 2021]` is stored as `[2020,2021]`, `20xx` as `20XX`, and `1950?~` as `1950%`. It
refuses other values that are not valid EDTF, such as `-2` (2 BCE or 3 BCE).

This needs version 4.1 or later of the EDTF library, which Composer installs on PHP 8.2 or later. Version 3.x of the
library accepts more values, and none are corrected.

Values stored before in such a form keep their text until someone edits their statement in the user interface, which
corrects them. Until then, the page shows a readable date next to that text, and the RDF export contains valid EDTF.

On Wikibase 1.40 and 1.41, only typed values are corrected, and an edit that keeps such an old value is refused.

### RDF export

Wikibase EDTF gives its value to the native RDF export mechanism using the datatypes xsd:EDTF datatype (e.g. "1867-05-26"^^xsd:edtf) and xsd:dateTime. For the latter datatype it turns EDTF values into standard Wikibase time (xsd:dateTime) values. Because Wikibase time values are a lot less expressive, the EDTF values are simplified in this process:

* `EDTF date or time`: Precision and time zone are retained. Qualifications and unspecified digits are discarded.
* `EDTF Set`: Each date in the set is exported.
* `EDTF Season`: One date for each month is exported, each having month precision.
* `EDTF Interval`: Nothing is exported (since there does not seem to be a reasonable default).

For cases where multiple dates are put in the RDF export, like with seasons and sets, there is nothing in the RDF indicating these values logically belong together.

If you can read PHP, you can see the simplification code in [TimeValueBuilder.php](src/Services/TimeValueBuilder.php).

## Apparent duplicate results using SPARQL / Blazegraph
Because EDTF exposes the values as both xsd:edtf and a dumbed down xsd:dateTime you will get two values when querying properties with this datatype. using a filter in your SPARQL query can remove the value that you are not interested in:

```
FILTER ( datatype(?date) = xsd:edtf ) #shows only the raw EDTF string from the query results, in this case ?date
```
```
FILTER ( datatype(?date) = xsd:dateTime ) #shows only the dumbed down EDTF strings from the query results, in this case ?date
```
note that if you are using OPTIONAL on the property, then you need to move the FILTER within the OPTIONAL statement.

## Installation

Platform requirements for the latest version:

* [PHP] 7.4 or later, including PHP 8.x, tested up to PHP 8.4
* [MediaWiki] 1.40 up to 1.47
* [Wikibase Repository] compatible with your MediaWiki version

See the [release notes](#release-notes) for more information on the different versions of this extension.

The recommended way to install Wikibase EDTF is using [Composer] with
[MediaWiki's built-in support for Composer][Composer install].

On the commandline, go to your wiki's root directory. Then run these two commands:

```shell script
COMPOSER=composer.local.json composer require --no-update professional-wiki/wikibase-edtf:^3.0.0
```
If you have MediaWiki 1.39, 1.38, or 1.37, use `^2.0.0`. If you have MediaWiki 1.36 or earlier, use `^1.2.0`.

```shell script
composer update professional-wiki/wikibase-edtf --with-dependencies --no-dev -o
```

**Enabling the extension**

Then enable the extension by adding the following to the bottom of your wiki's "LocalSettings.php" file:

```php
wfLoadExtension( 'WikibaseEdtf' );
```

You can verify the extension was enabled successfully by opening your wiki's "Special:Version" page in your browser.

## Running the tests

* PHP tests on MediaWiki 1.45 or earlier: `php tests/phpunit/phpunit.php -c extensions/WikibaseEdtf/`
* PHP tests on MediaWiki 1.46 or later: `composer phpunit -- extensions/WikibaseEdtf/tests/`

## Release notes

### Version 3.2.0 - TBD

* Added [correction of values that are almost valid EDTF](#entering-values): `[2020, 2021]` is now stored as
  `[2020,2021]`, and `20xx` as `20XX`
* Fixed such values, when stored before, showing no humanization, exporting no `xsd:dateTime`, and blocking edits that
  keep them with EDTF 4.x. You no longer need to correct them before upgrading from EDTF 3.x. Other values that EDTF 4.x
  rejects, such as `12` and `1950 ?`, still need [correcting](#version-310---2026-12-17)
* Changed the RDF export to contain valid EDTF for such values
* Raised the minimum EDTF 4.x version to 4.1. Run `composer update` with `--with-dependencies` to update EDTF as well

### Version 3.1.1 - 2026-12-19

* Added support for MediaWiki and Wikibase 1.45, 1.46, and 1.47

### Version 3.1.0 - 2026-12-17

* Added support for [EDTF 4.x][EDTF 4 release notes], which Composer installs on PHP 8.2 or later. To stay on EDTF 3.x, also require `professional-wiki/edtf:^3.2.0` in `composer.local.json`. With EDTF 4.x:
	* Some values are no longer valid, such as `[2020, 2021]` (space), `12` (fewer than four digits) and `20xx` (lowercase). Correct them before upgrading, here to `[2020,2021]`, `0012` and `20XX`: statements that still have them show no humanization, export no `xsd:dateTime`, and reject any edit that keeps the value
	* In most languages other than English, some humanizations that were translated appear in English until translations arrive in EDTF 4.x updates
	* Southern Hemisphere seasons export other months to RDF: `2001-29` is now September to November instead of March to May
* Raised the minimum EDTF version from 2.0 to 3.2
* Fixed unknown years (`XXXX`) being exported to RDF as year 0
* Translation updates

### Version 3.0.0 - 2025-07-10

* Raised minimum MediaWiki and Wikibase versions from 1.37 to 1.40
* Added support for MediaWiki and Wikibase 1.44

### Version 2.1.2 - 2025-07-08

* Added support for MediaWiki and Wikibase 1.40, 1.41, 1.42, and 1.43
* Translation updates

### Version 2.1.1 - 2023-03-31

* Added support for MediaWiki and Wikibase 1.38 and 1.39
* Translation updates

### Version 2.1.0 - 2023-01-18

* Added support for EDTF 3.x, which brings improved humanizations
* Translation updates

### Version 2.0.1 - 2022-03-26

* Added missing messages for Special:ListDatatypes

### Version 2.0.0 - 2022-01-23

* Added support for MediaWiki and Wikibase 1.37
* Raised minimum MediaWiki and Wikibase versions to 1.37

### Version 1.2.0 - 2021-04-28

* Improved humanization of sets
* Improved validation of intervals and sets
* Fixed DoS vector

### Version 1.1.0 - 2021-04-04

* Added plain EDTF value to RDF output

### Version 1.0.0 - 2021-03-19

* Initial release for MediaWiki/Wikibase 1.35 ([Release announcement], [Demo video])
* EDTF datatype with
  	* Support for EDTF levels 0, 1 and 2
	* Input validation
	* Display of humanized and internationalized version in the reading UI
	* RDF export (using standard Wikibase dates) for most values

[Professional Wiki]: https://professional.wiki
[EDTF]: https://www.loc.gov/standards/datetime/
[EDTF normalizing]: https://github.com/ProfessionalWiki/EDTF#normalizing
[EDTF 4 release notes]: https://github.com/ProfessionalWiki/EDTF#version-400---2026-12-17
[Wikibase]: https://wikibase.consulting/what-is-wikibase/
[Wikibase hosting]: https://professional.wiki/en/hosting/wikibase
[Wikibase development]: https://professional.wiki/en/wikibase-software-development
[Wikibase consulting]: https://wikibase.consulting/
[MediaWiki]: https://www.mediawiki.org
[PHP]: https://www.php.net
[Wikibase Repository]: https://www.mediawiki.org/wiki/Extension:Wikibase_Repository
[Composer]: https://getcomposer.org
[Composer install]: https://professional.wiki/en/articles/installing-mediawiki-extensions-with-composer
[Release announcement]: https://wikibase.consulting/wikibase-edtf/
[Demo video]: https://www.youtube.com/watch?v=U5ndjtuDPf8

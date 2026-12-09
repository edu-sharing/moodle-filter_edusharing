# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).


## [11.0.6] - 2026-12-09

### Added

- Objects without a usage, in courses restored by local_edusharing_webservice, are rendered with
  the current user's ticket, so the repository checks that user's own permissions. A user without
  read permission sees a notice instead of the object. Requires mod_edusharing 11.0.12.

### Fixed

- The legacy fallback for objects without a usage id is called with the course id again.

### Changed

- Code style: blank line after the file header of filter.php (PSR12.Files.FileHeader).

## [11.0.5] - 2026-11-02

### Fixed

- Widgets are shown again in a text that follows an earlier text with embedded objects but no
  widget. The widget scripts were only loaded together with the object scripts, once per page, so
  they were never loaded when the first text with objects on the page had no widget.
- Embedded objects show mod_edusharing's notice for an object that cannot be loaded while the
  repository is unreachable, instead of a broken preview image.

### Changed

- Bumped the Moodle version in the CI pipeline to 5.3

## [11.0.4] - 2026-10-12

### Fixed

- The stylesheet of the rendering service is no longer requested from the repository on every
  Moodle page.
- Embedded objects whose title contains double quotes are rendered again instead of showing only
  their preview image. Requires mod_edusharing 2026093000 or later.

## [11.0.3] - 2026-09-18

### Fixed

- Non-ascii attributes of an inline object are read as utf-8 again. Without a charset hint the
  parser treats the markup as ISO-8859-1, which reached the legacy rendering proxy as a mangled
  title
- Widget placeholders are rendered again: the whitelist of custom elements held a widget type
  instead of the element name the editor stores, so every placeholder was skipped. The widget
  type is now validated on its own attribute, accepting both "content-teaser" and
  "wlo-content-teaser".

## [11.0.2] - 2026-09-07

### Fixed

- Applied isolation for potentially conflicting js libraries.

## [11.0.1] - 2026-07-09

### Changed

- Switched from AMD to ESM for Rendering Service 2 web component

### [11.0.0] - 2026-06-16

## Changed

- Moved rendering logic to the ES activity plugin
- Bumped the Moodle branch to 5.2 in gitlab CI pipeline
- Major security audit and code overhaul

### [10.2.1] - 2026-02-27

## Changed

- Bumped the MYSQL version in the CI pipeline to 9.6.0
- Bumped the Moodle version in the CI pipeline to 5.1
- Ensured compatibility with Moodle 5.1

## Fixed

- Fixed typo in version number

### [10.2.0] - 2026-02-20

## Added

- Filter can now detect and render embedded Edu-Sharing widgets

### [10.1.2] - 2026-01-26

## Fixed

- Link to Edu-Sharing repository now uses the rendering proxy

## Changed

- Plugin now requires Moodle 4.5.0 or higher

### [10.1.1] - 2025-12-09

## Added

- Version parameter added to secured node AJAX call

## Fixed

- Code style now matches updated moodle criteria

### [10.1.0] - 2025-10-08

## Added

- Improved styling for Rendering 2
- Proper preview handling for Rendering 2
- Proper user handling for Rendering 2

## Fixed

- Serviceworker script no longer requires login
- Rendering 2 web component now uses the correct base url for chunks

### [10.0.1] - 2025-09-18

## Fixed

- Missing caption could lead to crashes

## Removed

- Non-module JS fallback is no longer necessary for courses using format_tiles and has been removed

### [10.0.0] - 2025-07-14

## Added

- Compatibility with ES-Repository versions >=10 (new Rendering Service 2)

## Changed

- Bumped the PHP version in the CI pipeline to 8.4
- Bumped the MYSQL version in the CI pipeline to 9.3.0
- Bumped the Moodle version in the CI pipeline to 5.0
- Ensured compatibility with Moodle 5.0

## [9.0.0] - 2025-01-07

### Added

- French translation file

## [8.1.4] - 2024-11-07

### Changed

- Refactored code for compatibility with Moodle 4.5

## [8.1.3] - 2024-07-17

### Fixed

- Potential parsing error in filter logic caused by imprecise regular expressions

## [8.1.2] - 2024-05-17

### Fixed

- If fetching the usage id fails the filter now defaults to the old legacy logic to fetch the snippet

## [8.1.1] - 2024-05-15

### Fixed

- Objects embedded without usage id (before 2022) are now displayed correctly

## [8.1.0] - 2024-05-02

### Changed

- Major refactoring to update plugin to current Moodle CI requirements

### Added

- GitLab CI pipeline including Moodle CI checks

### Fixed

- Missing query parameters do no longer cause type error on object conversion

## [8.0.4] - 2024-04-02

### Removed

- Event listener for metadata info button removed (logic is now in a script in rendering service)

## [8.0.3] - 2024-01-14

### Changed

- Refactored code and doc blocks to conform with moodle guidelines
- Refactored code to use new ES API node methods

### Fixed

- Different PHP versions handle URLs which in turn have another URL as query parameter in different manners. 
While sometimes the query params of the latter are treated as singular entries in $GET, at other times the whole URL 
is one entry in $GET. This led to a bug where the resource id of an ES-object could not be retrieved.

## [8.0.2] - 2023-11-17

### Added

- Compatibility with new Edu-Sharing TinyMCE plugin
- Compatibility with version 8.0.3 of the edu-sharing activity module

### Changed

- Refactored code and doc blocks to conform with moodle guidelines

## [8.0.1] - 2023-11-17

### Removed

- Compatibility with legacy ES Tiny-Editor-Plugin

##  [8.0.0] - 2023-10-01

### Added

- Unit test folder and unit test classes
- Compatibility with version 8.0.0 of the edu-sharing activity module

### Removed

- Unnecessary classes which were added to various DOM nodes related to embedded edu-sharing objects

### Fixed

- Duplicated captions of embedded edu-sharing objects

### Changed

- Major refactoring in order to match updated moodle criteria as well as to facilitate unit testing

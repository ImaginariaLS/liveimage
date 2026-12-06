# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2026-12-06

PHP 8.2 compatibility release.

### Fixed

- `resize()` and `crop()` no longer throw `ValueError` on GIF images
  without transparency: `imagecolorsforindex()` is skipped when
  `imagecolortransparent()` returns `-1`.
- `setImage()` and `destroy_all()` no longer throw `TypeError` on PHP 8;
  the former validates that the argument is a `GdImage` (or a legacy
  `resource`), the latter guards against a `null` image.
- `crop()` and `resize()` now reject non-positive dimensions with
  `false` and error code `1` instead of throwing `ValueError` from
  `imagecreatetruecolor()`.
- `ttf_text()` no longer emits `Undefined array key "locate"` and no
  longer passes `null` as a color when `set_color()` was not called.
- `watermark()` returns `false` when the TrueType font cannot be opened
  instead of emitting warnings and reading offsets from `false`.
- `getimagesize()` warnings are suppressed for missing or invalid files
  in the constructor and `paste_image()`.

### Changed

- `composer.json` now requires `php >= 8.0`.
- Image dimensions and crop offsets are cast to `int`, removing
  float-to-int deprecations introduced in PHP 8.1.
- `round_corners()` casts line coordinates to `int`, removing ~66
  deprecations per call.

### Added

- PHPUnit regression suite (`tests/LiveImageTest.php`, 24 tests /
  60 assertions) with runtime-generated image fixtures, PHPUnit
  configuration and the `composer test` script.

## [1.0.0] - 2022-05-29

- Initial release.

[2.0.0]: https://github.com/ImaginariaLS/liveimage/compare/v1.0.0...v2.0.0
[1.0.0]: https://github.com/ImaginariaLS/liveimage/releases/tag/v1.0.0

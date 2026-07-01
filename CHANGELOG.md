# Changelog

## 2.2.0

- Added `ApiErrorCode` and richer `ApiException` helpers for URL/target policy
  failures: `invalid_url`, `unsupported_target`, and `target_not_allowed`.
- Added typed browser request-guard telemetry DTOs and
  `ScreeningJobInfo::browserSecurityPolicy()`.
- Improved plain-text API error handling.

## 2.1.0

- Added typed `getAccount()` support for `GET /v1/account`.
- Added account, billing, point pricing, usage overview, and capability DTOs.
- Documented point-based billing behavior and HTTP `402 Payment Required` for insufficient balances.

## 2.0.0

- Prepared the SDK for the public Packagist release that supersedes the earlier 1.x API.
- Removed the manual Composer `version` field; release identity must come from git tags such as `v2.0.0`.
- Changed the package license to MIT.
- Added Packagist/GitHub metadata, development dependencies, PHPUnit configuration, PHPStan configuration, and SDK contract tests.
- Updated artifact downloads for the current `https://cdn.sitescreen.io/a/<type>/<id>.<ext>` alias scheme.
- Removed earlier bare file-name artifact downloads from the public SDK surface.
- Marked API-deferred features as `NotImplementedYetException`: document `pdf:image` and document signature/seal blocks.
- Aligned SDK-side validation with public API limits for render timeouts, full-page height, PDF scale, and credential-free URLs.
- Removed DTOs from the earlier API surface.

## 0.4.1

- Switched the default public artifact base URL to `https://cdn.sitescreen.io`.
- Kept provider-specific object storage URLs as implementation details.

## 0.4.0

- Added typed `AiVerdict` and `AiClassification` DTOs for the normalized multi-axis AI verdict schema.
- Added `ScreeningJobInfo::aiVerdict()` and `ScreeningJobInfo::aiClassification()` helpers.
- Kept the full screening report available as a raw array while the broader report schema continues to evolve.

## 0.3.0

- Switched the client to the current SiteScreen API and `Authorization: Bearer` authentication.
- Added full website screening methods for sync wait and async job polling.
- Added URL render methods for viewport PNG, full-page PNG/JPEG, regular PDF and document-style PDF.
- Added public artifact URL download support with broader artifact file-name handling.
- Added typed DTOs for render results, artifacts, screening limits, render limits and API identity.
- Added temporary `NotImplementedYetException` guards for API-deferred document signature/seal blocks.

## 1.0.0

- Initial prototype release for the earlier API.

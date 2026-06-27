# Changelog

## 0.3.0

- Switched the client to the Rust-first SiteScreen API and `Authorization: Bearer` authentication.
- Added full website screening methods for sync wait and async job polling.
- Added URL render methods for viewport PNG, full-page PNG/JPEG, regular PDF and document-style PDF.
- Added R2/public artifact URL download support with broader artifact file-name handling.
- Added typed DTOs for render results, artifacts, screening limits, render limits and API identity.
- Marked raw HTML rendering methods and signature/seal blocks as `NotImplementedYetException` for the current backend milestone.

## 1.0.0

- Initial prototype release for the retired render-only API.

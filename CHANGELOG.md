# Changelog

All notable changes to this project are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project adheres to
[Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- `IndexNow` client with single (`submit()`) and batch (`submitMany()`) submissions.
- Automatic splitting of large batches into requests of at most 10,000 URLs.
- `Key` value object with validation, random generation and verification file helpers.
- `IndexNow::verifyKeyFile()` to check that the key file is served correctly.
- URL validation, de-duplication and percent-encoding of non-ASCII characters.
- `SubmissionResult`, `ResponseStatus` and `SubmissionException` for typed result handling.
- `Endpoint` enum with the known search engine endpoints.
- `Transport` interface with a cURL based default implementation.

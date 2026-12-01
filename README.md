# Webrium IndexNow

A lightweight, dependency-free PHP client for the [IndexNow](https://www.indexnow.org) protocol.
Tell participating search engines (Bing, Yandex, Naver, Seznam, Yep and others) about new, updated or
deleted pages the moment they change, instead of waiting for them to be crawled.

- Single and batch submissions (automatic splitting at 10,000 URLs per request)
- Key generation and verification-file helpers
- URL validation, de-duplication and percent-encoding of non-ASCII paths
- Typed results and status codes, with optional exceptions
- Swappable HTTP transport (cURL by default) and a network-free test double pattern
- PHP 8.1+, framework independent

> **Note:** Google does not support IndexNow. Keep submitting your sitemap to Google Search Console.

## Installation

```bash
composer require webrium/indexnow
```

Requirements: PHP 8.1 or higher and `ext-json`. The bundled transport uses `ext-curl`; it is not needed
if you provide your own [transport](#custom-transport).

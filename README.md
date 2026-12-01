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

## Quick start

```php
use Webrium\IndexNow\IndexNow;

$indexNow = new IndexNow(
    host: 'example.com',
    key: 'your-indexnow-key',
);

$result = $indexNow->submit('https://example.com/blog/my-new-post');

if ($result->isSuccessful()) {
    echo 'Submitted!';
}
```

## Setting up the key

IndexNow proves that you own a site through a key file served from your own domain.

1. Generate a key (8 to 128 characters: letters, digits and dashes):

   ```php
   use Webrium\IndexNow\Key;

   $key = Key::generate();   // 32 hexadecimal characters by default
   ```

2. Publish the key file in your web root, so that `https://example.com/<key>.txt` returns the key:

   ```php
   $key->writeFile('/var/www/example.com/public');
   ```

3. Store the key (for example in your `.env`) and reuse it. Never generate a new key for every request.

4. Optionally verify the setup once after deploying:

   ```php
   $indexNow = new IndexNow('example.com', $key);

   if (!$indexNow->verifyKeyFile()) {
       echo 'The key file is not reachable at ' . $indexNow->keyFileUrl();
   }
   ```

If the key file lives somewhere else, pass its public URL:

```php
$indexNow = new IndexNow(
    host: 'example.com',
    key: $key,
    keyLocation: 'https://example.com/files/' . $key->fileName(),
);
```

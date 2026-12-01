<?php

declare(strict_types=1);

namespace Webrium\IndexNow;

/**
 * Well-known IndexNow endpoints.
 *
 * Every participating search engine shares submitted URLs with the others, so
 * a single submission to any endpoint is normally enough. The generic
 * `IndexNow` endpoint is the recommended default.
 */
enum Endpoint: string
{
    case IndexNow = 'https://api.indexnow.org/indexnow';
    case Bing = 'https://www.bing.com/indexnow';
    case Yandex = 'https://yandex.com/indexnow';
    case Naver = 'https://searchadvisor.naver.com/indexnow';
    case Seznam = 'https://search.seznam.cz/indexnow';
    case Yep = 'https://indexnow.yep.com/indexnow';

    public function url(): string
    {
        return $this->value;
    }
}

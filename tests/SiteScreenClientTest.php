<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\Tests;

use PHPUnit\Framework\TestCase;
use SiteScreen\SiteRenderer\Exception\ValidationException;
use SiteScreen\SiteRenderer\SiteScreenClient;

final class SiteScreenClientTest extends TestCase
{
    public function testDownloadByBareFileNameIsRejected(): void
    {
        $client = new SiteScreenClient(apiKey: 'test-key');

        $this->expectException(ValidationException::class);

        $client->downloadFile('artifact.png');
    }

    public function testConstructorRejectsApiBaseUrlCredentials(): void
    {
        $this->expectException(ValidationException::class);

        new SiteScreenClient(apiKey: 'test-key', apiBaseUrl: 'https://user:pass@api.sitescreen.io');
    }
}

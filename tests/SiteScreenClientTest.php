<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use SiteScreen\SiteRenderer\DTO\ScreenUrlWaitRequest;
use SiteScreen\SiteRenderer\Exception\ApiErrorCode;
use SiteScreen\SiteRenderer\Exception\ApiException;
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

    public function testGetAccountMapsBillingAndUsagePayload(): void
    {
        $payload = [
            'ok' => true,
            'apiKey' => [
                'id' => 'key_example_01',
                'name' => 'Example API key',
                'prefix' => 'sdk_example_',
                'scopes' => ['screen:write', 'render:write'],
                'admin' => false,
            ],
            'owner' => [
                'id' => 'owner_example_01',
            ],
            'billing' => [
                'enabled' => true,
                'accountId' => 'owner_example_01',
                'planId' => 'standard',
                'status' => 'active',
                'currency' => 'points',
                'creditLimitPoints' => 1_000_000_000,
                'balancePoints' => 999_999_980,
                'remainingPoints' => 999_999_980,
                'spentPoints' => 20,
                'refundedPoints' => 0,
                'updatedAtMs' => 1_782_600_000_000,
                'pricing' => [
                    'screenPoints' => 10,
                    'renderPoints' => 5,
                ],
            ],
            'usage' => [
                'enabled' => true,
                'requestsTotal' => 2,
                'requestsToday' => 2,
                'lastRequestAtMs' => 1_782_600_000_000,
                'artifactCount' => 1,
                'artifactBytes' => 12345,
                'totalDurationMs' => 4567,
                'totalAiRoundtripMs' => 890,
                'byRequestKind' => [
                    ['requestKind' => 'screen', 'requests' => 2],
                ],
                'byResultStatus' => [
                    ['resultStatus' => 'success', 'requests' => 1],
                    ['resultStatus' => 'accepted', 'requests' => 1],
                ],
            ],
            'capabilities' => [
                'screening' => true,
                'renderUrl' => true,
                'renderHtml' => true,
                'artifactCdn' => true,
            ],
        ];
        $mock = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode($payload, JSON_THROW_ON_ERROR)),
        ]);
        $client = new SiteScreenClient(
            apiKey: 'test-key',
            httpClient: new Client(['handler' => HandlerStack::create($mock)])
        );

        $account = $client->getAccount();

        self::assertTrue($account->ok);
        self::assertSame('key_example_01', $account->apiKey->id);
        self::assertSame('owner_example_01', $account->ownerId);
        self::assertSame(999_999_980, $account->billing->balancePoints);
        self::assertSame(10, $account->billing->pricing->screenPoints);
        self::assertSame(5, $account->billing->pricing->renderPoints);
        self::assertSame(2, $account->usage->requestsTotal);
        self::assertSame('screen', $account->usage->byRequestKind[0]->value);
        self::assertSame(2, $account->usage->byRequestKind[0]->requests);
        self::assertTrue($account->capabilities->renderHtml);
    }

    public function testApiExceptionClassifiesUrlPolicyErrors(): void
    {
        $mock = new MockHandler([
            new Response(
                403,
                ['Content-Type' => 'application/json'],
                json_encode([
                    'ok' => false,
                    'code' => 'target_not_allowed',
                    'error' => 'IP address 127.0.0.1 is not public',
                ], JSON_THROW_ON_ERROR)
            ),
        ]);
        $client = new SiteScreenClient(
            apiKey: 'test-key',
            httpClient: new Client(['handler' => HandlerStack::create($mock)])
        );

        try {
            $client->screenUrlAndWait(new ScreenUrlWaitRequest(url: 'https://127.0.0.1'));
            self::fail('Expected ApiException.');
        } catch (ApiException $e) {
            self::assertSame(403, $e->statusCode);
            self::assertSame('target_not_allowed', $e->apiCode);
            self::assertSame(ApiErrorCode::TargetNotAllowed, $e->knownApiCode());
            self::assertTrue($e->isUrlPolicyViolation());
            self::assertTrue($e->isTargetRejected());
            self::assertFalse($e->isAuthenticationError());
            self::assertSame('IP address 127.0.0.1 is not public', $e->getMessage());
        }
    }

    public function testApiExceptionUsesPlainTextResponseMessage(): void
    {
        $mock = new MockHandler([
            new Response(422, ['Content-Type' => 'text/plain'], 'plain validation error'),
        ]);
        $client = new SiteScreenClient(
            apiKey: 'test-key',
            httpClient: new Client(['handler' => HandlerStack::create($mock)])
        );

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('plain validation error');

        $client->screenUrlAndWait(new ScreenUrlWaitRequest(url: 'https://example.com'));
    }
}

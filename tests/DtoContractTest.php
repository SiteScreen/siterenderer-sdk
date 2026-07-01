<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer\Tests;

use PHPUnit\Framework\TestCase;
use SiteScreen\SiteRenderer\DTO\ContentType;
use SiteScreen\SiteRenderer\DTO\DocumentOptions;
use SiteScreen\SiteRenderer\DTO\DocumentPdfMode;
use SiteScreen\SiteRenderer\DTO\DocumentSignatureBlockOptions;
use SiteScreen\SiteRenderer\DTO\JobStatus;
use SiteScreen\SiteRenderer\DTO\PdfOptions;
use SiteScreen\SiteRenderer\DTO\RenderHtmlWaitRequest;
use SiteScreen\SiteRenderer\DTO\RenderLimits;
use SiteScreen\SiteRenderer\DTO\RenderMode;
use SiteScreen\SiteRenderer\DTO\RenderUrlWaitRequest;
use SiteScreen\SiteRenderer\DTO\RoutingInfo;
use SiteScreen\SiteRenderer\DTO\ScreeningJobInfo;
use SiteScreen\SiteRenderer\Exception\NotImplementedYetException;
use SiteScreen\SiteRenderer\Exception\ValidationException;

final class DtoContractTest extends TestCase
{
    public function testRenderUrlWaitRequestMatchesBackendPayloadShape(): void
    {
        $request = new RenderUrlWaitRequest(
            url: 'https://example.com/page',
            fullPage: true,
            contentType: ContentType::PDF,
            renderMode: RenderMode::DOCUMENT,
            pdfOptions: new PdfOptions(scale: 1.25),
            documentOptions: new DocumentOptions(
                headerTemplate: 'Example - Page {page}',
                footerTemplate: 'Rendered from {url}'
            ),
            limits: new RenderLimits(timeoutMs: 60_000, maxFullPageHeightPx: 20_000),
            maxWaitMs: 180_000
        );

        self::assertSame([
            'url' => 'https://example.com/page',
            'profile' => 'desktop-chromium',
            'fullPage' => true,
            'contentType' => 'pdf',
            'renderMode' => 'document',
            'limits' => [
                'timeoutMs' => 60_000,
                'maxFullPageHeightPx' => 20_000,
            ],
            'pdfOptions' => [
                'scale' => 1.25,
            ],
            'documentOptions' => [
                'colorMode' => 'color',
                'pdfMode' => 'text',
                'imageDpi' => 300,
                'printer' => [
                    'highContrastMode' => 'off',
                ],
                'headerTemplate' => 'Example - Page {page}',
                'footerTemplate' => 'Rendered from {url}',
            ],
            'maxWaitMs' => 180_000,
        ], $request->toArray());
    }

    public function testRenderHtmlWaitRequestSupportsBaseUrl(): void
    {
        $request = new RenderHtmlWaitRequest(
            html: '<!doctype html><html><body><h1>Hello</h1></body></html>',
            fullPage: false,
            contentType: ContentType::PNG,
            renderMode: RenderMode::PAGE,
            baseUrl: 'https://example.com/assets/',
            maxWaitMs: 120_000
        );

        $payload = $request->toArray();

        self::assertSame('https://example.com/assets/', $payload['baseUrl']);
        self::assertSame('png', $payload['contentType']);
        self::assertSame('page', $payload['renderMode']);
        self::assertSame(120_000, $payload['maxWaitMs']);
    }

    public function testDocumentImagePdfModeIsExplicitlyDeferred(): void
    {
        $this->expectException(NotImplementedYetException::class);

        (new DocumentOptions(pdfMode: DocumentPdfMode::IMAGE))->toArray();
    }

    public function testDocumentSignatureBlockIsExplicitlyDeferred(): void
    {
        $signature = new DocumentSignatureBlockOptions(
            imageDataUrl: 'data:image/png;base64,' . base64_encode(str_repeat('a', 64))
        );

        $this->expectException(NotImplementedYetException::class);

        (new DocumentOptions(signatureBlock: $signature))->toArray();
    }

    public function testRenderLimitsMatchBackendValidation(): void
    {
        $this->expectException(ValidationException::class);

        new RenderLimits(timeoutMs: 999);
    }

    public function testRenderFullPageLimitMatchesBackendValidation(): void
    {
        $this->expectException(ValidationException::class);

        new RenderLimits(maxFullPageHeightPx: 20_001);
    }

    public function testPdfScaleMatchesBackendValidation(): void
    {
        $this->expectException(ValidationException::class);

        new PdfOptions(scale: 2.01);
    }

    public function testUrlCredentialsAreRejectedClientSide(): void
    {
        $this->expectException(ValidationException::class);

        new RenderUrlWaitRequest(url: 'https://user:pass@example.com/');
    }

    public function testBrowserSecurityPolicyCanBeReadFromScreeningReport(): void
    {
        $job = new ScreeningJobInfo(
            jobId: '11111111-1111-4111-8111-111111111111',
            status: JobStatus::DONE,
            error: null,
            report: [
                'browser' => [
                    'securityPolicy' => [
                        'requestGuardEnabled' => true,
                        'allowedPorts' => [80, 443, 8080],
                        'blockedRequests' => [
                            [
                                'url' => 'http://127.0.0.1/admin',
                                'reason' => 'IP address 127.0.0.1 is not public',
                                'resourceType' => 'document',
                                'isNavigation' => true,
                            ],
                        ],
                    ],
                ],
            ],
            routing: new RoutingInfo(routedNode: 'node-1', nodeId: 'node-1')
        );

        $policy = $job->browserSecurityPolicy();

        self::assertNotNull($policy);
        self::assertTrue($policy->requestGuardEnabled);
        self::assertSame([80, 443, 8080], $policy->allowedPorts);
        self::assertSame('http://127.0.0.1/admin', $policy->blockedRequests[0]->url);
        self::assertSame('IP address 127.0.0.1 is not public', $policy->blockedRequests[0]->reason);
        self::assertTrue($policy->blockedRequests[0]->isNavigation);
    }
}

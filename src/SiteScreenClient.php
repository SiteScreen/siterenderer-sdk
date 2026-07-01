<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use SiteScreen\SiteRenderer\DTO\AccountApiKey;
use SiteScreen\SiteRenderer\DTO\AccountBilling;
use SiteScreen\SiteRenderer\DTO\AccountCapabilities;
use SiteScreen\SiteRenderer\DTO\AccountPricing;
use SiteScreen\SiteRenderer\DTO\AccountResponse;
use SiteScreen\SiteRenderer\DTO\AccountUsageBucket;
use SiteScreen\SiteRenderer\DTO\AccountUsageOverview;
use SiteScreen\SiteRenderer\DTO\ApiIdentity;
use SiteScreen\SiteRenderer\DTO\ArtifactRef;
use SiteScreen\SiteRenderer\DTO\ContentType;
use SiteScreen\SiteRenderer\DTO\DownloadedFile;
use SiteScreen\SiteRenderer\DTO\HealthResponse;
use SiteScreen\SiteRenderer\DTO\JobAcceptedResponse;
use SiteScreen\SiteRenderer\DTO\JobStatus;
use SiteScreen\SiteRenderer\DTO\PresetsResponse;
use SiteScreen\SiteRenderer\DTO\RenderHtmlRequest;
use SiteScreen\SiteRenderer\DTO\RenderHtmlWaitRequest;
use SiteScreen\SiteRenderer\DTO\RenderJobInfo;
use SiteScreen\SiteRenderer\DTO\RenderMode;
use SiteScreen\SiteRenderer\DTO\RenderResult;
use SiteScreen\SiteRenderer\DTO\RenderUrlRequest;
use SiteScreen\SiteRenderer\DTO\RenderUrlWaitRequest;
use SiteScreen\SiteRenderer\DTO\RoutingInfo;
use SiteScreen\SiteRenderer\DTO\ScreeningJobInfo;
use SiteScreen\SiteRenderer\DTO\ScreenUrlRequest;
use SiteScreen\SiteRenderer\DTO\ScreenUrlWaitRequest;
use SiteScreen\SiteRenderer\DTO\ViewportPreset;
use SiteScreen\SiteRenderer\DTO\WaitForRenderResult;
use SiteScreen\SiteRenderer\DTO\WaitForScreeningResult;
use SiteScreen\SiteRenderer\Exception\ApiException;
use SiteScreen\SiteRenderer\Exception\TransportException;
use SiteScreen\SiteRenderer\Exception\UnexpectedResponseException;
use SiteScreen\SiteRenderer\Exception\ValidationException;
use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Typed HTTP client for the SiteScreen API.
 */
final class SiteScreenClient
{
    private readonly string $apiBaseUrl;

    private readonly string $cdnBaseUrl;

    private readonly string $apiKey;

    private ?ClientInterface $resolvedClient = null;

    public function __construct(
        string $apiKey,
        string $apiBaseUrl = 'https://api.sitescreen.io',
        string $cdnBaseUrl = 'https://cdn.sitescreen.io',
        private readonly ?ClientInterface $httpClient = null
    ) {
        $this->apiKey = Assert::nonEmptyString($apiKey, 'apiKey');
        $this->apiBaseUrl = rtrim(Assert::httpUrl($apiBaseUrl, 'apiBaseUrl'), '/');
        $this->cdnBaseUrl = rtrim(Assert::httpUrl($cdnBaseUrl, 'cdnBaseUrl'), '/');
    }

    public function getHealth(): HealthResponse
    {
        $response = $this->request('GET', $this->apiUrl('/health'), withApiKey: false);
        $this->ensureStatus($response, [200, 503], 'Unexpected status for /health.');
        $payload = $this->decodeJsonObject($response['body']);

        return new HealthResponse(
            ok: $this->bool($payload, 'ok', false),
            service: $this->nullableString($payload, 'service'),
            version: $this->nullableString($payload, 'version'),
            raw: $payload
        );
    }

    public function getMe(): ApiIdentity
    {
        $response = $this->request('GET', $this->apiUrl('/v1/me'));
        $this->ensureStatus($response, [200], 'Unexpected status for /v1/me.');
        $payload = $this->decodeJsonObject($response['body']);

        $scopesRaw = $this->array($payload, 'scopes', []);
        $scopes = [];
        foreach ($scopesRaw as $scope) {
            if (!is_string($scope)) {
                throw new UnexpectedResponseException('Field "scopes" must be a list of strings.');
            }
            $scopes[] = $scope;
        }

        return new ApiIdentity(
            apiKeyId: $this->string($payload, 'apiKeyId'),
            ownerId: $this->string($payload, 'ownerId'),
            name: $this->string($payload, 'name'),
            keyPrefix: $this->string($payload, 'keyPrefix'),
            scopes: $scopes,
            admin: $this->bool($payload, 'admin', false),
            raw: $payload
        );
    }

    public function getAccount(): AccountResponse
    {
        $response = $this->request('GET', $this->apiUrl('/v1/account'));
        $this->ensureStatus($response, [200], 'Unexpected status for /v1/account.');

        return $this->mapAccountResponse(
            $this->decodeJsonObject($response['body']),
            $this->extractRouting($response['headers'])
        );
    }

    public function getRenderPresets(): PresetsResponse
    {
        $response = $this->request('GET', $this->apiUrl('/v1/render/presets'));
        $this->ensureStatus($response, [200], 'Unexpected status for /v1/render/presets.');

        $payload = $this->decodeJsonObject($response['body']);
        $presets = [];
        foreach ($payload as $name => $presetData) {
            if (trim($name) === '') {
                throw new UnexpectedResponseException('Preset name must be a non-empty string key.');
            }
            if (!is_array($presetData)) {
                throw new UnexpectedResponseException(sprintf('Preset "%s" must be an object.', $name));
            }
            $presets[$name] = new ViewportPreset(
                width: $this->int($presetData, 'width'),
                height: $this->int($presetData, 'height'),
                deviceScaleFactor: $this->int($presetData, 'deviceScaleFactor')
            );
        }

        return new PresetsResponse($presets, $this->extractRouting($response['headers']));
    }

    /**
     * Backward-compatible alias for the new render presets endpoint.
     */
    public function getPresets(): PresetsResponse
    {
        return $this->getRenderPresets();
    }

    public function screenUrl(ScreenUrlRequest $request): JobAcceptedResponse
    {
        $response = $this->request(
            method: 'POST',
            url: $this->apiUrl('/v1/screen'),
            jsonPayload: $request->toArray()
        );
        $this->ensureStatus($response, [200], 'Unexpected status for /v1/screen.');

        return $this->mapJobAcceptedResponse($this->decodeJsonObject($response['body']), $this->extractRouting($response['headers']));
    }

    public function screenUrlAndWait(ScreenUrlWaitRequest $request): WaitForScreeningResult
    {
        $response = $this->request(
            method: 'POST',
            url: $this->apiUrl('/v1/screen/wait'),
            jsonPayload: $request->toArray()
        );
        $this->ensureStatus($response, [200, 202], 'Unexpected status for /v1/screen/wait.');
        $routing = $this->extractRouting($response['headers']);
        $payload = $this->decodeJsonObject($response['body']);

        if ($response['status'] === 202) {
            $accepted = $this->mapJobAcceptedResponse($payload, $routing);

            return WaitForScreeningResult::queued($accepted->jobId, $routing);
        }

        return WaitForScreeningResult::completed($this->mapScreeningJobInfo($payload, $routing), $routing);
    }

    public function getScreeningJob(string $jobId): ScreeningJobInfo
    {
        $jobId = Assert::uuid($jobId, 'jobId');
        $response = $this->request('GET', $this->apiUrl('/v1/jobs/' . rawurlencode($jobId)));
        $this->ensureStatus($response, [200], 'Unexpected status for /v1/jobs/{jobId}.');

        return $this->mapScreeningJobInfo($this->decodeJsonObject($response['body']), $this->extractRouting($response['headers']));
    }

    /**
     * Backward-compatible alias for screening jobs.
     */
    public function getJob(string $jobId): ScreeningJobInfo
    {
        return $this->getScreeningJob($jobId);
    }

    /**
     * @return array<string, mixed>
     */
    public function getReport(string $jobId): array
    {
        $jobId = Assert::uuid($jobId, 'jobId');
        $response = $this->request('GET', $this->apiUrl('/v1/reports/' . rawurlencode($jobId)));
        $this->ensureStatus($response, [200], 'Unexpected status for /v1/reports/{jobId}.');

        return $this->decodeJsonObject($response['body']);
    }

    public function renderUrl(RenderUrlRequest $request): JobAcceptedResponse
    {
        $response = $this->request(
            method: 'POST',
            url: $this->apiUrl('/v1/render/url'),
            jsonPayload: $request->toArray()
        );
        $this->ensureStatus($response, [200], 'Unexpected status for /v1/render/url.');

        return $this->mapJobAcceptedResponse($this->decodeJsonObject($response['body']), $this->extractRouting($response['headers']));
    }

    public function renderUrlAndWait(RenderUrlWaitRequest $request): WaitForRenderResult
    {
        $response = $this->request(
            method: 'POST',
            url: $this->apiUrl('/v1/render/url/wait'),
            jsonPayload: $request->toArray()
        );
        $this->ensureStatus($response, [200, 202], 'Unexpected status for /v1/render/url/wait.');
        $routing = $this->extractRouting($response['headers']);
        $payload = $this->decodeJsonObject($response['body']);

        if ($response['status'] === 202) {
            $accepted = $this->mapJobAcceptedResponse($payload, $routing);

            return WaitForRenderResult::queued($accepted->jobId, $routing);
        }

        return WaitForRenderResult::completed($this->mapRenderJobInfo($payload, $routing), $routing);
    }

    public function getRenderJob(string $jobId): RenderJobInfo
    {
        $jobId = Assert::uuid($jobId, 'jobId');
        $response = $this->request('GET', $this->apiUrl('/v1/render/jobs/' . rawurlencode($jobId)));
        $this->ensureStatus($response, [200], 'Unexpected status for /v1/render/jobs/{jobId}.');

        return $this->mapRenderJobInfo($this->decodeJsonObject($response['body']), $this->extractRouting($response['headers']));
    }

    public function renderHtml(RenderHtmlRequest $request): JobAcceptedResponse
    {
        $response = $this->request(
            method: 'POST',
            url: $this->apiUrl('/v1/render/html'),
            jsonPayload: $request->toArray()
        );
        $this->ensureStatus($response, [200], 'Unexpected status for /v1/render/html.');

        return $this->mapJobAcceptedResponse($this->decodeJsonObject($response['body']), $this->extractRouting($response['headers']));
    }

    public function renderHtmlAndWait(RenderHtmlWaitRequest $request): WaitForRenderResult
    {
        $response = $this->request(
            method: 'POST',
            url: $this->apiUrl('/v1/render/html/wait'),
            jsonPayload: $request->toArray()
        );
        $this->ensureStatus($response, [200, 202], 'Unexpected status for /v1/render/html/wait.');
        $routing = $this->extractRouting($response['headers']);
        $payload = $this->decodeJsonObject($response['body']);

        if ($response['status'] === 202) {
            $accepted = $this->mapJobAcceptedResponse($payload, $routing);

            return WaitForRenderResult::queued($accepted->jobId, $routing);
        }

        return WaitForRenderResult::completed($this->mapRenderJobInfo($payload, $routing), $routing);
    }

    public function downloadFile(string $fileUrlOrPath): DownloadedFile
    {
        $resolvedUrl = $this->resolveFileUrl($fileUrlOrPath);
        $response = $this->request(
            method: 'GET',
            url: $resolvedUrl,
            withApiKey: false,
            extraHeaders: ['Accept' => '*/*']
        );
        $this->ensureStatus($response, [200], 'Unexpected status for artifact download.');

        $contentTypeHeader = $this->firstHeader($response['headers'], 'content-type') ?? 'application/octet-stream';
        $contentType = strtolower(trim(explode(';', $contentTypeHeader)[0]));
        $path = (string) (parse_url($resolvedUrl, PHP_URL_PATH) ?? '');
        $fileName = basename($path);
        if ($fileName === '' || $fileName === '.' || $fileName === '/') {
            throw new UnexpectedResponseException('Unable to resolve artifact file name from download URL.');
        }

        return new DownloadedFile(
            fileName: $fileName,
            contentType: $contentType,
            contents: $response['body'],
            sourceUrl: $resolvedUrl,
            routing: $this->extractRouting($response['headers'])
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function mapJobAcceptedResponse(array $payload, RoutingInfo $routing): JobAcceptedResponse
    {
        return new JobAcceptedResponse($this->string($payload, 'jobId'), $routing);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function mapScreeningJobInfo(array $payload, RoutingInfo $routing): ScreeningJobInfo
    {
        return new ScreeningJobInfo(
            jobId: $this->string($payload, 'jobId'),
            status: $this->jobStatus($payload),
            error: $this->nullableString($payload, 'error'),
            report: $this->nullableArray($payload, 'report'),
            routing: $routing,
            raw: $payload
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function mapRenderJobInfo(array $payload, RoutingInfo $routing): RenderJobInfo
    {
        $resultRaw = $this->nullableArray($payload, 'result');

        return new RenderJobInfo(
            jobId: $this->string($payload, 'jobId'),
            status: $this->jobStatus($payload),
            error: $this->nullableString($payload, 'error'),
            result: $resultRaw !== null ? $this->mapRenderResult($resultRaw) : null,
            routing: $routing,
            raw: $payload
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function mapRenderResult(array $payload): RenderResult
    {
        $contentTypeRaw = strtolower($this->string($payload, 'contentType'));
        $contentType = ContentType::fromApiValue($contentTypeRaw);
        if ($contentType === null) {
            throw new UnexpectedResponseException(sprintf('Unknown render contentType "%s".', $contentTypeRaw));
        }

        $renderModeRaw = strtolower($this->string($payload, 'renderMode'));
        $renderMode = RenderMode::tryFrom($renderModeRaw);
        if ($renderMode === null) {
            throw new UnexpectedResponseException(sprintf('Unknown renderMode "%s".', $renderModeRaw));
        }

        $artifactRaw = $this->nullableArray($payload, 'artifact');
        $errorsRaw = $this->array($payload, 'artifactErrors', []);
        $artifactErrors = [];
        foreach ($errorsRaw as $error) {
            if (is_string($error)) {
                $artifactErrors[] = $error;
            }
        }

        return new RenderResult(
            schemaVersion: $this->string($payload, 'schemaVersion'),
            jobId: $this->string($payload, 'jobId'),
            url: $this->string($payload, 'url'),
            inputKind: $this->string($payload, 'inputKind'),
            profile: $this->string($payload, 'profile'),
            contentType: $contentType,
            renderMode: $renderMode,
            artifact: $artifactRaw !== null ? ArtifactRef::fromArray($artifactRaw) : null,
            artifactBase64: $this->nullableString($payload, 'artifactBase64'),
            artifactErrors: $artifactErrors,
            metadata: $this->nullableArray($payload, 'metadata'),
            telemetry: $this->array($payload, 'telemetry', []),
            raw: $payload
        );
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function mapAccountResponse(array $payload, RoutingInfo $routing): AccountResponse
    {
        $apiKeyRaw = $this->array($payload, 'apiKey', []);
        $ownerRaw = $this->array($payload, 'owner', []);
        $billingRaw = $this->array($payload, 'billing', []);
        $usageRaw = $this->array($payload, 'usage', []);
        $capabilitiesRaw = $this->array($payload, 'capabilities', []);
        $pricingRaw = $this->array($billingRaw, 'pricing', []);

        return new AccountResponse(
            ok: $this->bool($payload, 'ok', false),
            apiKey: new AccountApiKey(
                id: $this->string($apiKeyRaw, 'id'),
                name: $this->string($apiKeyRaw, 'name'),
                prefix: $this->string($apiKeyRaw, 'prefix'),
                scopes: $this->stringList($apiKeyRaw, 'scopes'),
                admin: $this->bool($apiKeyRaw, 'admin', false)
            ),
            ownerId: $this->string($ownerRaw, 'id'),
            billing: new AccountBilling(
                enabled: $this->bool($billingRaw, 'enabled', false),
                accountId: $this->string($billingRaw, 'accountId'),
                planId: $this->string($billingRaw, 'planId'),
                status: $this->string($billingRaw, 'status'),
                currency: $this->string($billingRaw, 'currency'),
                creditLimitPoints: $this->int($billingRaw, 'creditLimitPoints'),
                balancePoints: $this->int($billingRaw, 'balancePoints'),
                remainingPoints: $this->int($billingRaw, 'remainingPoints'),
                spentPoints: $this->int($billingRaw, 'spentPoints'),
                refundedPoints: $this->int($billingRaw, 'refundedPoints'),
                updatedAtMs: $this->nullableInt($billingRaw, 'updatedAtMs'),
                pricing: new AccountPricing(
                    screenPoints: $this->int($pricingRaw, 'screenPoints'),
                    renderPoints: $this->int($pricingRaw, 'renderPoints')
                )
            ),
            usage: new AccountUsageOverview(
                enabled: $this->bool($usageRaw, 'enabled', false),
                requestsTotal: $this->int($usageRaw, 'requestsTotal'),
                requestsToday: $this->int($usageRaw, 'requestsToday'),
                lastRequestAtMs: $this->nullableInt($usageRaw, 'lastRequestAtMs'),
                artifactCount: $this->int($usageRaw, 'artifactCount'),
                artifactBytes: $this->int($usageRaw, 'artifactBytes'),
                totalDurationMs: $this->int($usageRaw, 'totalDurationMs'),
                totalAiRoundtripMs: $this->int($usageRaw, 'totalAiRoundtripMs'),
                byRequestKind: $this->accountUsageBuckets($this->array($usageRaw, 'byRequestKind', []), 'requestKind'),
                byResultStatus: $this->accountUsageBuckets($this->array($usageRaw, 'byResultStatus', []), 'resultStatus')
            ),
            capabilities: new AccountCapabilities(
                screening: $this->bool($capabilitiesRaw, 'screening', false),
                renderUrl: $this->bool($capabilitiesRaw, 'renderUrl', false),
                renderHtml: $this->bool($capabilitiesRaw, 'renderHtml', false),
                artifactCdn: $this->bool($capabilitiesRaw, 'artifactCdn', false)
            ),
            routing: $routing,
            raw: $payload
        );
    }

    /**
     * @param array<string, mixed>|list<mixed> $rows
     * @return list<AccountUsageBucket>
     */
    private function accountUsageBuckets(array $rows, string $labelKey): array
    {
        $buckets = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw new UnexpectedResponseException('Usage bucket must be an object.');
            }
            $buckets[] = new AccountUsageBucket(
                value: $this->string($row, $labelKey),
                requests: $this->int($row, 'requests')
            );
        }

        return $buckets;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function jobStatus(array $payload): JobStatus
    {
        $statusRaw = strtolower($this->string($payload, 'status'));

        return JobStatus::tryFrom($statusRaw) ?? JobStatus::UNKNOWN;
    }

    private function resolveFileUrl(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            throw new ValidationException('fileUrlOrPath must be a non-empty string.');
        }

        if (preg_match('~^https?://~i', $value) === 1) {
            return Assert::httpUrl($value, 'fileUrlOrPath');
        }

        if (str_starts_with($value, '/')) {
            return $this->cdnUrl($value);
        }

        throw new ValidationException('fileUrlOrPath must be an absolute URL or an absolute CDN path.');
    }

    private function apiUrl(string $path): string
    {
        return $this->apiBaseUrl . '/' . ltrim($path, '/');
    }

    private function cdnUrl(string $path): string
    {
        return $this->cdnBaseUrl . '/' . ltrim($path, '/');
    }

    /**
     * @param array<string, list<string>> $headers
     */
    private function extractRouting(array $headers): RoutingInfo
    {
        return new RoutingInfo(
            routedNode: $this->firstHeader($headers, 'x-sitescreen-routed-node'),
            nodeId: $this->firstHeader($headers, 'x-sitescreen-node-id')
        );
    }

    /**
     * @param array<string, list<string>> $headers
     */
    private function firstHeader(array $headers, string $name): ?string
    {
        $values = $headers[strtolower($name)] ?? null;
        if ($values === null || $values === []) {
            return null;
        }

        $first = trim((string) $values[0]);

        return $first !== '' ? $first : null;
    }

    /**
     * @param array{status:int,headers:array<string,list<string>>,body:string} $response
     * @param list<int> $expected
     */
    private function ensureStatus(array $response, array $expected, string $defaultMessage): void
    {
        if (in_array($response['status'], $expected, true)) {
            return;
        }

        throw $this->buildApiException($response, $defaultMessage);
    }

    /**
     * @param array{status:int,headers:array<string,list<string>>,body:string} $response
     */
    private function buildApiException(array $response, string $defaultMessage): ApiException
    {
        $message = $defaultMessage;
        $body = trim($response['body']);
        $apiCode = null;
        $responseJson = null;

        if ($body !== '') {
            $decoded = json_decode($body, true);
            if (is_array($decoded)) {
                $responseJson = $decoded;
                if (isset($decoded['error']) && is_string($decoded['error'])) {
                    $message = $decoded['error'];
                }
                if (isset($decoded['code']) && is_string($decoded['code'])) {
                    $apiCode = $decoded['code'];
                }
            } else {
                $message = $body;
            }
        }

        return new ApiException(
            message: $message,
            statusCode: $response['status'],
            responseBody: $response['body'],
            headers: $response['headers'],
            apiCode: $apiCode,
            responseJson: $responseJson
        );
    }

    /**
     * @param array<string, mixed>|null $jsonPayload
     * @param array<string, string> $extraHeaders
     * @return array{status:int,headers:array<string,list<string>>,body:string}
     */
    private function request(
        string $method,
        string $url,
        bool $withApiKey = true,
        ?array $jsonPayload = null,
        array $extraHeaders = []
    ): array {
        $headers = $extraHeaders;
        $headers['Accept'] = $headers['Accept'] ?? 'application/json';

        if ($withApiKey) {
            $headers['Authorization'] = 'Bearer ' . $this->apiKey;
        }

        $options = [
            'headers' => $headers,
            'http_errors' => false,
            'allow_redirects' => false,
        ];

        if ($jsonPayload !== null) {
            $options['json'] = $jsonPayload;
        }

        try {
            $response = $this->client()->request($method, $url, $options);
        } catch (GuzzleException $e) {
            throw new TransportException('HTTP transport error: ' . $e->getMessage(), 0, $e);
        }

        $normalizedHeaders = [];
        foreach ($response->getHeaders() as $name => $values) {
            $normalizedHeaders[strtolower($name)] = array_map('strval', $values);
        }

        return [
            'status' => $response->getStatusCode(),
            'headers' => $normalizedHeaders,
            'body' => (string) $response->getBody(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonObject(string $json): array
    {
        if (trim($json) === '') {
            throw new UnexpectedResponseException('Expected JSON object, got empty body.');
        }

        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new UnexpectedResponseException('Invalid JSON response: ' . $e->getMessage(), 0, $e);
        }

        if (!is_array($decoded)) {
            throw new UnexpectedResponseException('Expected JSON object response.');
        }

        return $decoded;
    }

    /** @param array<string, mixed> $payload */
    private function string(array $payload, string $key): string
    {
        if (!isset($payload[$key]) || !is_string($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "%s" must be a string.', $key));
        }

        return $payload[$key];
    }

    /** @param array<string, mixed> $payload */
    private function nullableString(array $payload, string $key): ?string
    {
        if (!array_key_exists($key, $payload) || $payload[$key] === null) {
            return null;
        }
        if (!is_string($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "%s" must be a string or null.', $key));
        }

        return $payload[$key];
    }

    /** @param array<string, mixed> $payload */
    private function int(array $payload, string $key): int
    {
        if (!isset($payload[$key]) || !is_int($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "%s" must be an integer.', $key));
        }

        return $payload[$key];
    }

    /** @param array<string, mixed> $payload */
    private function nullableInt(array $payload, string $key): ?int
    {
        if (!array_key_exists($key, $payload) || $payload[$key] === null) {
            return null;
        }
        if (!is_int($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "%s" must be an integer or null.', $key));
        }

        return $payload[$key];
    }

    /** @param array<string, mixed> $payload */
    private function bool(array $payload, string $key, bool $default): bool
    {
        if (!array_key_exists($key, $payload)) {
            return $default;
        }
        if (!is_bool($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "%s" must be a boolean.', $key));
        }

        return $payload[$key];
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed>|list<mixed> $default
     * @return array<string, mixed>|list<mixed>
     */
    private function array(array $payload, string $key, array $default): array
    {
        if (!array_key_exists($key, $payload)) {
            return $default;
        }
        if (!is_array($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "%s" must be an object/array.', $key));
        }

        return $payload[$key];
    }

    /**
     * @param array<string, mixed> $payload
     * @return list<string>
     */
    private function stringList(array $payload, string $key): array
    {
        $items = $this->array($payload, $key, []);
        $strings = [];
        foreach ($items as $item) {
            if (!is_string($item)) {
                throw new UnexpectedResponseException(sprintf('Field "%s" must be a list of strings.', $key));
            }
            $strings[] = $item;
        }

        return $strings;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>|null
     */
    private function nullableArray(array $payload, string $key): ?array
    {
        if (!array_key_exists($key, $payload) || $payload[$key] === null) {
            return null;
        }
        if (!is_array($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "%s" must be an object/array or null.', $key));
        }

        return $payload[$key];
    }

    private function client(): ClientInterface
    {
        if ($this->httpClient !== null) {
            return $this->httpClient;
        }

        if ($this->resolvedClient === null) {
            $this->resolvedClient = new Client([
                'timeout' => 180,
                'connect_timeout' => 15,
            ]);
        }

        return $this->resolvedClient;
    }
}

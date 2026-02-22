<?php

declare(strict_types=1);

namespace SiteScreen\SiteRenderer;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use SiteScreen\SiteRenderer\DTO\ContentType;
use SiteScreen\SiteRenderer\DTO\DownloadedFile;
use SiteScreen\SiteRenderer\DTO\HealthResponse;
use SiteScreen\SiteRenderer\DTO\JobAcceptedResponse;
use SiteScreen\SiteRenderer\DTO\JobInfo;
use SiteScreen\SiteRenderer\DTO\JobStatus;
use SiteScreen\SiteRenderer\DTO\JobTiming;
use SiteScreen\SiteRenderer\DTO\NodeHealth;
use SiteScreen\SiteRenderer\DTO\PresetsResponse;
use SiteScreen\SiteRenderer\DTO\RenderHtmlRequest;
use SiteScreen\SiteRenderer\DTO\RenderHtmlWaitRequest;
use SiteScreen\SiteRenderer\DTO\RenderUrlRequest;
use SiteScreen\SiteRenderer\DTO\RenderUrlWaitRequest;
use SiteScreen\SiteRenderer\DTO\RoutingInfo;
use SiteScreen\SiteRenderer\DTO\StorageType;
use SiteScreen\SiteRenderer\DTO\ViewportPreset;
use SiteScreen\SiteRenderer\DTO\WaitForRenderResult;
use SiteScreen\SiteRenderer\Exception\ApiException;
use SiteScreen\SiteRenderer\Exception\SiteScreenException;
use SiteScreen\SiteRenderer\Exception\TransportException;
use SiteScreen\SiteRenderer\Exception\UnexpectedResponseException;
use SiteScreen\SiteRenderer\Exception\ValidationException;
use SiteScreen\SiteRenderer\Internal\Assert;

/**
 * Typed HTTP client for SiteScreen public API.
 */
final class SiteScreenClient
{
    private const FILE_NAME_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.(png|jpe?g|pdf)$/i';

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

    /**
     * Returns aggregated gateway health.
     */
    public function getHealth(): HealthResponse
    {
        $response = $this->request(
            method: 'GET',
            url: $this->apiUrl('/health'),
            withApiKey: false
        );

        $this->ensureStatus($response, [200, 503], 'Unexpected status for /health.');
        $payload = $this->decodeJsonObject($response['body']);

        return $this->mapHealthResponse($payload);
    }

    /**
     * Returns configured viewport presets.
     */
    public function getPresets(): PresetsResponse
    {
        $response = $this->request('GET', $this->apiUrl('/v1/presets'));
        $this->ensureStatus($response, [200], 'Unexpected status for /v1/presets.');

        $payload = $this->decodeJsonObject($response['body']);
        $presets = [];

        foreach ($payload as $name => $presetData) {
            if (!is_string($name) || trim($name) === '') {
                throw new UnexpectedResponseException('Preset name must be a non-empty string key.');
            }
            if (!is_array($presetData)) {
                throw new UnexpectedResponseException(sprintf('Preset "%s" must be an object.', $name));
            }

            $presets[$name] = new ViewportPreset(
                width: $this->requireInt($presetData, 'width', sprintf('presets.%s.width', $name)),
                height: $this->requireInt($presetData, 'height', sprintf('presets.%s.height', $name)),
                deviceScaleFactor: $this->requireInt($presetData, 'deviceScaleFactor', sprintf('presets.%s.deviceScaleFactor', $name))
            );
        }

        return new PresetsResponse($presets, $this->extractRouting($response['headers']));
    }

    /**
     * Queues URL render job and returns its job id.
     */
    public function renderUrl(RenderUrlRequest $request): JobAcceptedResponse
    {
        $response = $this->request(
            method: 'POST',
            url: $this->apiUrl('/v1/render/screenshot'),
            jsonPayload: $request->toArray()
        );

        $this->ensureStatus($response, [200], 'Unexpected status for /v1/render/screenshot.');

        return $this->mapJobAcceptedResponse(
            $this->decodeJsonObject($response['body']),
            $this->extractRouting($response['headers'])
        );
    }

    /**
     * Renders URL and waits for completion.
     */
    public function renderUrlAndWait(RenderUrlWaitRequest $request): WaitForRenderResult
    {
        return $this->waitForRender('/v1/render/wait/screenshot', $request->toArray());
    }

    /**
     * Queues HTML render job and returns its job id.
     */
    public function renderHtml(RenderHtmlRequest $request): JobAcceptedResponse
    {
        $response = $this->request(
            method: 'POST',
            url: $this->apiUrl('/v1/render/html'),
            jsonPayload: $request->toArray()
        );

        $this->ensureStatus($response, [200], 'Unexpected status for /v1/render/html.');

        return $this->mapJobAcceptedResponse(
            $this->decodeJsonObject($response['body']),
            $this->extractRouting($response['headers'])
        );
    }

    /**
     * Renders HTML and waits for completion.
     */
    public function renderHtmlAndWait(RenderHtmlWaitRequest $request): WaitForRenderResult
    {
        return $this->waitForRender('/v1/render/wait/html', $request->toArray());
    }

    /**
     * Retrieves job status by id.
     */
    public function getJob(string $jobId): JobInfo
    {
        $jobId = Assert::uuid($jobId, 'jobId');

        $response = $this->request('GET', $this->apiUrl('/v1/jobs/' . rawurlencode($jobId)));
        $this->ensureStatus($response, [200], 'Unexpected status for /v1/jobs/{id}.');

        return $this->mapJobInfo(
            $this->decodeJsonObject($response['body']),
            $this->extractRouting($response['headers'])
        );
    }

    /**
     * Downloads artifact from absolute URL, relative path, or plain file name.
     */
    public function downloadFile(string $fileUrlOrPath): DownloadedFile
    {
        $resolvedUrl = $this->resolveFileUrl($fileUrlOrPath);

        $response = $this->request(
            method: 'GET',
            url: $resolvedUrl,
            withApiKey: false,
            extraHeaders: ['Accept' => '*/*']
        );

        $this->ensureStatus($response, [200], 'Unexpected status for file download.');

        $contentTypeHeader = $this->firstHeader($response['headers'], 'content-type') ?? 'application/octet-stream';
        $contentType = strtolower(trim(explode(';', $contentTypeHeader)[0]));

        $path = (string) (parse_url($resolvedUrl, PHP_URL_PATH) ?? '');
        $fileName = basename($path);
        if (!preg_match(self::FILE_NAME_PATTERN, $fileName)) {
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
     * Downloads artifact by canonical file name.
     */
    public function downloadFileByName(string $fileName): DownloadedFile
    {
        $fileName = Assert::fileName($fileName, 'fileName');

        return $this->downloadFile('/files/' . $fileName);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function waitForRender(string $path, array $payload): WaitForRenderResult
    {
        $response = $this->request(
            method: 'POST',
            url: $this->apiUrl($path),
            jsonPayload: $payload
        );

        $this->ensureStatus($response, [200, 202], sprintf('Unexpected status for %s.', $path));
        $routing = $this->extractRouting($response['headers']);
        $decoded = $this->decodeJsonObject($response['body']);

        if ($response['status'] === 202) {
            $accepted = $this->mapJobAcceptedResponse($decoded, $routing);

            return WaitForRenderResult::queued($accepted->jobId, $routing);
        }

        return WaitForRenderResult::completed($this->mapJobInfo($decoded, $routing), $routing);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function mapHealthResponse(array $payload): HealthResponse
    {
        $ok = $this->requireBool($payload, 'ok', 'health.ok');
        $nodesRaw = $this->requireArray($payload, 'nodes', 'health.nodes');

        $nodes = [];
        foreach ($nodesRaw as $idx => $nodeRaw) {
            if (!is_array($nodeRaw)) {
                throw new UnexpectedResponseException(sprintf('health.nodes[%d] must be an object.', $idx));
            }

            $nodes[] = new NodeHealth(
                id: $this->requireString($nodeRaw, 'id', sprintf('health.nodes[%d].id', $idx)),
                ok: $this->requireBool($nodeRaw, 'ok', sprintf('health.nodes[%d].ok', $idx)),
                status: $this->optionalInt($nodeRaw, 'status', sprintf('health.nodes[%d].status', $idx)),
                error: $this->optionalString($nodeRaw, 'error', sprintf('health.nodes[%d].error', $idx))
            );
        }

        return new HealthResponse($ok, $nodes);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function mapJobAcceptedResponse(array $payload, RoutingInfo $routing): JobAcceptedResponse
    {
        $jobId = $this->requireString($payload, 'jobId', 'jobId');

        return new JobAcceptedResponse($jobId, $routing);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function mapJobInfo(array $payload, RoutingInfo $routing): JobInfo
    {
        $jobId = $this->requireString($payload, 'jobId', 'job.jobId');
        $statusRaw = strtolower($this->requireString($payload, 'status', 'job.status'));
        $status = JobStatus::tryFrom($statusRaw);
        if ($status === null) {
            throw new UnexpectedResponseException(sprintf('Unknown job status "%s".', $statusRaw));
        }

        $contentType = null;
        $contentTypeRaw = $this->optionalString($payload, 'contentType', 'job.contentType');
        if ($contentTypeRaw !== null) {
            $contentType = ContentType::fromApiValue($contentTypeRaw);
            if ($contentType === null) {
                throw new UnexpectedResponseException(sprintf('Unknown contentType "%s".', $contentTypeRaw));
            }
        }

        $storage = null;
        $storageRaw = $this->optionalString($payload, 'storage', 'job.storage');
        if ($storageRaw !== null) {
            $storage = StorageType::tryFrom($storageRaw);
            if ($storage === null) {
                throw new UnexpectedResponseException(sprintf('Unknown storage type "%s".', $storageRaw));
            }
        }

        $timing = null;
        if (array_key_exists('timing', $payload) && $payload['timing'] !== null) {
            if (!is_array($payload['timing'])) {
                throw new UnexpectedResponseException('job.timing must be an object when present.');
            }

            $timing = new JobTiming(
                queueWaitMs: $this->optionalInt($payload['timing'], 'queueWaitMs', 'job.timing.queueWaitMs'),
                loadMs: $this->optionalInt($payload['timing'], 'loadMs', 'job.timing.loadMs'),
                renderMs: $this->optionalInt($payload['timing'], 'renderMs', 'job.timing.renderMs'),
                uploadMs: $this->optionalInt($payload['timing'], 'uploadMs', 'job.timing.uploadMs')
            );
        }

        return new JobInfo(
            jobId: $jobId,
            status: $status,
            file: $this->optionalString($payload, 'file', 'job.file'),
            fileUrl: $this->optionalString($payload, 'fileUrl', 'job.fileUrl'),
            storage: $storage,
            error: $this->optionalString($payload, 'error', 'job.error'),
            contentType: $contentType,
            createdAt: $this->optionalInt($payload, 'createdAt', 'job.createdAt'),
            finishedAt: $this->optionalInt($payload, 'finishedAt', 'job.finishedAt'),
            timing: $timing,
            routing: $routing
        );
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

        if (preg_match(self::FILE_NAME_PATTERN, $value) === 1) {
            return $this->cdnUrl('/files/' . $value);
        }

        if (str_starts_with($value, '/')) {
            return $this->cdnUrl($value);
        }

        throw new ValidationException('fileUrlOrPath must be an absolute URL, "/files/..." path, or canonical file name.');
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

        if ($response['status'] === 302) {
            $location = $this->firstHeader($response['headers'], 'location');
            if ($location !== null) {
                $message = sprintf('%s Redirected to %s.', $defaultMessage, $location);
            }
        }

        if ($body !== '') {
            $decoded = json_decode($body, true);
            if (is_array($decoded) && isset($decoded['error']) && is_string($decoded['error'])) {
                $message = $decoded['error'];
            }
        }

        return new ApiException(
            message: $message,
            statusCode: $response['status'],
            responseBody: $response['body'],
            headers: $response['headers']
        );
    }

    /**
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

        if (!isset($headers['Accept'])) {
            $headers['Accept'] = 'application/json';
        }

        if ($withApiKey) {
            $headers['X-Api-Key'] = $this->apiKey;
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

    /**
     * @param array<string, mixed> $payload
     */
    private function requireArray(array $payload, string $key, string $path): array
    {
        if (!array_key_exists($key, $payload) || !is_array($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "%s" must be an object/array.', $path));
        }

        return $payload[$key];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function requireString(array $payload, string $key, string $path): string
    {
        if (!array_key_exists($key, $payload) || !is_string($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "%s" must be a string.', $path));
        }

        return $payload[$key];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function optionalString(array $payload, string $key, string $path): ?string
    {
        if (!array_key_exists($key, $payload) || $payload[$key] === null) {
            return null;
        }

        if (!is_string($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "%s" must be a string or null.', $path));
        }

        return $payload[$key];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function requireBool(array $payload, string $key, string $path): bool
    {
        if (!array_key_exists($key, $payload) || !is_bool($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "%s" must be a boolean.', $path));
        }

        return $payload[$key];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function requireInt(array $payload, string $key, string $path): int
    {
        if (!array_key_exists($key, $payload) || !is_int($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "%s" must be an integer.', $path));
        }

        return $payload[$key];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function optionalInt(array $payload, string $key, string $path): ?int
    {
        if (!array_key_exists($key, $payload) || $payload[$key] === null) {
            return null;
        }

        if (!is_int($payload[$key])) {
            throw new UnexpectedResponseException(sprintf('Field "%s" must be an integer or null.', $path));
        }

        return $payload[$key];
    }

    private function client(): ClientInterface
    {
        if ($this->resolvedClient !== null) {
            return $this->resolvedClient;
        }

        if ($this->httpClient !== null) {
            $this->resolvedClient = $this->httpClient;

            return $this->resolvedClient;
        }

        $this->resolvedClient = new Client([
            'timeout' => 60,
            'connect_timeout' => 10,
        ]);

        return $this->resolvedClient;
    }
}

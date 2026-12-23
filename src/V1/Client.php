<?php

// Copyright (c) Amesio <support@amesio.com>

declare(strict_types=1);

namespace Amesio\Sdk\V1;

use GuzzleHttp\Client as GuzzleClient;

/**
 * HTTP client for communicating with the Amesio API.
 */
class Client
{
    /** SDK version. */
    public const VERSION = '1.0.8';

    /** One product a caller names in front of the SDK: name/version, each half an RFC 9110 token. */
    private const PRODUCT = '/\A[!#$%&\'*+.^_`|~0-9A-Za-z-]+\/[!#$%&\'*+.^_`|~0-9A-Za-z-]+\z/';

    private const MAX_PRODUCTS = 8;

    private const MAX_PRODUCT_LENGTH = 64;

    private const TELEMETRY_DISABLED_ENV = 'AMESIO_TELEMETRY_DISABLED';

    /** Headers that carry a credential, lower case. */
    private const CREDENTIAL_HEADERS = ['x-api-key', 'authorization'];

    /** Base URL for the API. */
    private string $endpoint;

    /** Default headers to include in every request. */
    private array $defaultHeaders;

    /** The client's credential headers, sent with each request rather than set on Guzzle. */
    private array $credentialHeaders;

    /** Underlying Guzzle HTTP client. */
    private GuzzleClient $client;

    /** Maximum number of retries for retryable errors. */
    private int $maxRetries;

    /** Base delay in seconds for exponential backoff. */
    private float $retryBaseDelay;

    /**
     * Create a new Client with the given configuration options.
     *
     * @param string $endpoint Base URL for the API.
     * @param string|null $apiKey Workspace API key, sent as the X-API-Key header.
     * @param array<string, string> $headers Default headers to include in every request.
     * @param float $timeout Request timeout in seconds.
     * @param int $maxRetries Maximum number of retries for retryable errors.
     * @param float $retryBaseDelay Base delay in seconds for exponential backoff.
     * @param string|null $accessToken OAuth access token, sent as Authorization: Bearer.
     * @param list<string> $userAgentProducts Products that name what is built on this SDK, each
     *     "name/version", sent in this order before amesio-php/<version> in X-User-Agent. A
     *     malformed entry or one over 64 characters is dropped, and only the first eight are kept.
     * @param bool $telemetryDisabled Send no X-User-Agent, and ignore $userAgentProducts. Setting
     *     the environment variable AMESIO_TELEMETRY_DISABLED to 1 or true does the same. Headers
     *     passed in $headers are still sent.
     * @throws \InvalidArgumentException When both $apiKey and $accessToken are given.
     */
    public function __construct(
        string $endpoint = 'https://api.amesio.com',
        ?string $apiKey = null,
        array $headers = [],
        float $timeout = 30.0,
        int $maxRetries = 3,
        float $retryBaseDelay = 0.5,
        ?string $accessToken = null,
        array $userAgentProducts = [],
        bool $telemetryDisabled = false,
    ) {
        if ($apiKey !== null && $apiKey !== '' && $accessToken !== null && $accessToken !== '') {
            throw new \InvalidArgumentException('Pass either $apiKey or $accessToken to the Amesio client, not both.');
        }

        $this->endpoint = $endpoint;
        $this->maxRetries = $maxRetries;
        $this->retryBaseDelay = $retryBaseDelay;

        // The SDK names itself only in X-User-Agent and never sets
        // User-Agent, which stays Guzzle's own. Header names are
        // case-insensitive, so a caller's X-User-Agent in any case replaces
        // the SDK's rather than being sent beside it.
        $isTelemetryDisabled = $telemetryDisabled || self::telemetryDisabledByEnv();
        $identification = [];

        if (!$isTelemetryDisabled) {
            $userAgent = self::userAgent($userAgentProducts);
            $identification = [
                'X-User-Agent' => $userAgent,
            ];
        }

        $callerNames = array_map(
            static fn ($name): string => strtolower((string) $name),
            array_keys($headers),
        );
        $sdkHeaders = array_filter(
            $identification,
            static fn (string $name): bool => !in_array(strtolower($name), $callerNames, true),
            ARRAY_FILTER_USE_KEY,
        );

        $this->defaultHeaders = array_merge($sdkHeaders, $headers);

        if ($apiKey !== null && $apiKey !== '') {
            $this->defaultHeaders['X-API-Key'] = $apiKey;
        }

        if ($accessToken !== null && $accessToken !== '') {
            $this->defaultHeaders['Authorization'] = 'Bearer ' . $accessToken;
        }

        // The credential rides on each request rather than on the Guzzle
        // client, so a credential given to send() replaces it for that request
        // only.
        [$this->credentialHeaders, $transportHeaders] = self::splitCredentialHeaders($this->defaultHeaders);

        $this->client = new GuzzleClient([
            'base_uri' => $endpoint,
            'headers' => $transportHeaders,
            'timeout' => $timeout,
        ]);
    }

    /**
     * The credential headers (X-API-Key, Authorization) and the rest. Names
     * are compared case-insensitively and the later one wins, so the
     * credential arguments win over the same header in $headers.
     *
     * @param array<string, string> $headers
     * @return array{0: array<string, string>, 1: array<string, string>}
     */
    private static function splitCredentialHeaders(array $headers): array
    {
        $credentials = [];
        $rest = [];

        foreach ($headers as $name => $value) {
            $lower = strtolower((string) $name);

            if (!in_array($lower, self::CREDENTIAL_HEADERS, true)) {
                $rest[$name] = $value;

                continue;
            }

            $credentials = array_filter(
                $credentials,
                static fn ($existing): bool => strtolower((string) $existing) !== $lower,
                ARRAY_FILTER_USE_KEY,
            );
            $credentials[$name] = $value;
        }

        return [$credentials, $rest];
    }

    /**
     * The header for a credential given to send(), or none when neither is
     * given. An empty string counts as not given, as in the constructor.
     *
     * @return array<string, string>
     */
    private static function requestCredential(?string $apiKey, ?string $accessToken): array
    {
        $hasApiKey = $apiKey !== null && $apiKey !== '';
        $hasAccessToken = $accessToken !== null && $accessToken !== '';

        if ($hasApiKey && $hasAccessToken) {
            throw new \InvalidArgumentException('Pass either $apiKey or $accessToken to send(), not both.');
        }

        if ($hasApiKey) {
            return ['X-API-Key' => $apiKey];
        }

        if ($hasAccessToken) {
            return ['Authorization' => 'Bearer ' . $accessToken];
        }

        return [];
    }

    /**
     * The caller's products, then the SDK, e.g.
     * my-crm-sync/2.1.0 amesio-php/1.2.3.
     *
     * @param array<mixed> $products See $userAgentProducts on the constructor.
     */
    public static function userAgent(array $products = []): string
    {
        return implode(' ', [...self::validProducts($products), 'amesio-php/' . self::VERSION]);
    }

    /**
     * Whether AMESIO_TELEMETRY_DISABLED is 1 or true, in any case, spaces ignored.
     */
    private static function telemetryDisabledByEnv(): bool
    {
        $value = getenv(self::TELEMETRY_DISABLED_ENV);

        if ($value === false) {
            return false;
        }

        return in_array(strtolower(trim($value)), ['1', 'true'], true);
    }

    /**
     * The well-formed entries of $userAgentProducts, in order, at most eight.
     * A malformed or overlong entry is dropped rather than thrown: a library
     * that passes an undefined version must never break its users' requests.
     *
     * @param array<mixed> $products
     * @return list<string>
     */
    private static function validProducts(array $products): array
    {
        $valid = array_filter(
            $products,
            static fn ($product): bool => is_string($product)
                && strlen($product) <= self::MAX_PRODUCT_LENGTH
                && preg_match(self::PRODUCT, $product) === 1,
        );

        return array_slice(array_values($valid), 0, self::MAX_PRODUCTS);
    }

    /**
     * A random UUID v4, minted once per logical call so every retry of a POST
     * or PATCH carries the same key and the server applies it at most once.
     */
    private static function newIdempotencyKey(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    private function isRetryable(int $statusCode): bool
    {
        return $statusCode === 429 || $statusCode >= 500;
    }

    private function raiseForStatus(CommandResult $result): void
    {
        $status = (int) $result->statusCode;

        if ($status >= 200 && $status < 300) {
            return;
        }

        $message = '';
        $body = $result->body;
        if (is_array($body) && isset($body['message'])) {
            $message = (string) $body['message'];
        }

        throw match (true) {
            $status === 400 => new ValidationException($message, $status, $body),
            $status === 401 => new UnauthorizedException($message, $status, $body),
            $status === 403 => new ForbiddenException($message, $status, $body),
            $status === 404 => new NotFoundException($message, $status, $body),
            $status === 409 => new ConflictException($message, $status, $body),
            $status === 429 => new RateLimitException($message, $status, $body),
            $status >= 500 => new ServerException($message, $status, $body),
            default => new AmesioException($message, $status, $body),
        };
    }

    /**
     * Send a command to the API with automatic retries.
     *
     * @param Command $command The command instance to execute against the API.
     * @param bool $raiseOnError If true, throws typed exceptions on non-2xx responses.
     * @param string|null $apiKey A workspace API key for this request only, sent as X-API-Key in
     *     place of every credential the client carries. Every retry of the request carries it;
     *     the client is unchanged.
     * @param string|null $accessToken An OAuth access token for this request only, sent as
     *     Authorization: Bearer in place of every credential the client carries. Pass $apiKey or
     *     $accessToken, not both. Headers set on the command itself still win.
     * @return CommandResult
     * @throws \InvalidArgumentException When both $apiKey and $accessToken are given. No request is sent.
     */
    public function send(
        Command $command,
        bool $raiseOnError = true,
        ?string $apiKey = null,
        ?string $accessToken = null,
    ): CommandResult {
        $credential = self::requestCredential($apiKey, $accessToken);
        $lastResult = null;
        $extraHeaders = array_merge(
            $credential === [] ? $this->credentialHeaders : $credential,
            $command->needsIdempotencyKey() ? ['Idempotency-Key' => self::newIdempotencyKey()] : [],
        );

        for ($attempt = 0; $attempt <= $this->maxRetries; $attempt++) {
            $result = $command->send($this->client, $extraHeaders);
            $lastResult = $result;

            if ($result->success) {
                return $result;
            }

            $status = (int) $result->statusCode;

            if (!$this->isRetryable($status) || $attempt === $this->maxRetries) {
                break;
            }

            $delay = (int) ($this->retryBaseDelay * pow(2, $attempt) * 1000000);
            usleep($delay);
        }

        if ($raiseOnError && $lastResult !== null && !$lastResult->success) {
            $this->raiseForStatus($lastResult);
        }

        return $lastResult;
    }
}

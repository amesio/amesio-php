<?php

// Copyright (c) Amesio <support@amesio.com>

declare(strict_types=1);

namespace Amesio\Sdk\V1;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Encapsulates an API request with typed input and HTTP transport logic.
 */
abstract class Command
{
    /** URL path template. */
    protected string $path;

    /** HTTP method. */
    protected string $method;

    /** Request headers including authorization. */
    protected array $headers;

    /** Path parameters. */
    protected ?array $params;

    /** Query string parameters. */
    protected ?array $query;

    /** Request body. */
    protected mixed $body;

    /**
     * Create a new Command.
     *
     * @param string $path URL path template.
     * @param string $method HTTP method.
     * @param array<string, string> $headers Request headers.
     * @param array<string, string>|null $params Path parameters.
     * @param array<string, mixed>|null $query Query string parameters.
     * @param mixed $body Request body.
     */
    public function __construct(
        string $path,
        string $method,
        array $headers = [],
        ?array $params = null,
        ?array $query = null,
        mixed $body = null,
    ) {
        $this->path = $path;
        $this->method = $method;
        $this->headers = $headers;
        $this->params = $params;
        $this->query = $query;
        $this->body = $body;
    }

    /**
     * Replace path parameter placeholders with actual values.
     *
     * @return string
     */
    protected function compilePath(): string
    {
        if ($this->params === null) {
            return $this->path;
        }

        // Each value is one path segment: "/", "?" and "#" must not reshape the URL.
        return preg_replace_callback('/\{([a-zA-Z0-9]+)\}/', function (array $matches): string {
            $key = $matches[1];

            if (!isset($this->params[$key])) {
                return $matches[0];
            }

            return rawurlencode((string) $this->params[$key]);
        }, $this->path);
    }

    /**
     * Whether a retry of this command needs an Idempotency-Key minted for it:
     * a POST or PATCH that the caller did not already give one.
     *
     * @return bool
     */
    public function needsIdempotencyKey(): bool
    {
        if (!in_array(strtoupper($this->method), ['POST', 'PATCH'], true)) {
            return false;
        }

        foreach (array_keys($this->headers) as $name) {
            if (strcasecmp((string) $name, 'Idempotency-Key') === 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * The extra headers under the command's own. Names are case-insensitive,
     * so a command header in any case replaces the extra one rather than
     * being sent beside it.
     *
     * @param array<string, string> $extraHeaders
     * @param array<string, string> $headers
     * @return array<string, string>
     */
    private static function mergeHeaders(array $extraHeaders, array $headers): array
    {
        $names = array_map(
            static fn ($name): string => strtolower((string) $name),
            array_keys($headers),
        );
        $kept = array_filter(
            $extraHeaders,
            static fn ($name): bool => !in_array(strtolower((string) $name), $names, true),
            ARRAY_FILTER_USE_KEY,
        );

        return array_merge($kept, $headers);
    }

    /**
     * Execute the command against the API client.
     *
     * @param GuzzleClient $client The Guzzle client to use for sending the request.
     * @param array<string, string> $extraHeaders Headers added under the command's own (which win).
     * @return CommandResult
     * @throws GuzzleException
     */
    public function send(GuzzleClient $client, array $extraHeaders = []): CommandResult
    {
        $url = $this->compilePath();

        $options = [
            'headers' => self::mergeHeaders($extraHeaders, $this->headers),
            'http_errors' => false,
        ];

        if ($this->query !== null) {
            $options['query'] = $this->query;
        }

        if ($this->body !== null) {
            $options['json'] = $this->body;
        }

        $response = $client->request($this->method, $url, $options);

        $statusCode = $response->getStatusCode();
        $success = $statusCode >= 200 && $statusCode < 300;

        $responseBody = $response->getBody()->getContents();
        $decodedBody = null;

        if (!empty($responseBody)) {
            $decodedBody = json_decode($responseBody, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $decodedBody = $responseBody;
            }
        }

        return new CommandResult(
            success: $success,
            statusCode: (string) $statusCode,
            headers: array_map(fn(array $values): string => $values[0] ?? '', $response->getHeaders()),
            body: $decodedBody,
        );
    }
}

# Amesio

[![Packagist](https://img.shields.io/packagist/v/amesio/sdk)](https://packagist.org/packages/amesio/sdk)

Official Amesio PHP SDK.

📖 **[Documentation](https://amesio.com/business/docs/sdks/php)** · 📦 **[Packagist](https://packagist.org/packages/amesio/sdk)** · 🐙 **[Source](https://github.com/amesio/amesio-php)**

## Install

```bash
composer require amesio/sdk
```

## Supported runtimes

PHP 8.2 or later (`composer.json`).

## Quick start

```php
<?php

require 'vendor/autoload.php';

use Amesio\Sdk\V1\Client;
use Amesio\Sdk\V1\Commands\ClientV1UsersWhoamiCommand;

$client = new Client(apiKey: getenv('AMESIO_API_KEY') ?: null);

$result = $client->send(new ClientV1UsersWhoamiCommand());

var_dump($result->body);
```

The client talks to `https://api.amesio.com` unless you pass `endpoint`.

## Authentication

| Option | Sent as | For |
|---|---|---|
| `apiKey` | `X-API-Key: <key>` | Server-side code acting for your own workspace. Never ship a key to a browser or an app. |
| `accessToken` | `Authorization: Bearer <token>` | An app's OAuth access token, for workspaces and people who installed it. |

An API key cannot book, move or cancel a booking, charge, or add a client: those take an app's access token.

To use another credential for one request, give it to `send`:

```php
$result = $client->send(new ClientV1UsersWhoamiCommand(), accessToken: '<user-access-token>');
```

A credential given to `send` (`apiKey` or `accessToken`, not both) replaces the client's for that request only.

## Errors

`send` throws a typed exception on a non-2xx answer (pass `raiseOnError: false` to get the result instead):
`ValidationException` (400), `UnauthorizedException` (401), `ForbiddenException` (403), `NotFoundException` (404),
`ConflictException` (409), `RateLimitException` (429) and `ServerException` (5xx), all extending
`Amesio\Sdk\V1\AmesioException`.

```php
use Amesio\Sdk\V1\Commands\ClientV1WorkspacesReadWorkspaceBookingCommand;
use Amesio\Sdk\V1\NotFoundException;

try {
    $client->send(new ClientV1WorkspacesReadWorkspaceBookingCommand(
        params: ['workspaceId' => '<workspace-id>', 'bookingId' => '<booking-id>'],
    ));
} catch (NotFoundException $e) {
    echo 'not found (' . $e->getStatusCode() . ')' . PHP_EOL;
}
```

## Pagination

A list answers `{ "items": [...], "nextCursor": "..." }`. Send the same command again with `cursor` set to
`nextCursor` until it is absent:

```php
use Amesio\Sdk\V1\Commands\ClientV1WorkspacesReadWorkspaceBookingsCommand;

$cursor = null;

do {
    $query = ['limit' => 100];

    if ($cursor !== null) {
        $query['cursor'] = $cursor;
    }

    $page = $client->send(new ClientV1WorkspacesReadWorkspaceBookingsCommand(
        params: ['workspaceId' => '<workspace-id>'],
        query: $query,
    ))->body;

    foreach ($page['items'] as $booking) {
        echo $booking['id'] . PHP_EOL;
    }

    $cursor = $page['nextCursor'] ?? null;
} while ($cursor !== null);
```

For every operation, see the [documentation](https://amesio.com/business/docs/sdks/php).

## Telemetry

Every request this SDK sends carries an `X-User-Agent` header naming the SDK and its version, for example
`amesio-php/1.0.0`. Nothing else about the
machine it runs on is collected: never host names, internal IP addresses, directory paths, environment variables,
installed package lists, the language or runtime version, the operating system or the user.

Amesio uses this header only for maintaining API compatibility, debugging, and planning SDK deprecations. It keeps
only aggregate counts per software name and version, never stored with your account, API key or IP address. See the
[Privacy Policy](https://amesio.com/legal/privacy).

To turn it off, pass `telemetryDisabled: true` when you create the client, or set the environment variable
`AMESIO_TELEMETRY_DISABLED=1`.

```php
$client = new Client(
    apiKey: getenv('AMESIO_API_KEY') ?: null,
    telemetryDisabled: true,
);
```

## License

[Apache 2.0](https://github.com/amesio/amesio-php/blob/main/LICENSE)

<?php

// Copyright (c) Amesio <support@amesio.com>

declare(strict_types=1);

namespace Amesio\Sdk\V1\Commands;

use Amesio\Sdk\V1\Command;

/**
 * Cancel an event the app added.
 *
 * @see https://amesio.com/business/docs/api/operation/client.v1.apps.cancelAddedEvent
 */
class ClientV1AppsCancelAddedEventCommand extends Command
{
    /**
     * Create a new ClientV1AppsCancelAddedEventCommand.
     *
     * @param array<string, string> $headers Request headers including authorization.
     * @param array<string, string> $params Path parameters.
     * @param array<string, mixed>|null $query Query string parameters.
     */
    public function __construct(
        array $headers = [],
        array $params = [],
        ?array $query = null,
    ) {
        parent::__construct(
            path: '/v1/apps/added-events/{externalRef}',
            method: 'delete',
            headers: $headers,
            params: $params,
            query: $query,
        );
    }
}

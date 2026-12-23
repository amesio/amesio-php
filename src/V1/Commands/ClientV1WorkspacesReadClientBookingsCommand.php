<?php

// Copyright (c) Amesio <support@amesio.com>

declare(strict_types=1);

namespace Amesio\Sdk\V1\Commands;

use Amesio\Sdk\V1\Command;

/**
 * List a client's bookings.
 *
 * @see https://amesio.com/business/docs/api/operation/client.v1.workspaces.listWorkspaceClientBookings
 */
class ClientV1WorkspacesReadClientBookingsCommand extends Command
{
    /**
     * Create a new ClientV1WorkspacesReadClientBookingsCommand.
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
            path: '/v1/workspaces/{workspaceId}/clients/{clientId}/bookings',
            method: 'get',
            headers: $headers,
            params: $params,
            query: $query,
        );
    }
}

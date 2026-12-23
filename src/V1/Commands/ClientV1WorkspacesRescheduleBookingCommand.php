<?php

// Copyright (c) Amesio <support@amesio.com>

declare(strict_types=1);

namespace Amesio\Sdk\V1\Commands;

use Amesio\Sdk\V1\Command;

/**
 * Move a booking to a new range.
 *
 * @see https://amesio.com/business/docs/api/operation/client.v1.workspaces.rescheduleBooking
 */
class ClientV1WorkspacesRescheduleBookingCommand extends Command
{
    /**
     * Create a new ClientV1WorkspacesRescheduleBookingCommand.
     *
     * @param array<string, string> $headers Request headers including authorization.
     * @param array<string, string> $params Path parameters.
     * @param array<string, mixed>|null $query Query string parameters.
     * @param mixed $body Request body.
     */
    public function __construct(
        array $headers = [],
        array $params = [],
        ?array $query = null,
        mixed $body = null,
    ) {
        parent::__construct(
            path: '/v1/workspaces/{workspaceId}/bookings/{bookingId}/reschedule',
            method: 'post',
            headers: $headers,
            params: $params,
            query: $query,
            body: $body,
        );
    }
}

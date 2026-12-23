<?php

// Copyright (c) Amesio <support@amesio.com>

declare(strict_types=1);

namespace Amesio\Sdk\V1\Commands;

use Amesio\Sdk\V1\Command;

/**
 * Withdraw time off the app wrote.
 *
 * @see https://amesio.com/business/docs/api/operation/client.v1.staff.removeStaffTimeOff
 */
class ClientV1StaffRemoveTimeOffCommand extends Command
{
    /**
     * Create a new ClientV1StaffRemoveTimeOffCommand.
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
            path: '/v1/workspaces/{workspaceId}/staff/{memberId}/time-off/{externalRef}',
            method: 'delete',
            headers: $headers,
            params: $params,
            query: $query,
        );
    }
}

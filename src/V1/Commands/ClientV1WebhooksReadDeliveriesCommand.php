<?php

// Copyright (c) Amesio <support@amesio.com>

declare(strict_types=1);

namespace Amesio\Sdk\V1\Commands;

use Amesio\Sdk\V1\Command;

/**
 * List the delivery history of a webhook subscription (paginated).
 *
 * @see https://amesio.com/business/docs/api/operation/client.v1.webhooks.listWebhookDeliveries
 */
class ClientV1WebhooksReadDeliveriesCommand extends Command
{
    /**
     * Create a new ClientV1WebhooksReadDeliveriesCommand.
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
            path: '/v1/integrations/webhooks/{webhookId}/deliveries',
            method: 'get',
            headers: $headers,
            params: $params,
            query: $query,
        );
    }
}

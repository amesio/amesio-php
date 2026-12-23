<?php

// Copyright (c) Amesio <support@amesio.com>

declare(strict_types=1);

namespace Amesio\Sdk\V1\Commands;

use Amesio\Sdk\V1\Command;

/**
 * Send a test delivery to a webhook subscription.
 *
 * @see https://amesio.com/business/docs/api/operation/client.v1.webhooks.testWebhookSubscription
 */
class ClientV1WebhooksTestOneCommand extends Command
{
    /**
     * Create a new ClientV1WebhooksTestOneCommand.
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
            path: '/v1/integrations/webhooks/{webhookId}/test',
            method: 'post',
            headers: $headers,
            params: $params,
            query: $query,
        );
    }
}

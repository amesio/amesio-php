<?php

// Copyright (c) Amesio <support@amesio.com>

declare(strict_types=1);

namespace Amesio\Sdk\V1\Commands;

use Amesio\Sdk\V1\Command;

/**
 * Rotate the signing secret of a webhook subscription.
 *
 * @see https://amesio.com/business/docs/api/operation/client.v1.webhooks.rotateWebhookSecret
 */
class ClientV1WebhooksRotateSecretCommand extends Command
{
    /**
     * Create a new ClientV1WebhooksRotateSecretCommand.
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
            path: '/v1/integrations/webhooks/{webhookId}/rotate-secret',
            method: 'post',
            headers: $headers,
            params: $params,
            query: $query,
            body: $body,
        );
    }
}

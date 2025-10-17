<?php

namespace App\Message;

/**
 * Represents a message to trigger a deployment process for a specific deployment entity.
 */
final class DeployMessage
{
    public function __construct(
        private readonly int $deploymentId
    ) {
    }

    public function getDeploymentId(): int
    {
        return $this->deploymentId;
    }
}

<?php

namespace App\Message\MessageHandler;

use App\Entity\Deployment;
use App\Message\DeployMessage;
use App\Repository\DeploymentRepository;
use App\Service\DeployService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Handles the DeployMessage to execute a deployment in the background.
 */
#[AsMessageHandler]
final class DeployMessageHandler
{
    public function __construct(
        private readonly DeployService $deployService,
        private readonly DeploymentRepository $deploymentRepository
    ) {
    }

    public function __invoke(DeployMessage $message): void
    {
        $deploymentId = $message->getDeploymentId();
        $deployment = $this->deploymentRepository->find($deploymentId);

        if (!$deployment) {
            // Lógica para lidar com um deployment que foi apagado entretanto
            // Poderíamos logar um erro aqui
            return;
        }

        // Delega a execução para o DeployService
        $this->deployService->execute($deployment);
    }
}

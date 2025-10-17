<?php

namespace App\Service;

use App\Entity\Deployment;
use Doctrine\ORM\EntityManagerInterface;
use phpseclib3\Net\SSH2;
use Psr\Log\LoggerInterface;

/**
 * Service responsible for executing the deployment process on a remote server via a Docker container.
 */
class DeployService
{
    private const DEPLOYER_IMAGE = 'composer:2';

    public function __construct(
        private readonly EncryptionService $encryptionService,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
        private readonly string $projectDir
    ) {
    }

    public function execute(Deployment $deployment): void
    {
        // CORREÇÃO: Obtém o caminho do log e cria o ficheiro imediatamente
        $logFilePath = $this->getLogFilePath($deployment);
        if (file_exists($logFilePath)) {
            unlink($logFilePath);
        }
        // Garante que o ficheiro é criado com a primeira mensagem
        $this->logMessage($logFilePath, "Aguardando início do processo de deploy...");

        $server = $deployment->getServer();
        $project = $deployment->getProject();
        $containerName = 'deploy-' . $deployment->getId();
        $deploySucceeded = false;

        $this->logMessage($logFilePath, "Iniciando deploy do projeto '{$project->getName()}' no servidor '{$server->getName()}'.");

        try {
            $deployment->setStatus(Deployment::STATUS_RUNNING);
            $this->entityManager->flush();

            // Opcional: Adicionar um pequeno atraso para a UI acompanhar
            // sleep(1);

            $plainPassword = $this->encryptionService->decrypt($server->getPassword());
            $ssh = new SSH2($server->getHost());
            if (!$ssh->login($server->getUser(), $plainPassword)) {
                throw new \Exception('Falha na autenticação SSH.');
            }

            $deployDir = $project->getDeployDirectory();
            $this->executeSshCommand($ssh, "mkdir -p {$deployDir}", $logFilePath);

            $dockerRunCommand = sprintf(
                'docker run -d --name %s -v %s:%s --workdir %s %s tail -f /dev/null',
                $containerName, $deployDir, $deployDir, $deployDir, self::DEPLOYER_IMAGE
            );
            $this->executeSshCommand($ssh, $dockerRunCommand, $logFilePath, "Iniciando contentor de deploy...");

            $gitCheckCommand = sprintf('docker exec %s sh -c "if [ -d .git ]; then echo \'exists\'; fi"', $containerName);
            $gitDirExists = trim($ssh->exec($gitCheckCommand . ' 2>&1')) === 'exists';

            if ($gitDirExists) {
                $this->logMessage($logFilePath, "Repositório Git encontrado. A atualizar a branch...");
                $this->runInContainer($ssh, $containerName, 'git checkout ' . $deployment->getBranch(), $logFilePath);
                $this->runInContainer($ssh, $containerName, 'git pull origin ' . $deployment->getBranch(), $logFilePath);
            } else {
                $this->logMessage($logFilePath, "Repositório Git não encontrado. A clonar o projeto...");
                $this->runInContainer($ssh, $containerName, 'git clone ' . $project->getRepositoryUrl() . ' .', $logFilePath);
                $this->runInContainer($ssh, $containerName, 'git checkout ' . $deployment->getBranch(), $logFilePath);
            }

            // $this->runInContainer($ssh, $containerName, 'composer install --no-dev --optimize-autoloader -vvv', $logFilePath);

            $deployment->setStatus(Deployment::STATUS_SUCCESS);
            $this->logMessage($logFilePath, "\n✅ Deploy finalizado com sucesso!");
            $deploySucceeded = true;

        } catch (\Exception $e) {
            $this->logger->error("Erro no deploy: " . $e->getMessage());
            $this->logMessage($logFilePath, "\n❌ Erro durante o deploy: " . $e->getMessage());
            $deployment->setStatus(Deployment::STATUS_FAILED);
            $this->logMessage($logFilePath, "\n-> O contentor '{$containerName}' foi deixado em execução para depuração manual.");
            $this->logMessage($logFilePath, "-> Para aceder, execute: docker exec -it {$containerName} sh");

        } finally {
            if ($deploySucceeded && isset($ssh) && $ssh->isConnected()) {
                $this->runInContainer($ssh, $containerName, "echo 'Limpando...'", $logFilePath);
                $ssh->exec("docker rm -f {$containerName}");
            }
            $deployment->setFinishedAt(new \DateTimeImmutable());
            $this->entityManager->flush();
        }
    }

    private function runInContainer(SSH2 $ssh, string $containerName, string $command, string $logFilePath): void
    {
        $dockerExecCommand = sprintf('docker exec %s sh -c "%s"', $containerName, $command);
        $this->executeSshCommand($ssh, $dockerExecCommand, $logFilePath);
    }

    private function executeSshCommand(SSH2 $ssh, string $command, string $logFilePath, ?string $logHeader = null): void
    {
        if ($logHeader) {
            $this->logMessage($logFilePath, $logHeader);
        }

        $fullCommand = $command . ' 2>&1';
        $this->logMessage($logFilePath, "\n$ " . $fullCommand);

        $ssh->setTimeout(300);
        $commandOutput = '';

        $ssh->exec($fullCommand, function ($line) use ($logFilePath, &$commandOutput) {
            $trimmedLine = trim($line);
            $this->logMessage($logFilePath, $trimmedLine);
            $commandOutput .= $trimmedLine . "\n";
        });

        if ($ssh->getExitStatus() !== 0) {
            throw new \Exception(
                "Comando falhou com código de saída: " . $ssh->getExitStatus() .
                "\n--- Output Capturado ---\n" . $commandOutput
            );
        }
    }

    private function logMessage(string $logFilePath, string $message): void
    {
        file_put_contents($logFilePath, $message . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    private function getLogFilePath(Deployment $deployment): string
    {
        $logDir = $this->projectDir . '/var/logs/deployments';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }

        $path = $logDir . '/deployment-' . $deployment->getId() . '.log';
        if (!$deployment->getLogFile()) {
            $deployment->setLogFile($path);
            $this->entityManager->flush();
        }

        return $path;
    }
}


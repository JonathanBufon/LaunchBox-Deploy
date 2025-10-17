<?php

namespace App\Service;

use App\Entity\Project;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Service responsible for interacting with Git provider APIs (GitHub, GitLab).
 */
class GitService
{
    public function __construct(
        private readonly HttpClientInterface $client,
        private readonly EncryptionService $encryptionService,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Finds the full branch name for a given card ID by searching repository branches.
     *
     * @param Project $project The project entity containing repository info and API token.
     * @param string $cardId The ID of the card or branch name to search for (e.g., "CDA-115").
     * @return string|null The full branch name if found, otherwise null.
     */
    public function findBranchByCard(Project $project, string $cardId): ?string
    {
        // Se o input não parecer um card, assumimos que já é o nome da branch.
        // Pode refinar esta lógica para ser mais específica (ex: verificar se a branch existe).
        if (!preg_match('/^[A-Z]+-\d+$/i', $cardId)) {
            return $cardId;
        }

        if ($project->getProvider() === 'github') {
            return $this->findGithubBranch($project, $cardId);
        }

        if ($project->getProvider() === 'gitlab') {
            // A lógica para o GitLab seria implementada aqui.
            $this->logger->warning('A funcionalidade de busca de branch para o GitLab ainda não foi implementada.');
            return null;
        }

        return null;
    }

    private function findGithubBranch(Project $project, string $cardId): ?string
    {
        // Exemplo de URL: https://github.com/usuario/repositorio -> extrai "usuario/repositorio"
        $repoPath = parse_url($project->getRepositoryUrl(), PHP_URL_PATH);
        $repoPath = trim($repoPath, '/');

        if (empty($repoPath)) {
            $this->logger->error("Não foi possível extrair o caminho do repositório da URL: {$project->getRepositoryUrl()}");
            return null;
        }

        $apiUrl = "https://api.github.com/repos/{$repoPath}/branches";
        $token = $this->encryptionService->decrypt($project->getApiToken());

        try {
            $response = $this->client->request('GET', $apiUrl, [
                'headers' => [
                    'Authorization' => "Bearer {$token}",
                    'Accept' => 'application/vnd.github.v3+json',
                ],
            ]);

            if ($response->getStatusCode() !== 200) {
                $this->logger->error("Erro na API do GitHub [{$response->getStatusCode()}]: " . $response->getContent(false));
                return null;
            }

            $branches = $response->toArray();

            // Procura por uma branch cujo nome contenha o ID do card
            foreach ($branches as $branch) {
                if (str_contains($branch['name'], $cardId)) {
                    $this->logger->info("Branch encontrada para o card '{$cardId}': {$branch['name']}");
                    return $branch['name'];
                }
            }

        } catch (\Exception $e) {
            $this->logger->error("Falha ao comunicar com a API do GitHub: " . $e->getMessage());
            return null;
        }

        $this->logger->warning("Nenhuma branch encontrada para o card '{$cardId}' no repositório '{$repoPath}'.");
        return null;
    }
}


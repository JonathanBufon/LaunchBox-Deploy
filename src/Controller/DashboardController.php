<?php

namespace App\Controller;

use App\Repository\DeploymentRepository;
use App\Repository\ProjectRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(ProjectRepository $projectRepository, DeploymentRepository $deploymentRepository): Response
    {
        // Período para as estatísticas
        $since30days = new \DateTime('-30 days');
        $since7days = new \DateTime('-7 days');

        // Estatísticas Gerais
        $totalProjects = $projectRepository->count([]);
        $deploysToday = $deploymentRepository->countDeploysSince(new \DateTime('today'));

        $stats = $deploymentRepository->findDeployStatsSince($since7days);
        $totalWeek = ($stats['success'] ?? 0) + ($stats['failed'] ?? 0);
        $successRate = $totalWeek > 0 ? round((($stats['success'] ?? 0) / $totalWeek) * 100) : 0;
        $failureRate = $totalWeek > 0 ? round((($stats['failed'] ?? 0) / $totalWeek) * 100) : 0;

        // Dados para o Gráfico de Deploys por Projeto
        $deployCountData = $deploymentRepository->findDeployCountPerProject($since30days);

        // Dados para o novo Gráfico de Sucesso vs. Falha
        $statusCountData = $deploymentRepository->findDeployStatusCountPerProject($since30days);
        $statusChartLabels = array_keys($statusCountData);
        $successData = [];
        $failedData = [];
        foreach ($statusCountData as $data) {
            $successData[] = $data['success'];
            $failedData[] = $data['failed'];
        }

        return $this->render('dashboard/index.html.twig', [
            'totalProjects' => $totalProjects,
            'deploysToday' => $deploysToday,
            'successRate' => $successRate,
            'failureRate' => $failureRate,
            'deployCountChartLabels' => json_encode(array_keys($deployCountData)),
            'deployCountChartData' => json_encode(array_values($deployCountData)),
            'statusChartLabels' => json_encode($statusChartLabels),
            'statusChartSuccessData' => json_encode($successData),
            'statusChartFailedData' => json_encode($failedData),
        ]);
    }
}


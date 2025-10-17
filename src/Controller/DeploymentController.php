<?php

namespace App\Controller;

use App\Entity\Deployment;
use App\Form\DeploymentType;
use App\Message\DeployMessage;
use App\Repository\DeploymentRepository;
use App\Service\GitService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/deployment')]
class DeploymentController extends AbstractController
{
    #[Route('/', name: 'app_deployment_index', methods: ['GET'])]
    public function index(DeploymentRepository $deploymentRepository): Response
    {
        $deployments = $deploymentRepository->findBy([], ['createdAt' => 'DESC']);

        return $this->render('deployment/index.html.twig', [
            'deployments' => $deployments,
        ]);
    }

    #[Route('/new', name: 'app_deployment_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        GitService $gitService,
        MessageBusInterface $messageBus
    ): Response {
        $deployment = new Deployment();
        $form = $this->createForm(DeploymentType::class, $deployment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $branchOrCard = $form->get('branch')->getData();
            $project = $deployment->getProject();

            $branchName = $gitService->findBranchByCard($project, $branchOrCard);

            if ($branchName === null) {
                $this->addFlash('error', "Não foi possível encontrar uma branch correspondente para '{$branchOrCard}'.");

                return $this->render('deployment/new.html.twig', [
                    'deployment' => $deployment,
                    'form' => $form,
                ]);
            }

            $deployment->setBranch($branchName);
            $deployment->setCard($branchOrCard);

            $entityManager->persist($deployment);
            $entityManager->flush();

            $messageBus->dispatch(new DeployMessage($deployment->getId()));

            $this->addFlash('success', "Deploy para a branch '{$branchName}' foi agendado e está a ser iniciado.");

            return $this->redirectToRoute('app_deployment_show', ['id' => $deployment->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('deployment/new.html.twig', [
            'deployment' => $deployment,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_deployment_show', methods: ['GET'])]
    public function show(Deployment $deployment): Response
    {
        return $this->render('deployment/show.html.twig', [
            'deployment' => $deployment,
        ]);
    }

    #[Route('/{id}/logs', name: 'app_deployment_logs', methods: ['GET'])]
    public function logs(Deployment $deployment): JsonResponse
    {
        $logFile = $deployment->getLogFile();
        $content = 'Aguardando a criação do ficheiro de log...'; // Conteúdo padrão

        if ($logFile && file_exists($logFile)) {
            $fileContent = file_get_contents($logFile);

            if ($fileContent !== false) {
                // CORREÇÃO: Garante que o conteúdo é UTF-8 válido, substituindo caracteres inválidos.
                $content = mb_convert_encoding($fileContent, 'UTF-8', 'UTF-8');
            } else {
                // Lida com o caso em que a leitura do ficheiro falha por alguma razão.
                $content = "Erro ao ler o ficheiro de log: {$logFile}";
            }
        }

        return $this->json([
            'content' => $content,
            'status' => $deployment->getStatus()
        ]);
    }
}


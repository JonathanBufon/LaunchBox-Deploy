<?php

namespace App\Repository;

use App\Entity\Deployment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Deployment>
 *
 * @method Deployment|null find($id, $lockMode = null, $lockVersion = null)
 * @method Deployment|null findOneBy(array $criteria, array $orderBy = null)
 * @method Deployment[]    findAll()
 * @method Deployment[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class DeploymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Deployment::class);
    }

    public function countDeploysSince(\DateTimeInterface $since): int
    {
        return $this->createQueryBuilder('d')
            ->select('count(d.id)')
            ->where('d.createdAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findDeployStatsSince(\DateTimeInterface $since): array
    {
        $results = $this->createQueryBuilder('d')
            ->select('d.status', 'count(d.id) as count')
            ->where('d.createdAt >= :since')
            ->andWhere("d.status IN ('success', 'failed')")
            ->setParameter('since', $since)
            ->groupBy('d.status')
            ->getQuery()
            ->getResult();

        $stats = [];
        foreach ($results as $result) {
            $stats[$result['status']] = (int) $result['count'];
        }

        return $stats;
    }

    public function findDeployCountPerProject(\DateTimeInterface $since): array
    {
        $results = $this->createQueryBuilder('d')
            ->select('p.name as projectName', 'count(d.id) as deployCount')
            ->join('d.project', 'p')
            ->where('d.createdAt >= :since')
            ->setParameter('since', $since)
            ->groupBy('p.name')
            ->orderBy('deployCount', 'DESC')
            ->getQuery()
            ->getResult();

        return array_column($results, 'deployCount', 'projectName');
    }

    /**
     * Encontra a contagem de sucessos e falhas por projeto desde uma determinada data.
     * @return array<string, array<string, int>>
     */
    public function findDeployStatusCountPerProject(\DateTimeInterface $since): array
    {
        $results = $this->createQueryBuilder('d')
            ->select('p.name as projectName', 'd.status', 'count(d.id) as deployCount')
            ->join('d.project', 'p')
            ->where('d.createdAt >= :since')
            ->andWhere("d.status IN ('success', 'failed')")
            ->setParameter('since', $since)
            ->groupBy('p.name', 'd.status')
            ->getQuery()
            ->getResult();

        $data = [];
        foreach ($results as $result) {
            $projectName = $result['projectName'];
            $status = $result['status'];
            $count = (int) $result['deployCount'];

            if (!isset($data[$projectName])) {
                // Inicializa ambos para garantir que todos os projetos tenham as duas chaves
                $data[$projectName] = ['success' => 0, 'failed' => 0];
            }
            $data[$projectName][$status] = $count;
        }

        return $data;
    }
}


<?php

namespace App\Repository;

use App\Entity\Project;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository pour l'entité Project.
 *
 * Fournit des méthodes de requête personnalisées pour récupérer les projets
 * de façon sécurisée (filtrés par utilisateur).
 *
 * @extends ServiceEntityRepository<Project>
 */
class ProjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    /**
     * Retourne uniquement les projets dont l'utilisateur est membre.
     *
     * On jointure via la relation ManyToMany users (table project_members)
     * pour ne récupérer que les projets accessibles par cet utilisateur.
     * Évite d'exposer des projets auxquels l'utilisateur n'appartient pas.
     *
     * @return Project[]
     */
    public function findForUser(User $user): array
    {
        return $this->createQueryBuilder('p')
            ->distinct()
            ->innerJoin('p.users', 'u')
            ->andWhere('u = :user')
            ->setParameter('user', $user)
            ->orderBy('p.project_createdAt', 'DESC')
            ->addOrderBy('p.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}

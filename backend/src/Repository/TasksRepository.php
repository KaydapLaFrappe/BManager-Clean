<?php

namespace App\Repository;

use App\Entity\Project;
use App\Entity\Status;
use App\Entity\Tasks;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository pour l'entité Tasks.
 *
 * Fournit des méthodes de requête avancées pour récupérer les tâches
 * filtrées par projet, utilisateur ou statut, à partir de DQL Doctrine.
 *
 * @extends ServiceEntityRepository<Tasks>
 */
class TasksRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Tasks::class);
    }

    /**
     * Retourne toutes les tâches d'un projet, triées par date d'échéance.
     *
     * Attention : le contrôleur appelant DOIT vérifier que l'utilisateur
     * est membre du projet avant d'appeler cette méthode.
     *
     * @return Tasks[]
     */
    public function findByProject(Project $project): array
    {
        return $this->createQueryBuilder('t')
            ->distinct()
            ->andWhere('t.task_project = :project')
            ->setParameter('project', $project)
            ->orderBy('t.task_dueDate', 'ASC')
            ->addOrderBy('t.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les tâches d'un projet visibles par un utilisateur.
     *
     * Retourne les tâches assignées à cet utilisateur OU non assignées,
     * ce qui évite de masquer des tâches non attribuées dans le projet.
     * Utile pour la vue kanban d'un projet.
     *
     * @return Tasks[]
     */
    public function findForUserInProject(User $user, Project $project): array
    {
        return $this->createQueryBuilder('t')
            ->distinct()
            ->leftJoin('t.users', 'u')
            ->andWhere('t.task_project = :project')
            ->andWhere('u = :user OR u IS NULL')
            ->setParameter('project', $project)
            ->setParameter('user', $user)
            ->orderBy('t.task_dueDate', 'ASC')
            ->addOrderBy('t.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne toutes les tâches des projets dont l'utilisateur est membre.
     *
     * On jointure d'abord les projets via task_project, puis les membres du projet.
     * Cela garantit que l'utilisateur ne voit que les tâches de SES projets,
     * même si d'autres tâches existent dans d'autres projets.
     *
     * @return Tasks[]
     */
    public function findForUser(User $user): array
    {
        return $this->createQueryBuilder('t')
            ->distinct()
            ->join('t.task_project', 'p')
            ->join('p.users', 'u')
            ->andWhere('u = :user')
            ->setParameter('user', $user)
            ->orderBy('t.task_dueDate', 'ASC')
            ->addOrderBy('t.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne uniquement les tâches assignées à un utilisateur donné.
     *
     * Diffère de findForUser() : ici on filtre sur les tâches directement
     * assignées à l'utilisateur (via la ManyToMany user_tasks), pas sur
     * l'appartenance au projet. Utile pour le tableau de bord personnel.
     *
     * @return Tasks[]
     */
    public function findAssignedToUser(User $user): array
    {
        return $this->createQueryBuilder('t')
            ->distinct()
            ->join('t.users', 'u')
            ->andWhere('u = :user')
            ->setParameter('user', $user)
            ->orderBy('t.task_dueDate', 'ASC')
            ->addOrderBy('t.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte le nombre de tâches par statut pour un projet donné.
     *
     * Retourne un tableau associatif ['statusName' => count].
     * Utile pour générer des graphiques de répartition des tâches
     * dans le tableau de bord (ex : graphique camembert ou barres).
     *
     * @return array<string, int>
     */
    public function countByStatusForProject(Project $project): array
    {
        $results = $this->createQueryBuilder('t')
            ->select('s.status_name, COUNT(t.id) as task_count')
            ->leftJoin('t.task_status', 's')
            ->andWhere('t.task_project = :project')
            ->setParameter('project', $project)
            ->groupBy('s.status_name')
            ->getQuery()
            ->getResult();

        // On transforme le résultat en tableau simple [statusName => count]
        $counts = [];
        foreach ($results as $row) {
            $counts[$row['status_name'] ?? 'Sans statut'] = (int) $row['task_count'];
        }

        return $counts;
    }
}

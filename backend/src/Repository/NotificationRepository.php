<?php

namespace App\Repository;

use App\Entity\Notification;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository pour l'entité Notification.
 *
 * Fournit des méthodes de requête pour récupérer les notifications
 * filtrées par utilisateur et par statut de lecture.
 *
 * @extends ServiceEntityRepository<Notification>
 */
class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    /**
     * Retourne les notifications non lues d'un utilisateur, triées de la plus récente à la plus ancienne.
     *
     * Utilisée par le contrôleur AJAX pour afficher le badge de notifications
     * dans la barre de navigation. On filtre sur isRead = false pour ne montrer
     * que les nouvelles notifications à l'utilisateur.
     *
     * @return Notification[]
     */
    public function findUnreadByUser(User $user): array
    {
        return $this->createQueryBuilder('n')
            ->andWhere('n.users = :user')
            ->andWhere('n.isRead = false')
            ->orderBy('n.createdAt', 'DESC')
            ->setParameter('user', $user)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne toutes les notifications d'un utilisateur, lues ou non,
     * triées de la plus récente à la plus ancienne.
     *
     * Utilisée sur la page "Mes notifications" pour afficher l'historique complet.
     *
     * @return Notification[]
     */
    public function findAllForUser(User $user): array
    {
        return $this->createQueryBuilder('n')
            ->andWhere('n.users = :user')
            ->orderBy('n.createdAt', 'DESC')
            ->setParameter('user', $user)
            ->getQuery()
            ->getResult();
    }

    /**
     * Marque toutes les notifications non lues d'un utilisateur comme lues.
     *
     * On utilise une requête DQL UPDATE pour mettre à jour toutes les entrées
     * en une seule requête SQL, plus performant que de les charger et les modifier
     * une par une (évite le N+1).
     */
    public function markAllAsReadForUser(User $user): void
    {
        $this->createQueryBuilder('n')
            ->update()
            ->set('n.isRead', ':true')
            ->andWhere('n.users = :user')
            ->andWhere('n.isRead = false')
            ->setParameter('true', true)
            ->setParameter('user', $user)
            ->getQuery()
            ->execute();
    }
}

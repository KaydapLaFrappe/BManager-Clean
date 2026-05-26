<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\User;
use App\Entity\Tasks;
use App\Entity\Project;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service NotificationService – centralise la création et l'envoi de notifications.
 *
 * Toutes les notifications de l'application passent par ce service,
 * ce qui évite de dupliquer la logique de création dans les contrôleurs.
 * Il persiste les notifications en base via l'EntityManager Doctrine.
 */
class NotificationService
{
    public function __construct(
        private EntityManagerInterface $em
    ) {}

    /**
     * Crée et persiste une notification générique pour un utilisateur.
     *
     * Méthode centrale utilisée par les contrôleurs pour notifier un utilisateur
     * d'un événement quelconque. Le lien est optionnel (null accepté) car certaines
     * notifications sont purement informatives.
     *
     * @param User        $user    Destinataire de la notification
     * @param string      $type    Type d'événement (ex: 'task_assigned', 'task_created')
     * @param string      $message Texte lisible de la notification
     * @param string|null $link    URL optionnelle vers la ressource concernée
     */
    public function notify(
        User $user,
        string $type,
        string $message,
        ?string $link = null
    ): void {
        $notification = new Notification();

        // On associe la notification à son destinataire (relation "Recevoir" du MCD)
        $notification->setUsers($user);
        $notification->setType($type);
        $notification->setMessage($message);

        // setLink accepte null depuis la correction de l'entité Notification
        $notification->setLink($link);
        $notification->setIsRead(false);
        $notification->setCreatedAt(new \DateTimeImmutable());

        $this->em->persist($notification);
        $this->em->flush();
    }

    /**
     * Notifie un utilisateur qu'une tâche lui a été assignée.
     *
     * Méthode spécialisée qui génère automatiquement un message contextualisé
     * (avec le nom de l'assigneur, de la tâche et du projet) et un lien
     * vers la page de détail de la tâche.
     *
     * @param User    $receiver  Utilisateur qui reçoit la notification
     * @param Tasks   $task      Tâche assignée
     * @param Project $project   Projet auquel appartient la tâche
     * @param User    $assigner  Utilisateur qui a fait l'assignation
     */
    public function notifyTaskAssigned(User $receiver, Tasks $task, Project $project, User $assigner): void
    {
        $message = sprintf(
            "%s vous a assigné la tâche \"%s\" dans le projet \"%s\".",
            $assigner->getName(),
            $task->getTaskTitle(),
            $project->getProjectName()
        );

        $notification = new Notification();
        $notification->setUsers($receiver);
        $notification->setType('task_assigned');
        $notification->setMessage($message);
        $notification->setLink('/front/tasks/show/' . $task->getId());
        $notification->setIsRead(false);
        $notification->setCreatedAt(new \DateTimeImmutable());

        $this->em->persist($notification);
        $this->em->flush();
    }
}

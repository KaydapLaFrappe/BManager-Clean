<?php

namespace App\Service;

use App\Entity\Th;
use App\Entity\Tasks;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service TaskHistoryService – enregistre les entrées d'historique des tâches.
 *
 * Chaque modification significative d'une tâche (création, édition, suppression)
 * doit être tracée via ce service. Cela alimente l'entité Th (Task History)
 * et permet un audit complet des changements dans l'application.
 */
class TaskHistoryService
{
    public function __construct(private EntityManagerInterface $em) {}

    /**
     * Crée et persiste une entrée d'historique pour une tâche.
     *
     * Appelée depuis les contrôleurs après chaque modification d'une tâche
     * (création, édition, suppression). L'auteur est nullable pour les actions
     * système ou dans le cas où l'utilisateur a été supprimé.
     *
     * @param Tasks       $task    Tâche concernée par la modification
     * @param string      $message Description de la modification (ex: "Tâche créée")
     * @param User|null   $author  Utilisateur à l'origine de la modification (null si système)
     */
    public function log(Tasks $task, string $message, ?User $author = null): void
    {
        $entry = new Th();
        $entry->setTask($task);
        $entry->setThChangelog($message);

        // L'auteur est nullable : null si action système ou utilisateur supprimé
        $entry->setAuthor($author);

        $this->em->persist($entry);
        $this->em->flush();
    }
}

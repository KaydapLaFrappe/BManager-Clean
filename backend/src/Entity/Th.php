<?php

namespace App\Entity;

use App\Repository\ThRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Entité Th (Task History) – représente une entrée dans l'historique des modifications d'une tâche.
 *
 * Conformément au MCD :
 * - Liée à une Tasks (ManyToOne) : chaque entrée concerne une tâche précise.
 * - Liée à un User auteur nullable (ManyToOne) : l'auteur peut être null si l'action
 *   est système (ex : modification automatique) ou si l'utilisateur a été supprimé.
 *
 * Cette entité permet de tracer toutes les modifications importantes d'une tâche
 * (création, changement de statut, d'assigné, etc.) à des fins d'audit.
 */
#[ORM\Entity(repositoryClass: ThRepository::class)]
class Th
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Message décrivant la modification effectuée sur la tâche.
     * Ex : "Tâche créée", "Statut changé de 'À faire' à 'En cours'".
     */
    #[ORM\Column(length: 255)]
    private ?string $th_changelog = null;

    /**
     * Date et heure de la modification.
     * Initialisée automatiquement dans le constructeur à la date courante.
     */
    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTime $th_updatedAt = null;

    /**
     * Tâche concernée par cette entrée d'historique (relation du MCD).
     * ManyToOne : plusieurs entrées d'historique peuvent concerner la même tâche.
     */
    #[ORM\ManyToOne(targetEntity: Tasks::class, inversedBy: 'history')]
    private ?Tasks $task = null;

    /**
     * Auteur de la modification – nullable.
     * Peut être null si l'action est automatique ou si l'utilisateur est supprimé.
     * ManyToOne vers User sans inversedBy car on n'a pas besoin de lister
     * l'historique depuis l'utilisateur.
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    private ?User $author = null;

    public function __construct()
    {
        $this->th_updatedAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getThChangelog(): ?string
    {
        return $this->th_changelog;
    }

    public function setThChangelog(string $th_changelog): static
    {
        $this->th_changelog = $th_changelog;
        return $this;
    }

    public function getThUpdatedAt(): ?\DateTime
    {
        return $this->th_updatedAt;
    }

    public function setThUpdatedAt(\DateTime $th_updatedAt): static
    {
        $this->th_updatedAt = $th_updatedAt;
        return $this;
    }

    public function getTask(): ?Tasks
    {
        return $this->task;
    }

    public function setTask(?Tasks $task): static
    {
        $this->task = $task;
        return $this;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function setAuthor(?User $author): static
    {
        $this->author = $author;
        return $this;
    }
}

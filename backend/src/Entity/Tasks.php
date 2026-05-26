<?php

namespace App\Entity;

use App\Repository\TasksRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Entité Tasks – représente une tâche du projet.
 *
 * Conformément au MCD :
 * - Appartient à un Project (ManyToOne → "Appartenir")
 * - Est assignée à des Users (ManyToMany → "Travailler", table user_tasks)
 * - A une Priority (ManyToOne → "Asso S")
 * - A un Status (ManyToOne → "Etre")
 * - Possède un historique de modifications via Th (OneToMany)
 *
 * Le champ `position` a été supprimé car absent du MCD.
 * Le champ `task_lastChange` est mis à jour automatiquement via la méthode touch().
 */
#[ORM\Entity(repositoryClass: TasksRepository::class)]
class Tasks
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $task_title = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $task_desc = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $task_dueDate = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $task_createdAt = null;

    /**
     * Date de dernière modification de la tâche.
     * Mise à jour automatiquement via la méthode privée touch()
     * à chaque modification de titre, description, priorité, statut, projet ou assignés.
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $task_lastChange = null;

    /**
     * ManyToOne vers Priority (relation "Asso S" du MCD).
     * La priorité est optionnelle (nullable).
     */
    #[ORM\ManyToOne(inversedBy: 'tasks')]
    private ?Priority $task_priority = null;

    /**
     * ManyToOne vers Status (relation "Etre" du MCD).
     * Le statut est optionnel (nullable), un défaut est appliqué à la création.
     */
    #[ORM\ManyToOne(inversedBy: 'tasks')]
    private ?Status $task_status = null;

    /**
     * ManyToOne vers Project (relation "Appartenir" du MCD).
     * Une tâche appartient obligatoirement à un projet (non nullable).
     */
    #[ORM\ManyToOne(inversedBy: 'tasks')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Project $task_project = null;

    /**
     * ManyToMany avec User (relation "Travailler" du MCD).
     * Le côté propriétaire est User (mappedBy ici sur Tasks).
     * Table de jointure : user_tasks.
     *
     * @var Collection<int, User>
     */
    #[ORM\ManyToMany(targetEntity: User::class, mappedBy: 'tasks')]
    private Collection $users;

    /**
     * OneToMany vers Th (historique des modifications).
     * cascade: ['persist', 'remove'] : les entrées d'historique sont
     * supprimées automatiquement avec la tâche.
     *
     * @var Collection<int, Th>
     */
    #[ORM\OneToMany(mappedBy: 'task', targetEntity: Th::class, cascade: ['persist', 'remove'])]
    private Collection $history;

    public function __construct()
    {
        $this->users = new ArrayCollection();
        $this->history = new ArrayCollection();
        $this->task_createdAt = new \DateTimeImmutable();
        $this->task_lastChange = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTaskTitle(): ?string
    {
        return $this->task_title;
    }

    public function setTaskTitle(string $task_title): static
    {
        $this->task_title = $task_title;
        $this->touch();
        return $this;
    }

    public function getTaskDesc(): ?string
    {
        return $this->task_desc;
    }

    public function setTaskDesc(string $task_desc): static
    {
        $this->task_desc = $task_desc;
        $this->touch();
        return $this;
    }

    public function getTaskDueDate(): ?\DateTimeImmutable
    {
        return $this->task_dueDate;
    }

    public function setTaskDueDate(?\DateTimeImmutable $task_dueDate): static
    {
        $this->task_dueDate = $task_dueDate;
        $this->touch();
        return $this;
    }

    public function getTaskCreatedAt(): ?\DateTimeImmutable
    {
        return $this->task_createdAt;
    }

    public function setTaskCreatedAt(\DateTimeImmutable $task_createdAt): static
    {
        $this->task_createdAt = $task_createdAt;
        return $this;
    }

    public function getTaskLastChange(): ?\DateTimeImmutable
    {
        return $this->task_lastChange;
    }

    public function setTaskLastChange(\DateTimeImmutable $task_lastChange): static
    {
        $this->task_lastChange = $task_lastChange;
        return $this;
    }

    public function getTaskPriority(): ?Priority
    {
        return $this->task_priority;
    }

    public function setTaskPriority(?Priority $task_priority): static
    {
        $this->task_priority = $task_priority;
        $this->touch();
        return $this;
    }

    public function getTaskStatus(): ?Status
    {
        return $this->task_status;
    }

    public function setTaskStatus(?Status $task_status): static
    {
        $this->task_status = $task_status;
        $this->touch();
        return $this;
    }

    public function getTaskProject(): ?Project
    {
        return $this->task_project;
    }

    public function setTaskProject(?Project $task_project): static
    {
        $this->task_project = $task_project;
        $this->touch();
        return $this;
    }

    /**
     * @return Collection<int, User>
     */
    public function getUsers(): Collection
    {
        return $this->users;
    }

    public function addUser(User $user): static
    {
        if (!$this->users->contains($user)) {
            $this->users->add($user);
            $user->addTask($this);
            $this->touch();
        }
        return $this;
    }

    public function removeUser(User $user): static
    {
        if ($this->users->removeElement($user)) {
            $user->removeTask($this);
            $this->touch();
        }
        return $this;
    }

    /**
     * @return Collection<int, Th>
     */
    public function getHistory(): Collection
    {
        return $this->history;
    }

    public function addHistory(Th $entry): static
    {
        if (!$this->history->contains($entry)) {
            $this->history->add($entry);
            $entry->setTask($this);
        }
        return $this;
    }

    public function removeHistory(Th $entry): static
    {
        if ($this->history->removeElement($entry)) {
            if ($entry->getTask() === $this) {
                $entry->setTask(null);
            }
        }
        return $this;
    }

    /**
     * Retourne true si la tâche est en retard (date d'échéance dépassée et non terminée).
     * Utilisé dans les templates Twig pour afficher un indicateur visuel.
     */
    public function isLate(): bool
    {
        if (!$this->task_dueDate) {
            return false;
        }

        $now = new \DateTimeImmutable();
        $isTerminee = $this->task_status
            && method_exists($this->task_status, 'getStatusName')
            && mb_strtolower($this->task_status->getStatusName()) === 'terminée';

        return $this->task_dueDate < $now && !$isTerminee;
    }

    /**
     * Met à jour task_lastChange à maintenant.
     * Appelée automatiquement par les setters qui modifient des données métier.
     */
    private function touch(): void
    {
        $this->task_lastChange = new \DateTimeImmutable();
    }
}

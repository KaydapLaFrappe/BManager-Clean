<?php

namespace App\Entity;

use App\Repository\StatusRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Entité Status – représente l'état d'une tâche (ex : "À faire", "En cours", "Terminée").
 *
 * Conformément au MCD, chaque statut possède un nom et une couleur
 * (ex : 'success', 'warning', 'danger', 'secondary') utilisée pour l'affichage
 * dans les badges Bootstrap des vues Twig.
 */
#[ORM\Entity(repositoryClass: StatusRepository::class)]
class Status
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $status_name = null;

    /**
     * Couleur Bootstrap associée au statut.
     * Exemples : 'success' (vert), 'warning' (orange), 'danger' (rouge), 'secondary' (gris).
     * Utilisée dans les templates Twig pour colorier les badges de statut.
     */
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $couleur = null;

    /**
     * Liste des tâches ayant ce statut.
     * OneToMany : un statut peut être appliqué à plusieurs tâches.
     *
     * @var Collection<int, Tasks>
     */
    #[ORM\OneToMany(targetEntity: Tasks::class, mappedBy: 'task_status')]
    private Collection $tasks;

    public function __construct()
    {
        $this->tasks = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatusName(): ?string
    {
        return $this->status_name;
    }

    public function setStatusName(string $status_name): static
    {
        $this->status_name = $status_name;

        return $this;
    }

    public function getCouleur(): ?string
    {
        return $this->couleur;
    }

    public function setCouleur(?string $couleur): static
    {
        $this->couleur = $couleur;

        return $this;
    }

    /**
     * @return Collection<int, Tasks>
     */
    public function getTasks(): Collection
    {
        return $this->tasks;
    }

    public function addTask(Tasks $task): static
    {
        if (!$this->tasks->contains($task)) {
            $this->tasks->add($task);
            $task->setTaskStatus($this);
        }

        return $this;
    }

    public function removeTask(Tasks $task): static
    {
        if ($this->tasks->removeElement($task)) {
            // On remet le côté propriétaire à null si c'est encore ce statut
            if ($task->getTaskStatus() === $this) {
                $task->setTaskStatus(null);
            }
        }

        return $this;
    }
}

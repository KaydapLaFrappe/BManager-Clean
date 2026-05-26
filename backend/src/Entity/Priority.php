<?php

namespace App\Entity;

use App\Repository\PriorityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Entité Priority – représente le niveau de priorité d'une tâche
 * (ex : "Faible", "Moyenne", "Haute", "Critique").
 *
 * Conformément au MCD, chaque priorité possède :
 * - un nom (priority_name)
 * - une couleur Bootstrap pour l'affichage (couleur)
 * - un niveau numérique pour le tri (niveau : 1 = faible, 4 = critique par exemple)
 */
#[ORM\Entity(repositoryClass: PriorityRepository::class)]
class Priority
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $priority_name = null;

    /**
     * Couleur Bootstrap associée à la priorité.
     * Exemples : 'secondary' (faible), 'warning' (moyenne), 'danger' (haute), 'dark' (critique).
     * Utilisée dans les templates Twig pour colorier les badges de priorité.
     */
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $couleur = null;

    /**
     * Niveau numérique permettant de trier les priorités.
     * Plus le niveau est élevé, plus la priorité est haute.
     * Ex : 1 = Faible, 2 = Moyenne, 3 = Haute, 4 = Critique.
     */
    #[ORM\Column(nullable: true)]
    private ?int $niveau = null;

    /**
     * Liste des tâches ayant cette priorité.
     * OneToMany : une priorité peut être appliquée à plusieurs tâches.
     *
     * @var Collection<int, Tasks>
     */
    #[ORM\OneToMany(targetEntity: Tasks::class, mappedBy: 'task_priority')]
    private Collection $tasks;

    public function __construct()
    {
        $this->tasks = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPriorityName(): ?string
    {
        return $this->priority_name;
    }

    public function setPriorityName(string $priority_name): static
    {
        $this->priority_name = $priority_name;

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

    public function getNiveau(): ?int
    {
        return $this->niveau;
    }

    public function setNiveau(?int $niveau): static
    {
        $this->niveau = $niveau;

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
            $task->setTaskPriority($this);
        }

        return $this;
    }

    public function removeTask(Tasks $task): static
    {
        if ($this->tasks->removeElement($task)) {
            // On remet le côté propriétaire à null si c'est encore cette priorité
            if ($task->getTaskPriority() === $this) {
                $task->setTaskPriority(null);
            }
        }

        return $this;
    }
}

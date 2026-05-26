<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Entité User – représente un utilisateur de l'application.
 *
 * Implémente UserInterface (requis par Symfony Security) et
 * PasswordAuthenticatedUserInterface (pour le hashage du mot de passe).
 *
 * Conformément au MCD :
 * - Les rôles sont gérés via une relation ManyToMany avec l'entité Role
 *   (table de jointure user_role), et non plus via un champ JSON.
 * - Les projets auxquels l'utilisateur participe sont accessibles via
 *   la relation ManyToMany avec Project (table project_members).
 * - Les tâches assignées à l'utilisateur sont accessibles via
 *   la relation ManyToMany avec Tasks (table user_tasks).
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[UniqueEntity(fields: ['email'], message: 'There is already an account with this email')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private ?string $email = null;

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $name = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    /**
     * ManyToMany avec Role : on utilise une entité Role plutôt qu'un JSON
     * pour respecter le MCD et faciliter la gestion des droits en base.
     * by_reference: false est obligatoire pour que Doctrine détecte les changements
     * sur les collections ManyToMany.
     * La table de jointure s'appelle user_role.
     *
     * @var Collection<int, Role>
     */
    #[ORM\ManyToMany(targetEntity: Role::class, inversedBy: 'users')]
    #[ORM\JoinTable(name: 'user_role')]
    private Collection $roleEntities;

    /**
     * ManyToMany avec Project (relation "Participer" du MCD).
     * Le côté propriétaire est Project (mappedBy ici).
     *
     * @var Collection<int, Project>
     */
    #[ORM\ManyToMany(targetEntity: Project::class, mappedBy: 'users')]
    private Collection $projects;

    /**
     * ManyToMany avec Tasks (relation "Travailler" du MCD).
     * L'utilisateur est le côté propriétaire (inversedBy sur Tasks).
     * Table de jointure : user_tasks.
     *
     * @var Collection<int, Tasks>
     */
    #[ORM\ManyToMany(targetEntity: Tasks::class, inversedBy: 'users')]
    #[ORM\JoinTable(name: 'user_tasks')]
    private Collection $tasks;

    /**
     * Nécessaire pour le flow d'inscription avec vérification d'email.
     */
    #[ORM\Column]
    private bool $isVerified = false;

    /**
     * OneToMany avec Notification (relation "Recevoir" du MCD).
     * Un utilisateur peut recevoir plusieurs notifications.
     *
     * @var Collection<int, Notification>
     */
    #[ORM\OneToMany(targetEntity: Notification::class, mappedBy: 'users')]
    private Collection $notifications;

    public function __construct()
    {
        $this->roleEntities = new ArrayCollection();
        $this->projects = new ArrayCollection();
        $this->tasks = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->notifications = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;
        return $this;
    }

    /**
     * Identifiant unique de l'utilisateur pour Symfony Security.
     * On utilise l'email comme identifiant.
     */
    public function getUserIdentifier(): string
    {
        return $this->email ?? '';
    }

    /**
     * Retourne les rôles sous forme de tableau de chaînes, comme exigé
     * par UserInterface de Symfony Security.
     *
     * On mappe les entités Role en leur propriété role_nom (ex: 'ROLE_ADMIN'),
     * et on garantit que ROLE_USER est toujours présent même si non affecté.
     *
     * @return string[]
     */
    public function getRoles(): array
    {
        $roles = $this->roleEntities->map(fn(Role $r) => $r->getRoleNom())->toArray();

        // Garantie : tout utilisateur a au minimum ROLE_USER
        if (!in_array('ROLE_USER', $roles, true)) {
            $roles[] = 'ROLE_USER';
        }

        return array_unique($roles);
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;
        return $this;
    }

    /**
     * Efface les credentials sensibles en mémoire après authentification.
     * Requis par UserInterface mais ici sans action (le mot de passe est hashé).
     */
    public function eraseCredentials(): void {}

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    /**
     * Retourne les entités Role associées à cet utilisateur.
     * A ne pas confondre avec getRoles() qui retourne des strings pour Symfony Security.
     *
     * @return Collection<int, Role>
     */
    public function getRoleEntities(): Collection
    {
        return $this->roleEntities;
    }

    /**
     * Ajoute un rôle (entité) à l'utilisateur.
     * by_reference: false n'est pas nécessaire ici car on gère manuellement la synchro.
     */
    public function addRoleEntity(Role $role): static
    {
        if (!$this->roleEntities->contains($role)) {
            $this->roleEntities->add($role);
        }
        return $this;
    }

    public function removeRoleEntity(Role $role): static
    {
        $this->roleEntities->removeElement($role);
        return $this;
    }

    /**
     * @return Collection<int, Project>
     */
    public function getProjects(): Collection
    {
        return $this->projects;
    }

    public function addProject(Project $project): static
    {
        if (!$this->projects->contains($project)) {
            $this->projects->add($project);
        }
        return $this;
    }

    public function removeProject(Project $project): static
    {
        $this->projects->removeElement($project);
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
        }
        return $this;
    }

    public function removeTask(Tasks $task): static
    {
        $this->tasks->removeElement($task);
        return $this;
    }

    public function isVerified(): bool
    {
        return $this->isVerified;
    }

    public function setIsVerified(bool $isVerified): static
    {
        $this->isVerified = $isVerified;
        return $this;
    }

    /**
     * @return Collection<int, Notification>
     */
    public function getNotifications(): Collection
    {
        return $this->notifications;
    }

    public function addNotification(Notification $notification): static
    {
        if (!$this->notifications->contains($notification)) {
            $this->notifications->add($notification);
            $notification->setUsers($this);
        }

        return $this;
    }

    public function removeNotification(Notification $notification): static
    {
        if ($this->notifications->removeElement($notification)) {
            // On remet le côté propriétaire à null si c'est encore cet utilisateur
            if ($notification->getUsers() === $this) {
                $notification->setUsers(null);
            }
        }

        return $this;
    }
}

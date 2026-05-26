<?php

namespace App\Entity;

use App\Repository\RoleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Entité Role – représente un rôle métier (ex : ROLE_ADMIN, ROLE_USER).
 *
 * Le rôle est stocké en base dans une table dédiée et lié aux utilisateurs
 * via une relation ManyToMany (table de jointure user_role).
 * Cette approche remplace l'ancien champ JSON `roles` sur l'entité User,
 * ce qui permet de gérer les droits de façon relationnelle et conforme au MCD.
 */
#[ORM\Entity(repositoryClass: RoleRepository::class)]
class Role
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Nom du rôle, ex : "ROLE_ADMIN", "ROLE_USER".
     * Renommé role_nom pour correspondre au MCD (anciennement role_name).
     */
    #[ORM\Column(length: 255)]
    private ?string $role_nom = null;

    /**
     * ManyToMany inverse avec User.
     * La relation est gérée côté User (mappedBy: 'roleEntities').
     * On accède aux utilisateurs d'un rôle via cette collection.
     *
     * @var Collection<int, User>
     */
    #[ORM\ManyToMany(targetEntity: User::class, mappedBy: 'roleEntities')]
    private Collection $users;

    public function __construct()
    {
        $this->users = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRoleNom(): ?string
    {
        return $this->role_nom;
    }

    public function setRoleNom(string $role_nom): static
    {
        $this->role_nom = $role_nom;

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
            $user->addRoleEntity($this);
        }

        return $this;
    }

    public function removeUser(User $user): static
    {
        if ($this->users->removeElement($user)) {
            $user->removeRoleEntity($this);
        }

        return $this;
    }
}

<?php

namespace App\Entity;

use App\Repository\NotificationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Entité Notification – représente une notification reçue par un utilisateur.
 *
 * Conformément au MCD (relation "Recevoir") :
 * - Une notification est liée à un seul User (ManyToOne).
 * - Elle possède un type (ex : 'task_assigned'), un message, un lien optionnel,
 *   un indicateur de lecture et une date de création.
 *
 * Le champ `link` est nullable car certaines notifications n'ont pas de lien associé.
 */
#[ORM\Entity(repositoryClass: NotificationRepository::class)]
class Notification
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Utilisateur destinataire de la notification (relation "Recevoir" du MCD).
     * ManyToOne : une notification appartient à un seul utilisateur.
     */
    #[ORM\ManyToOne(inversedBy: 'notifications')]
    private ?User $users = null;

    /**
     * Type de notification (ex : 'task_assigned', 'task_updated', 'task_created').
     * Permet de filtrer ou afficher les notifications par catégorie.
     */
    #[ORM\Column(length: 255)]
    private ?string $type = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $message = null;

    /**
     * Lien optionnel vers la ressource concernée (ex : URL d'une tâche).
     * Nullable car certaines notifications sont informatives sans lien direct.
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $link = null;

    /**
     * Indique si la notification a été lue par l'utilisateur.
     * false = non lue (affichée en gras ou avec un badge), true = lue.
     */
    #[ORM\Column]
    private ?bool $isRead = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsers(): ?User
    {
        return $this->users;
    }

    public function setUsers(?User $users): static
    {
        $this->users = $users;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(string $message): static
    {
        $this->message = $message;

        return $this;
    }

    public function getLink(): ?string
    {
        return $this->link;
    }

    /**
     * Accepte null car le lien est optionnel selon le MCD.
     */
    public function setLink(?string $link): static
    {
        $this->link = $link;

        return $this;
    }

    public function isRead(): ?bool
    {
        return $this->isRead;
    }

    public function setIsRead(bool $isRead): static
    {
        $this->isRead = $isRead;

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
}

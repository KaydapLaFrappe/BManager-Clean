<?php

namespace App\Repository;

use App\Entity\Role;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * Repository pour l'entité User.
 *
 * Fournit des méthodes de requête personnalisées en plus des méthodes
 * héritées de ServiceEntityRepository (find, findAll, findBy, findOneBy…).
 *
 * Implémente PasswordUpgraderInterface pour permettre à Symfony Security
 * de re-hasher automatiquement les mots de passe en cas de changement d'algorithme.
 *
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Utilisé par Symfony Security pour mettre à jour (re-hasher) le mot de passe
     * d'un utilisateur automatiquement lorsque l'algorithme de hashage évolue.
     * Cela améliore la sécurité sans obliger l'utilisateur à se reconnecter manuellement.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * Retourne tous les utilisateurs ayant un rôle donné (ex : 'ROLE_USER', 'ROLE_ADMIN').
     *
     * Cette méthode utilise DQL (Doctrine Query Language) en jointure avec l'entité Role,
     * ce qui est plus propre et portable que du SQL brut avec opérateurs JSON PostgreSQL.
     *
     * Exemple d'utilisation : $userRepository->findByRole('ROLE_USER')
     *
     * @return User[]
     */
    public function findByRole(string $roleName): array
    {
        return $this->createQueryBuilder('u')
            // On jointure avec la collection roleEntities de User
            ->innerJoin('u.roleEntities', 'r')
            // On filtre sur le nom du rôle stocké dans l'entité Role
            ->andWhere('r.role_nom = :roleName')
            ->setParameter('roleName', $roleName)
            ->orderBy('u.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}

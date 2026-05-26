<?php

namespace App\Controller;

use App\Entity\Role;
use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Security\EmailVerifier;
use App\Security\UserAuthenticator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

/**
 * Contrôleur RegistrationController – gère l'inscription des nouveaux utilisateurs.
 *
 * À la création d'un compte, le rôle ROLE_USER est automatiquement assigné
 * via l'entité Role (ManyToMany user_role), conformément au MCD.
 * Si le rôle n'existe pas encore en base, il est créé automatiquement.
 */
class RegistrationController extends AbstractController
{
    public function __construct(private EmailVerifier $emailVerifier)
    {
    }

    /**
     * Affiche et traite le formulaire d'inscription.
     *
     * Après inscription réussie :
     *  1. Le mot de passe est hashé (bcrypt via UserPasswordHasherInterface)
     *  2. Le rôle ROLE_USER est assigné via la relation ManyToMany (entité Role)
     *  3. Un email de confirmation est envoyé (SymfonyCasts VerifyEmail)
     *  4. L'utilisateur est connecté automatiquement
     */
    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $userPasswordHasher,
        Security $security,
        EntityManagerInterface $entityManager
    ): Response {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();

            // Hashage du mot de passe (l'algorithme est configuré dans security.yaml)
            $user->setPassword($userPasswordHasher->hashPassword($user, $plainPassword));

            // Assignation du rôle ROLE_USER via l'entité Role (conforme au MCD)
            // On cherche d'abord en base ; si le rôle n'existe pas encore, on le crée.
            $roleUser = $entityManager->getRepository(Role::class)->findOneBy(['role_nom' => 'ROLE_USER']);
            if (!$roleUser) {
                $roleUser = new Role();
                $roleUser->setRoleNom('ROLE_USER');
                $entityManager->persist($roleUser);
            }
            $user->addRoleEntity($roleUser);

            $entityManager->persist($user);
            $entityManager->flush();

            // Envoi de l'email de vérification (SymfonyCasts VerifyEmail Bundle)
            $this->emailVerifier->sendEmailConfirmation('app_verify_email', $user,
                (new TemplatedEmail())
                    ->from(new Address('support@bmanager.com', 'BManager'))
                    ->to((string) $user->getEmail())
                    ->subject('Confirmez votre adresse email')
                    ->htmlTemplate('registration/confirmation_email.html.twig')
            );

            // Connexion automatique après inscription
            return $security->login($user, UserAuthenticator::class, 'main');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }

    /**
     * Vérifie le lien de confirmation d'email reçu par l'utilisateur.
     *
     * Si le lien est valide, isVerified est mis à true sur l'utilisateur.
     * En cas d'erreur (lien expiré, falsifié…), un message flash est affiché.
     */
    #[Route('/verify/email', name: 'app_verify_email')]
    public function verifyUserEmail(Request $request, TranslatorInterface $translator): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        try {
            /** @var User $user */
            $user = $this->getUser();
            $this->emailVerifier->handleEmailConfirmation($request, $user);
        } catch (VerifyEmailExceptionInterface $exception) {
            $this->addFlash('verify_email_error', $translator->trans($exception->getReason(), [], 'VerifyEmailBundle'));
            return $this->redirectToRoute('app_register');
        }

        $this->addFlash('success', 'Votre adresse email a bien été vérifiée.');
        return $this->redirectToRoute('front_accueil');
    }
}

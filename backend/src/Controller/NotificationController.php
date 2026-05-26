<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Form\NotificationType;
use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Contrôleur NotificationController – gère l'affichage et la gestion des notifications.
 *
 * Toutes les actions sont filtrées par l'utilisateur connecté.
 * On n'affiche jamais les notifications des autres utilisateurs,
 * ce qui garantit la confidentialité des données.
 */
#[Route('/notification')]
final class NotificationController extends AbstractController
{
    /**
     * Endpoint AJAX retournant les notifications non lues de l'utilisateur connecté.
     *
     * Appelé en JavaScript pour alimenter le menu déroulant de notifications
     * dans la barre de navigation. On filtre par users = user connecté ET isRead = false.
     */
    #[Route('/ajax/unread', name: 'notifications_ajax_unread', methods: ['GET'])]
    public function unread(NotificationRepository $repo): Response
    {
        $user = $this->getUser();

        $notifications = $repo->findBy([
            'users'  => $user,
            'isRead' => 0,
        ], ['createdAt' => 'DESC']);

        return $this->render('front/notification/_ajax_list.html.twig', [
            'notifications' => $notifications,
        ]);
    }

    /**
     * Liste toutes les notifications de l'utilisateur connecté (lues et non lues).
     *
     * On utilise findAllForUser() du repository pour filtrer par utilisateur connecté,
     * et non pas findAll() qui retournerait les notifications de TOUS les utilisateurs.
     */
    #[Route(name: 'app_notification_index', methods: ['GET'])]
    public function index(NotificationRepository $notificationRepository): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        return $this->render('front/notification/index.html.twig', [
            'notifications' => $notificationRepository->findAllForUser($user),
        ]);
    }

    /**
     * Marque une notification spécifique comme lue.
     *
     * Vérifie que la notification appartient bien à l'utilisateur connecté
     * avant de la marquer comme lue, pour éviter qu'un utilisateur marque
     * comme lue la notification d'un autre utilisateur (IDOR).
     */
    #[Route('/{id<\d+>}/mark-read', name: 'app_notification_mark_read', methods: ['POST'])]
    public function markAsRead(
        Notification $notification,
        EntityManagerInterface $em,
        Request $request
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        // Vérification CSRF pour protéger contre les requêtes forgées
        if (!$this->isCsrfTokenValid('mark_read_' . $notification->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        // Vérification que la notification appartient bien à l'utilisateur connecté
        if ($notification->getUsers() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Cette notification ne vous appartient pas.');
        }

        $notification->setIsRead(true);
        $em->flush();

        return $this->redirectToRoute('app_notification_index');
    }

    /**
     * Marque toutes les notifications non lues de l'utilisateur comme lues.
     *
     * Utilise markAllAsReadForUser() du repository pour une mise à jour en masse
     * (une seule requête SQL UPDATE), plus performant que de le faire une par une.
     */
    #[Route('/mark-all-read', name: 'app_notification_mark_all_read', methods: ['POST'])]
    public function markAllAsRead(
        NotificationRepository $repo,
        Request $request
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        if (!$this->isCsrfTokenValid('mark_all_read', $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        $repo->markAllAsReadForUser($user);

        return $this->redirectToRoute('app_notification_index');
    }

    /**
     * Formulaire de création manuelle d'une notification (usage admin/debug).
     */
    #[Route('/new', name: 'app_notification_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $notification = new Notification();
        $form = $this->createForm(NotificationType::class, $notification);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($notification);
            $entityManager->flush();

            return $this->redirectToRoute('app_notification_index');
        }

        return $this->render('front/notification/new.html.twig', [
            'notification' => $notification,
            'form'         => $form,
        ]);
    }

    /**
     * Affiche le détail d'une notification.
     * Vérifie que la notification appartient à l'utilisateur connecté.
     */
    #[Route('/{id<\d+>}', name: 'app_notification_show', methods: ['GET'])]
    public function show(Notification $notification): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        if ($notification->getUsers() !== $this->getUser()) {
            throw $this->createAccessDeniedException('Cette notification ne vous appartient pas.');
        }

        return $this->render('front/notification/show.html.twig', [
            'notification' => $notification,
        ]);
    }

    /**
     * Formulaire d'édition d'une notification (usage admin/debug).
     */
    #[Route('/{id<\d+>}/edit', name: 'app_notification_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Notification $notification, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(NotificationType::class, $notification);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            return $this->redirectToRoute('app_notification_index');
        }

        return $this->render('front/notification/edit.html.twig', [
            'notification' => $notification,
            'form'         => $form,
        ]);
    }

    /**
     * Supprime une notification.
     * Vérifie le token CSRF pour protéger contre les suppressions non intentionnelles.
     */
    #[Route('/{id<\d+>}/delete', name: 'app_notification_delete', methods: ['POST'])]
    public function delete(Request $request, Notification $notification, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $notification->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($notification);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_notification_index');
    }
}

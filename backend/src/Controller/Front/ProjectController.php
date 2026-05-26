<?php

namespace App\Controller\Front;

use App\Entity\Project;
use App\Form\ProjectType;
use App\Repository\UserRepository;
use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class ProjectController extends AbstractController
{
    /**
     * Liste les projets de l'utilisateur connecté.
     *
     * On utilise findForUser() plutôt que findAll() pour ne récupérer
     * que les projets dont l'utilisateur fait partie (table project_members).
     */
    #[Route('/front/project', name: 'front_project_index')]
    public function index(ProjectRepository $projectRepository): Response
    {
        $projects = $projectRepository->findForUser($this->getUser());

        return $this->render('front/project/index.html.twig', [
            'projects' => $projects,
        ]);
    }

    /**
     * Affiche le détail d'un projet.
     * Vérifie que l'utilisateur est membre du projet avant l'affichage.
     */
    #[Route('/front/project/{id}', name: 'front_project_show', requirements: ['id' => '\d+'])]
    public function show(Project $project): Response
    {
        $this->denyAccessUnlessGrantedToProject($project);

        return $this->render('front/project/show.html.twig', [
            'project' => $project,
        ]);
    }

    /**
     * Formulaire de création d'un nouveau projet.
     *
     * On récupère la liste des utilisateurs disponibles via findByRole('ROLE_USER'),
     * qui interroge maintenant la table user_role (relation ManyToMany) et non plus
     * du JSON brut. L'utilisateur créateur est automatiquement ajouté au projet.
     */
    #[Route('/front/project/new', name: 'front_project_new')]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        UserRepository $userRepository
    ): Response {
        $project = new Project();

        // findByRole utilise maintenant DQL sur l'entité Role (plus de SQL JSON brut)
        $availableUsers = $userRepository->findByRole('ROLE_USER');

        $form = $this->createForm(ProjectType::class, $project, [
            'available_users' => $availableUsers,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // On s'assure que le créateur est toujours membre de son propre projet
            $project->addUser($this->getUser());

            $em->persist($project);
            $em->flush();

            return $this->redirectToRoute('front_project_index');
        }

        return $this->render('front/project/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * Formulaire d'édition d'un projet.
     * Seuls les membres du projet peuvent modifier ses informations.
     */
    #[Route('/front/project/{id}/edit', name: 'front_project_edit', requirements: ['id' => '\d+'])]
    public function edit(
        Project $project,
        Request $request,
        EntityManagerInterface $em,
        UserRepository $userRepository
    ): Response {
        $this->denyAccessUnlessGrantedToProject($project);

        $availableUsers = $userRepository->findByRole('ROLE_USER');

        $form = $this->createForm(ProjectType::class, $project, [
            'available_users' => $availableUsers,
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            return $this->redirectToRoute('front_project_index');
        }

        return $this->render('front/project/edit.html.twig', [
            'form'    => $form->createView(),
            'project' => $project,
        ]);
    }

    /**
     * Supprime un projet avec vérification CSRF.
     *
     * Le token CSRF protège contre les attaques CSRF (Cross-Site Request Forgery),
     * où un site tiers pourrait déclencher une suppression à l'insu de l'utilisateur.
     * orphanRemoval sur la relation Tasks garantit que les tâches du projet sont
     * également supprimées automatiquement.
     */
    #[Route('/front/project/{id}/delete', name: 'front_project_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(
        Request $request,
        Project $project,
        EntityManagerInterface $em
    ): Response {
        $this->denyAccessUnlessGrantedToProject($project);

        if ($this->isCsrfTokenValid('delete' . $project->getId(), $request->request->get('_token'))) {
            $em->remove($project);
            $em->flush();
        }

        return $this->redirectToRoute('front_project_index');
    }

    /**
     * Vérifie que l'utilisateur connecté est membre du projet.
     *
     * Méthode privée réutilisée dans show(), edit() et delete().
     * Lève une AccessDeniedException (→ HTTP 403) si l'utilisateur
     * n'est pas dans la collection users du projet.
     */
    private function denyAccessUnlessGrantedToProject(Project $project): void
    {
        if (!$project->getUsers()->contains($this->getUser())) {
            throw $this->createAccessDeniedException('Accès refusé.');
        }
    }
}

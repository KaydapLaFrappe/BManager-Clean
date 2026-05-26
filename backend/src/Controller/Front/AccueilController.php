<?php

namespace App\Controller\Front;

use App\Repository\ProjectRepository;
use App\Repository\TasksRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
final class AccueilController extends AbstractController
{
    /**
     * Affiche le tableau de bord personnalisé de l'utilisateur connecté.
     *
     * On récupère uniquement les projets et tâches de l'utilisateur courant
     * (et non pas findAll() qui retournerait tout sans filtrage).
     * Les statistiques de tâches par projet/statut alimentent le graphique
     * Chart.js passé en JSON à la vue Twig.
     */
    #[Route('/front', name: 'front_accueil')]
    public function accueil(
        ProjectRepository $projectRepository,
        TasksRepository $tasksRepository
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        // On filtre les projets par utilisateur connecté (via la relation ManyToMany "Participer")
        $projects = $projectRepository->findForUser($user);

        // On filtre les tâches par projets de l'utilisateur (via la relation "Travailler")
        $tasks = $tasksRepository->findForUser($user);

        // Construction des données pour le graphique de répartition des tâches par statut/projet
        $projectsData = [];

        foreach ($tasks as $task) {
            $projectName = $task->getTaskProject()?->getProjectName() ?? 'Sans projet';
            $statusName  = $task->getTaskStatus()?->getStatusName() ?? 'Inconnu';

            if (!isset($projectsData[$projectName])) {
                $projectsData[$projectName] = [
                    'En cours'  => 0,
                    'Terminée'  => 0,
                    'En retard' => 0,
                    'En attente' => 0,
                ];
            }

            if (isset($projectsData[$projectName][$statusName])) {
                $projectsData[$projectName][$statusName]++;
            }
        }

        // Collecte des membres uniques de tous les projets de l'utilisateur.
        // Utilisé par le tableau "Tâches par utilisateur" du dashboard.
        $usersMap = [];
        foreach ($projects as $project) {
            foreach ($project->getUsers() as $member) {
                $usersMap[$member->getId()] = $member;
            }
        }
        $users = array_values($usersMap);

        // Statistiques rapides pour les cartes du tableau de bord
        $totalTasks    = count($tasks);
        $lateTasks     = count(array_filter($tasks, fn($t) => $t->isLate()));
        $totalProjects = count($projects);

        return $this->render('front/accueil/index.html.twig', [
            'projects'      => $projects,
            'tasks'         => $tasks,
            'users'         => $users,
            'projectsData'  => $projectsData,
            'totalTasks'    => $totalTasks,
            'lateTasks'     => $lateTasks,
            'totalProjects' => $totalProjects,
        ]);
    }
}

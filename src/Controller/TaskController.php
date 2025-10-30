<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Task;
use App\Service\TaskService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Task Controller
 *
 * Handles HTTP requests for task management operations.
 * Delegates all business logic to TaskService and manages only
 * request/response handling, rendering, and flash messages.
 *
 * @package App\Controller
 */
class TaskController extends AbstractController
{
    /**
     * @param TaskService $taskService Service for task business logic
     */
    public function __construct(
        private readonly TaskService $taskService
    ) {
    }

    /**
     * Display list of all tasks
     *
     * @return Response The rendered task list page
     */
    #[Route('/', name: 'task_list', methods: ['GET'])]
    public function list(): Response
    {
        $tasks = $this->taskService->getAllTasks();

        return $this->render('task/list.html.twig', [
            'tasks' => $tasks,
        ]);
    }

    /**
     * Create a new task
     *
     * Displays the creation form (GET) or processes the form submission (POST).
     *
     * @param Request $request The HTTP request object
     * @return Response The rendered form or redirect response
     */
    #[Route('/task/new', name: 'task_new', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $errors = [];

        if ($request->isMethod('POST')) {
            $title = $request->request->get('title', '');

            $errors = $this->taskService->validateTitle($title);

            if (empty($errors)) {
                try {
                    $this->taskService->createTask($title);
                    $this->addFlash('success', 'Aufgabe wurde erfolgreich erstellt!');

                    return $this->redirectToRoute('task_list');
                } catch (\InvalidArgumentException $e) {
                    $errors[] = $e->getMessage();
                }
            }
        }

        return $this->render('task/form.html.twig', [
            'errors' => $errors,
        ]);
    }

    /**
     * Edit an existing task
     *
     * Displays the edit form (GET) or processes the form submission (POST).
     *
     * @param Request $request The HTTP request object
     * @param Task $task The task entity to edit (auto-resolved via ParamConverter)
     * @return Response The rendered form or redirect response
     */
    #[Route('/task/{id}/edit', name: 'task_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Task $task): Response
    {
        $errors = [];

        if ($request->isMethod('POST')) {
            $title = $request->request->get('title', '');

            $errors = $this->taskService->validateTitle($title);

            if (empty($errors)) {
                try {
                    $this->taskService->updateTask($task, $title);
                    $this->addFlash('success', 'Aufgabe wurde erfolgreich aktualisiert!');

                    return $this->redirectToRoute('task_list');
                } catch (\InvalidArgumentException $e) {
                    $errors[] = $e->getMessage();
                }
            }
        }

        return $this->render('task/form.html.twig', [
            'task' => $task,
            'errors' => $errors,
        ]);
    }

    /**
     * Toggle the completion status of a task
     *
     * Switches the task between completed and incomplete states.
     *
     * @param Task $task The task entity to toggle (auto-resolved via ParamConverter)
     * @return Response Redirect response to task list
     */
    #[Route('/task/{id}/toggle', name: 'task_toggle', methods: ['GET', 'POST'])]
    public function toggle(Task $task): Response
    {
        $this->taskService->toggleTaskCompletion($task);

        return $this->redirectToRoute('task_list');
    }

    /**
     * Delete a task
     *
     * Permanently removes the task from the system.
     *
     * @param Task $task The task entity to delete (auto-resolved via ParamConverter)
     * @return Response Redirect response to task list
     */
    #[Route('/task/{id}/delete', name: 'task_delete', methods: ['GET', 'POST'])]
    public function delete(Task $task): Response
    {
        $this->taskService->deleteTask($task);
        $this->addFlash('success', 'Aufgabe wurde erfolgreich gelöscht!');

        return $this->redirectToRoute('task_list');
    }
}
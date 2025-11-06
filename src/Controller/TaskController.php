<?php

namespace App\Controller;

use App\Entity\Task;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller for Task Management.
 * @version 2.0
 */
class TaskController extends AbstractController
{
    #[Route('/', name: 'task_list')]
    public function list(EntityManagerInterface $em): Response
    {
        $tasks = $em->getRepository(Task::class)->findAll();
        return $this->render('task/list.html.twig', ['tasks' => $tasks]);
    }

    #[Route('/task/new', name: 'task_new', methods: ['GET', 'POST'])]
    public function create(Request $request, EntityManagerInterface $em): Response
    {
        $errors = [];

        if ($request->isMethod('POST')) {
            $title = $request->request->get('title');

            if (empty($title)) {
                $errors[] = 'Der Titel darf nicht leer sein.';
            } elseif (strlen($title) < 3) {
                $errors[] = 'Der Titel muss mindestens 3 Zeichen lang sein.';
            }

            if (empty($errors)) {
                $task = new Task();
                $task->setTitle($title);
                $task->setCompleted(false);

                $em->persist($task);
                $em->flush();

                $this->addFlash('success', 'Aufgabe wurde erfolgreich erstellt!');
                return $this->redirectToRoute('task_list');
            }
        }

        return $this->render('task/form.html.twig', ['errors' => $errors]);
    }

    #[Route('/task/{id}/edit', name: 'task_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Task $task, EntityManagerInterface $em): Response
    {
        $errors = [];

        if ($request->isMethod('POST')) {
            $title = $request->request->get('title');

            if (empty($title)) {
                $errors[] = 'Der Titel darf nicht leer sein.';
            } elseif (strlen($title) < 3) {
                $errors[] = 'Der Titel muss mindestens 3 Zeichen lang sein.';
            }

            if (empty($errors)) {
                $task->setTitle($title);
                $em->flush();

                $this->addFlash('success', 'Aufgabe aktualisiert!');
                return $this->redirectToRoute('task_list');
            }
        }

        return $this->render('task/form.html.twig', [
            'task' => $task,
            'errors' => $errors
        ]);
    }

    #[Route('/task/{id}/toggle', name: 'task_toggle', methods: ['POST'])]
    public function toggle(Task $task, EntityManagerInterface $em): Response
    {
        $task->setCompleted(!$task->isCompleted());
        $em->flush();

        return $this->redirectToRoute('task_list');
    }

    #[Route('/task/{id}/delete', name: 'task_delete', methods: ['POST'])]
    public function delete(Task $task, EntityManagerInterface $em): Response
    {
        $em->remove($task);
        $em->flush();

        $this->addFlash('success', 'Aufgabe wurde erfolgreich gelöscht!');
        return $this->redirectToRoute('task_list');
    }
}
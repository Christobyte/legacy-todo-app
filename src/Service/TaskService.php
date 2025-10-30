<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Task;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Task Service
 *
 * Manages all business logic related to task operations including
 * creation, updates, validation, toggling completion status, and deletion.
 * Encapsulates all task-related business rules and data persistence.
 *
 * @package App\Service
 */
class TaskService
{
    /**
     * Minimum allowed length for task titles
     */
    private const MIN_TITLE_LENGTH = 3;

    /**
     * @param TaskRepository $taskRepository Repository for task data access
     * @param EntityManagerInterface $entityManager Entity manager for persistence operations
     */
    public function __construct(
        private readonly TaskRepository $taskRepository,
        private readonly EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Retrieve all tasks from the database
     *
     * @return Task[] Array of all task entities
     */
    public function getAllTasks(): array
    {
        return $this->taskRepository->findAll();
    }

    /**
     * Find a specific task by its ID
     *
     * @param int $id The task identifier
     * @return Task|null The task entity or null if not found
     */
    public function getTaskById(int $id): ?Task
    {
        return $this->taskRepository->find($id);
    }

    /**
     * Validate a task title according to business rules
     *
     * @param string|null $title The title to validate
     * @return string[] Array of validation error messages (empty if valid)
     */
    public function validateTitle(?string $title): array
    {
        $errors = [];

        if (empty($title)) {
            $errors[] = 'Der Titel darf nicht leer sein.';
            return $errors;
        }

        if (strlen($title) < self::MIN_TITLE_LENGTH) {
            $errors[] = sprintf(
                'Der Titel muss mindestens %d Zeichen lang sein.',
                self::MIN_TITLE_LENGTH
            );
        }

        return $errors;
    }

    /**
     * Create a new task with the given title
     *
     * Validates the title and persists the task to the database.
     *
     * @param string $title The title for the new task
     * @return Task The newly created task entity
     * @throws \InvalidArgumentException If the title is invalid
     */
    public function createTask(string $title): Task
    {
        $errors = $this->validateTitle($title);

        if (!empty($errors)) {
            throw new \InvalidArgumentException(implode(' ', $errors));
        }

        $task = new Task();
        $task->setTitle($title);
        $task->setCompleted(false);

        $this->entityManager->persist($task);
        $this->entityManager->flush();

        return $task;
    }

    /**
     * Update an existing task with a new title
     *
     * Validates the new title and updates the task in the database.
     *
     * @param Task $task The task entity to update
     * @param string $title The new title for the task
     * @return Task The updated task entity
     * @throws \InvalidArgumentException If the title is invalid
     */
    public function updateTask(Task $task, string $title): Task
    {
        $errors = $this->validateTitle($title);

        if (!empty($errors)) {
            throw new \InvalidArgumentException(implode(' ', $errors));
        }

        $task->setTitle($title);
        $this->entityManager->flush();

        return $task;
    }

    /**
     * Toggle the completion status of a task
     *
     * Changes the completed flag from true to false or vice versa.
     *
     * @param Task $task The task to toggle
     * @return Task The updated task entity
     */
    public function toggleTaskCompletion(Task $task): Task
    {
        $task->setCompleted(!$task->isCompleted());
        $this->entityManager->flush();

        return $task;
    }

    /**
     * Delete a task from the database
     *
     * Permanently removes the task entity from persistence.
     *
     * @param Task $task The task to delete
     * @return void
     */
    public function deleteTask(Task $task): void
    {
        $this->entityManager->remove($task);
        $this->entityManager->flush();
    }
}
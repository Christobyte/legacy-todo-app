<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TaskRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Task Entity
 *
 * Represents a task item in the task management system.
 * Tracks task details including title and completion status.
 *
 * @package App\Entity
 */
#[ORM\Entity(repositoryClass: TaskRepository::class)]
#[ORM\Table(name: 'task')]
class Task
{
    /**
     * Unique identifier for the task
     */
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    /**
     * Title or name of the task
     */
    #[ORM\Column(type: 'string', length: 255)]
    private ?string $title = null;

    /**
     * Completion status of the task
     */
    #[ORM\Column(type: 'boolean')]
    private bool $completed = false;

    /**
     * Get the unique identifier of the task
     *
     * @return int|null The task ID, or null if not yet persisted
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Get the title of the task
     *
     * @return string|null The task title
     */
    public function getTitle(): ?string
    {
        return $this->title;
    }

    /**
     * Set the title of the task
     *
     * @param string $title The new title for the task
     * @return self Returns the task instance for method chaining
     */
    public function setTitle(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    /**
     * Check if the task is completed
     *
     * @return bool True if completed, false otherwise
     */
    public function isCompleted(): bool
    {
        return $this->completed;
    }

    /**
     * Set the completion status of the task
     *
     * @param bool $completed The completion status
     * @return self Returns the task instance for method chaining
     */
    public function setCompleted(bool $completed): self
    {
        $this->completed = $completed;

        return $this;
    }
}
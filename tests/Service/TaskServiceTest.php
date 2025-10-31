<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Task;
use App\Repository\TaskRepository;
use App\Service\TaskService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * TaskService Unit Tests
 *
 * Tests business logic of TaskService in isolation without HTTP layer.
 * Validates task creation, updates, deletion, validation rules, and
 * completion toggling using mocked dependencies.
 *
 * @package App\Tests\Service
 */
class TaskServiceTest extends TestCase
{
    private TaskRepository $taskRepository;
    private EntityManagerInterface $entityManager;
    private TaskService $taskService;

    /**
     * Set up test fixtures before each test
     *
     * Creates mocked dependencies and initializes the TaskService.
     */
    protected function setUp(): void
    {
        $this->taskRepository = $this->createMock(TaskRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->taskService = new TaskService($this->taskRepository, $this->entityManager);
    }

    /**
     * Test that getAllTasks returns all tasks from repository
     */
    public function testGetAllTasksReturnsAllTasks(): void
    {
        // Arrange
        $expectedTasks = [
            $this->createTaskMock(1, 'Task 1'),
            $this->createTaskMock(2, 'Task 2'),
        ];

        $this->taskRepository
            ->expects($this->once())
            ->method('findAll')
            ->willReturn($expectedTasks);

        // Act
        $result = $this->taskService->getAllTasks();

        // Assert
        $this->assertSame($expectedTasks, $result);
        $this->assertCount(2, $result);
    }

    /**
     * Test that getTaskById returns correct task when found
     */
    public function testGetTaskByIdReturnsTaskWhenFound(): void
    {
        // Arrange
        $expectedTask = $this->createTaskMock(1, 'Test Task');

        $this->taskRepository
            ->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($expectedTask);

        // Act
        $result = $this->taskService->getTaskById(1);

        // Assert
        $this->assertSame($expectedTask, $result);
    }

    /**
     * Test that getTaskById returns null when task not found
     */
    public function testGetTaskByIdReturnsNullWhenNotFound(): void
    {
        // Arrange
        $this->taskRepository
            ->expects($this->once())
            ->method('find')
            ->with(999)
            ->willReturn(null);

        // Act
        $result = $this->taskService->getTaskById(999);

        // Assert
        $this->assertNull($result);
    }

    /**
     * Test that validateTitle accepts valid title
     */
    public function testValidateTitleAcceptsValidTitle(): void
    {
        // Arrange
        $validTitle = 'Valid Task Title';

        // Act
        $errors = $this->taskService->validateTitle($validTitle);

        // Assert
        $this->assertEmpty($errors);
    }

    /**
     * Test that validateTitle rejects empty title
     */
    public function testValidateTitleRejectsEmptyTitle(): void
    {
        // Act
        $errors = $this->taskService->validateTitle('');

        // Assert
        $this->assertNotEmpty($errors);
        $this->assertCount(1, $errors);
        $this->assertStringContainsString('nicht leer sein', $errors[0]);
    }

    /**
     * Test that validateTitle rejects null title
     */
    public function testValidateTitleRejectsNullTitle(): void
    {
        // Act
        $errors = $this->taskService->validateTitle(null);

        // Assert
        $this->assertNotEmpty($errors);
        $this->assertCount(1, $errors);
        $this->assertStringContainsString('nicht leer sein', $errors[0]);
    }

    /**
     * Test that validateTitle rejects title shorter than MIN_TITLE_LENGTH (3 chars)
     */
    public function testValidateTitleRejectsTooShortTitle(): void
    {
        // Arrange
        $shortTitle = 'AB'; // 2 characters, minimum is 3

        // Act
        $errors = $this->taskService->validateTitle($shortTitle);

        // Assert
        $this->assertNotEmpty($errors);
        $this->assertCount(1, $errors);
        $this->assertStringContainsString('mindestens 3 Zeichen', $errors[0]);
    }

    /**
     * Test that validateTitle accepts title with exactly MIN_TITLE_LENGTH (3 chars)
     */
    public function testValidateTitleAcceptsMinimumLengthTitle(): void
    {
        // Arrange
        $minLengthTitle = 'ABC'; // Exactly 3 characters

        // Act
        $errors = $this->taskService->validateTitle($minLengthTitle);

        // Assert
        $this->assertEmpty($errors);
    }

    /**
     * Test that createTask successfully creates and persists a valid task
     */
    public function testCreateTaskSuccessfullyCreatesValidTask(): void
    {
        // Arrange
        $title = 'New Task Title';

        $this->entityManager
            ->expects($this->once())
            ->method('persist')
            ->with($this->callback(function (Task $task) use ($title) {
                return $task->getTitle() === $title && !$task->isCompleted();
            }));

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        // Act
        $result = $this->taskService->createTask($title);

        // Assert
        $this->assertInstanceOf(Task::class, $result);
        $this->assertSame($title, $result->getTitle());
        $this->assertFalse($result->isCompleted());
    }

    /**
     * Test that createTask throws exception with empty title
     */
    public function testCreateTaskThrowsExceptionForEmptyTitle(): void
    {
        // Arrange
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('nicht leer sein');

        $this->entityManager->expects($this->never())->method('persist');
        $this->entityManager->expects($this->never())->method('flush');

        // Act
        $this->taskService->createTask('');
    }

    /**
     * Test that createTask throws exception with too short title
     */
    public function testCreateTaskThrowsExceptionForTooShortTitle(): void
    {
        // Arrange
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('mindestens 3 Zeichen');

        $this->entityManager->expects($this->never())->method('persist');
        $this->entityManager->expects($this->never())->method('flush');

        // Act
        $this->taskService->createTask('AB');
    }

    /**
     * Test that updateTask successfully updates task with valid title
     */
    public function testUpdateTaskSuccessfullyUpdatesWithValidTitle(): void
    {
        // Arrange
        $task = new Task();
        $task->setTitle('Old Title');
        $newTitle = 'Updated Task Title';

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        // Act
        $result = $this->taskService->updateTask($task, $newTitle);

        // Assert
        $this->assertSame($task, $result);
        $this->assertSame($newTitle, $result->getTitle());
    }

    /**
     * Test that updateTask throws exception with invalid title
     */
    public function testUpdateTaskThrowsExceptionForInvalidTitle(): void
    {
        // Arrange
        $task = new Task();
        $task->setTitle('Old Title');

        $this->expectException(\InvalidArgumentException::class);
        $this->entityManager->expects($this->never())->method('flush');

        // Act
        $this->taskService->updateTask($task, '');
    }

    /**
     * Test that toggleTaskCompletion toggles task from incomplete to complete
     */
    public function testToggleTaskCompletionTogglesFromIncompleteToComplete(): void
    {
        // Arrange
        $task = new Task();
        $task->setCompleted(false);

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        // Act
        $result = $this->taskService->toggleTaskCompletion($task);

        // Assert
        $this->assertSame($task, $result);
        $this->assertTrue($result->isCompleted());
    }

    /**
     * Test that toggleTaskCompletion toggles task from complete to incomplete
     */
    public function testToggleTaskCompletionTogglesFromCompleteToIncomplete(): void
    {
        // Arrange
        $task = new Task();
        $task->setCompleted(true);

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        // Act
        $result = $this->taskService->toggleTaskCompletion($task);

        // Assert
        $this->assertSame($task, $result);
        $this->assertFalse($result->isCompleted());
    }

    /**
     * Test that deleteTask removes task and flushes changes
     */
    public function testDeleteTaskRemovesTaskSuccessfully(): void
    {
        // Arrange
        $task = new Task();
        $task->setTitle('Task to Delete');

        $this->entityManager
            ->expects($this->once())
            ->method('remove')
            ->with($task);

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        // Act
        $this->taskService->deleteTask($task);

        // Assert - Expectations verified by PHPUnit
    }

    /**
     * Helper method to create a mocked Task entity
     *
     * @param int $id Task ID
     * @param string $title Task title
     * @param bool $completed Completion status
     * @return Task Mocked task entity
     */
    private function createTaskMock(int $id, string $title, bool $completed = false): Task
    {
        $task = new Task();
        $task->setTitle($title);
        $task->setCompleted($completed);

        // Use reflection to set the ID (since it's private)
        $reflection = new \ReflectionClass($task);
        $idProperty = $reflection->getProperty('id');
        $idProperty->setAccessible(true);
        $idProperty->setValue($task, $id);

        return $task;
    }
}
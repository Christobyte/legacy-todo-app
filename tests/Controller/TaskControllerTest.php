<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Task;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * TaskController Functional Tests
 *
 * Tests HTTP layer of task management including routes, status codes,
 * redirects, flash messages, and template rendering. Does not test
 * business logic (covered by TaskServiceTest).
 *
 * @package App\Tests\Controller
 */
class TaskControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;
    private TaskRepository $taskRepository;

    /**
     * Set up test fixtures before each test
     *
     * Creates HTTP client and retrieves entity manager and repository.
     */
    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();

        $this->entityManager = $container->get('doctrine.orm.entity_manager');
        $this->taskRepository = $this->entityManager->getRepository(Task::class);

        // Clean database before each test
        $this->cleanDatabase();
    }

    /**
     * Clean up after each test
     */
    protected function tearDown(): void
    {
        parent::tearDown();
        $this->cleanDatabase();
    }

    /**
     * Test that task list page is accessible and returns 200 OK
     */
    public function testListPageIsAccessible(): void
    {
        // Act
        $this->client->request('GET', '/');

        // Assert
        $this->assertResponseIsSuccessful();
        $this->assertResponseStatusCodeSame(200);
    }

    /**
     * Test that task list page renders correct template with title
     */
    public function testListPageRendersCorrectTemplate(): void
    {
        // Act
        $crawler = $this->client->request('GET', '/');

        // Assert
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('h1');
        $this->assertSelectorTextContains('h1', 'To-Do Liste');
    }

    /**
     * Test that task list displays all existing tasks
     */
    public function testListPageDisplaysAllTasks(): void
    {
        // Arrange
        $this->createTestTask('First Task');
        $this->createTestTask('Second Task');
        $this->createTestTask('Third Task');

        // Act
        $crawler = $this->client->request('GET', '/');

        // Assert
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('ul');

        // Count task items (excluding "Keine Aufgaben" message)
        $taskItems = $crawler->filter('ul > li');
        $this->assertGreaterThanOrEqual(3, $taskItems->count());

        $this->assertSelectorTextContains('ul', 'First Task');
        $this->assertSelectorTextContains('ul', 'Second Task');
        $this->assertSelectorTextContains('ul', 'Third Task');
    }

    /**
     * Test that task list shows message when no tasks exist
     */
    public function testListPageShowsMessageWhenEmpty(): void
    {
        // Act
        $crawler = $this->client->request('GET', '/');

        // Assert
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('ul li', 'Keine Aufgaben vorhanden');
    }

    /**
     * Test that create form page is accessible
     */
    public function testCreateFormPageIsAccessible(): void
    {
        // Act
        $this->client->request('GET', '/task/new');

        // Assert
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
        $this->assertSelectorExists('input[name="title"]');
    }

    /**
     * Test that submitting valid task creates task and redirects to list
     */
    public function testCreateTaskWithValidDataSucceeds(): void
    {
        // Act
        $this->client->request('GET', '/task/new');
        $this->client->submitForm('Speichern', [
            'title' => 'New Valid Task',
        ]);

        // Assert
        $this->assertResponseRedirects('/');

        $crawler = $this->client->followRedirect();
        $this->assertResponseIsSuccessful();

        // Verify flash message
        $this->assertSelectorExists('.flash-success');
        $this->assertSelectorTextContains('.flash-success', 'erfolgreich erstellt');

        // Verify task appears in list
        $this->assertSelectorTextContains('ul', 'New Valid Task');

        // Verify task was persisted to database
        $task = $this->taskRepository->findOneBy(['title' => 'New Valid Task']);
        $this->assertNotNull($task);
        $this->assertSame('New Valid Task', $task->getTitle());
        $this->assertFalse($task->isCompleted());
    }

    /**
     * Test that submitting empty title shows validation error
     */
    public function testCreateTaskWithEmptyTitleShowsError(): void
    {
        // Act
        $this->client->request('GET', '/task/new');
        $this->client->submitForm('Speichern', [
            'title' => '',
        ]);

        // Assert
        $this->assertResponseIsSuccessful(); // Stays on form page
        $this->assertSelectorTextContains('body', 'nicht leer sein');

        // Verify no task was created
        $taskCount = count($this->taskRepository->findAll());
        $this->assertSame(0, $taskCount);
    }

    /**
     * Test that submitting too short title shows validation error
     */
    public function testCreateTaskWithTooShortTitleShowsError(): void
    {
        // Act
        $this->client->request('GET', '/task/new');
        $this->client->submitForm('Speichern', [
            'title' => 'AB', // Only 2 characters, minimum is 3
        ]);

        // Assert
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'mindestens 3 Zeichen');

        // Verify no task was created
        $taskCount = count($this->taskRepository->findAll());
        $this->assertSame(0, $taskCount);
    }

    /**
     * Test that edit form page loads with existing task data
     */
    public function testEditFormPageLoadsWithTaskData(): void
    {
        // Arrange
        $task = $this->createTestTask('Task to Edit');

        // Act
        $crawler = $this->client->request('GET', sprintf('/task/%d/edit', $task->getId()));

        // Assert
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
        $this->assertSelectorExists('input[name="title"]');

        // Verify form is pre-filled with task data
        $titleInput = $crawler->filter('input[name="title"]');
        $this->assertSame('Task to Edit', $titleInput->attr('value'));
    }

    /**
     * Test that submitting valid edit updates task and redirects
     */
    public function testEditTaskWithValidDataSucceeds(): void
    {
        // Arrange
        $task = $this->createTestTask('Original Title');
        $taskId = $task->getId();

        // Act
        $this->client->request('GET', sprintf('/task/%d/edit', $taskId));
        $this->client->submitForm('Speichern', [
            'title' => 'Updated Title',
        ]);

        // Assert
        $this->assertResponseRedirects('/');

        $this->client->followRedirect();
        $this->assertSelectorExists('.flash-success');
        $this->assertSelectorTextContains('.flash-success', 'aktualisiert');

        // Verify task was updated in database
        $this->entityManager->clear(); // Clear entity manager cache
        $updatedTask = $this->taskRepository->find($taskId);
        $this->assertNotNull($updatedTask);
        $this->assertSame('Updated Title', $updatedTask->getTitle());
    }

    /**
     * Test that submitting invalid edit shows validation error
     */
    public function testEditTaskWithInvalidDataShowsError(): void
    {
        // Arrange
        $task = $this->createTestTask('Original Title');

        // Act
        $this->client->request('GET', sprintf('/task/%d/edit', $task->getId()));
        $this->client->submitForm('Speichern', [
            'title' => '', // Invalid: empty
        ]);

        // Assert
        $this->assertResponseIsSuccessful(); // Stays on form
        $this->assertSelectorTextContains('body', 'nicht leer sein');

        // Verify task was NOT updated
        $this->entityManager->clear();
        $unchangedTask = $this->taskRepository->find($task->getId());
        $this->assertSame('Original Title', $unchangedTask->getTitle());
    }

    /**
     * Test that edit with non-existent task ID returns 404
     */
    public function testEditNonExistentTaskReturns404(): void
    {
        // Act
        $this->client->request('GET', '/task/99999/edit');

        // Assert
        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * Test that toggling incomplete task marks it as complete
     */
    public function testToggleIncompleteTaskMarksItComplete(): void
    {
        // Arrange
        $task = $this->createTestTask('Task to Complete', false);
        $taskId = $task->getId();

        // Act
        $this->client->request('GET', sprintf('/task/%d/toggle', $taskId));

        // Assert
        $this->assertResponseRedirects('/');

        // Verify task was toggled in database
        $this->entityManager->clear();
        $toggledTask = $this->taskRepository->find($taskId);
        $this->assertTrue($toggledTask->isCompleted());
    }

    /**
     * Test that toggling complete task marks it as incomplete
     */
    public function testToggleCompleteTaskMarksItIncomplete(): void
    {
        // Arrange
        $task = $this->createTestTask('Completed Task', true);
        $taskId = $task->getId();

        // Act
        $this->client->request('GET', sprintf('/task/%d/toggle', $taskId));

        // Assert
        $this->assertResponseRedirects('/');

        // Verify task was toggled in database
        $this->entityManager->clear();
        $toggledTask = $this->taskRepository->find($taskId);
        $this->assertFalse($toggledTask->isCompleted());
    }

    /**
     * Test that toggle with non-existent task ID returns 404
     */
    public function testToggleNonExistentTaskReturns404(): void
    {
        // Act
        $this->client->request('GET', '/task/99999/toggle');

        // Assert
        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * Test that deleting task removes it and shows success message
     */
    public function testDeleteTaskRemovesItSuccessfully(): void
    {
        // Arrange
        $task = $this->createTestTask('Task to Delete');
        $taskId = $task->getId();

        // Act
        $this->client->request('GET', sprintf('/task/%d/delete', $taskId));

        // Assert
        $this->assertResponseRedirects('/');

        $this->client->followRedirect();
        $this->assertSelectorExists('.flash-success');
        $this->assertSelectorTextContains('.flash-success', 'gelöscht');

        // Verify task was deleted from database
        $this->entityManager->clear();
        $deletedTask = $this->taskRepository->find($taskId);
        $this->assertNull($deletedTask);
    }

    /**
     * Test that delete with non-existent task ID returns 404
     */
    public function testDeleteNonExistentTaskReturns404(): void
    {
        // Act
        $this->client->request('GET', '/task/99999/delete');

        // Assert
        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * Test that deleting all tasks results in empty list
     */
    public function testDeletingAllTasksResultsInEmptyList(): void
    {
        // Arrange
        $task1 = $this->createTestTask('Task 1');
        $task2 = $this->createTestTask('Task 2');

        // Act - Delete both tasks
        $this->client->request('GET', sprintf('/task/%d/delete', $task1->getId()));
        $this->client->request('GET', sprintf('/task/%d/delete', $task2->getId()));

        // Assert
        $this->client->request('GET', '/');
        $this->assertSelectorTextContains('ul li', 'Keine Aufgaben vorhanden');

        // Verify database is empty
        $taskCount = count($this->taskRepository->findAll());
        $this->assertSame(0, $taskCount);
    }

    /**
     * Helper method to create a test task in database
     *
     * @param string $title Task title
     * @param bool $completed Completion status
     * @return Task Created task entity
     */
    private function createTestTask(string $title, bool $completed = false): Task
    {
        $task = new Task();
        $task->setTitle($title);
        $task->setCompleted($completed);

        $this->entityManager->persist($task);
        $this->entityManager->flush();

        return $task;
    }

    /**
     * Helper method to clean all tasks from test database
     */
    private function cleanDatabase(): void
    {
        $tasks = $this->taskRepository->findAll();
        foreach ($tasks as $task) {
            $this->entityManager->remove($task);
        }
        $this->entityManager->flush();
    }
}
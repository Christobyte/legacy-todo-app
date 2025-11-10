<?php

namespace App\Tests\Controller;

use App\Entity\Task;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class TaskControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        // Datenbank für jeden Test zurücksetzen
        $this->cleanDatabase();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->entityManager->close();
        $this->entityManager = null;
    }

    private function cleanDatabase(): void
    {
        $tasks = $this->entityManager->getRepository(Task::class)->findAll();
        foreach ($tasks as $task) {
            $this->entityManager->remove($task);
        }
        $this->entityManager->flush();
    }

    /**
     * Holt einen frischen EntityManager nach einem Request
     */
    private function refreshEntityManager(): void
    {
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
    }

    public function testListTasksShowsEmptyState(): void
    {
        $crawler = $this->client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'To-Do Liste');
        $this->assertSelectorTextContains('li', 'Keine Aufgaben vorhanden.');
    }

    public function testCreateTaskSuccessfully(): void
    {
        // GET: Formular anzeigen
        $this->client->request('GET', '/task/new');
        $this->assertResponseIsSuccessful();

        // POST: Aufgabe erstellen
        $this->client->submitForm('Speichern', ['title' => 'Eine sehr wichtige Aufgabe']);
        $this->assertResponseRedirects('/');

        // Redirect folgen und prüfen
        $crawler = $this->client->followRedirect();
        $this->assertSelectorExists('div.flash-success');
        $this->assertSelectorTextContains('.flash-success', 'Aufgabe wurde erfolgreich erstellt!');
        $this->assertGreaterThan(0, $crawler->filter('li:contains("Eine sehr wichtige Aufgabe")')->count());
    }

    public function testCreateTaskWithEmptyTitle(): void
    {
        $this->client->request('GET', '/task/new');
        $this->client->submitForm('Speichern', ['title' => '']);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('ul', 'Der Titel darf nicht leer sein.');
    }

    public function testCreateTaskWithShortTitle(): void
    {
        $this->client->request('GET', '/task/new');
        $this->client->submitForm('Speichern', ['title' => 'AB']);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('ul', 'Der Titel muss mindestens 3 Zeichen lang sein.');
    }

    public function testEditTaskSuccessfully(): void
    {
        // Testaufgabe erstellen
        $task = $this->createTask('Alte Aufgabe');

        // GET: Edit-Formular
        $this->client->request('GET', '/task/' . $task->getId() . '/edit');
        $this->assertResponseIsSuccessful();

        // POST: Aufgabe bearbeiten
        $this->client->submitForm('Speichern', ['title' => 'Aktualisierte Aufgabe']);
        $this->assertResponseRedirects('/');

        // Prüfen ob aktualisiert
        $crawler = $this->client->followRedirect();
        $this->assertSelectorExists('div.flash-success');
        $this->assertSelectorTextContains('.flash-success', 'Aufgabe aktualisiert!');
        $this->assertGreaterThan(0, $crawler->filter('li:contains("Aktualisierte Aufgabe")')->count());
    }

    public function testEditTaskWithEmptyTitle(): void
    {
        $task = $this->createTask('Test Aufgabe');

        $this->client->request('GET', '/task/' . $task->getId() . '/edit');
        $this->client->submitForm('Speichern', ['title' => '']);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('ul', 'Der Titel darf nicht leer sein.');
    }

    public function testToggleTaskCompletion(): void
    {
        // Testaufgabe erstellen (nicht abgeschlossen)
        $task = $this->createTask('Toggle Test', false);
        $taskId = $task->getId();
        $this->assertFalse($task->isCompleted());

        // POST: Toggle (abschließen)
        $this->client->request('POST', '/task/' . $taskId . '/toggle');
        $this->assertResponseRedirects('/');

        // EntityManager neu holen und Task neu laden
        $this->refreshEntityManager();
        $task = $this->entityManager->getRepository(Task::class)->find($taskId);
        $this->assertTrue($task->isCompleted());

        // POST: Toggle zurück (wieder öffnen)
        $this->client->request('POST', '/task/' . $taskId . '/toggle');
        $this->assertResponseRedirects('/');

        // EntityManager neu holen und Task neu laden
        $this->refreshEntityManager();
        $task = $this->entityManager->getRepository(Task::class)->find($taskId);
        $this->assertFalse($task->isCompleted());
    }

    public function testToggleWithGetMethodFails(): void
    {
        $task = $this->createTask('Toggle Test');

        // GET sollte nicht erlaubt sein (405 Method Not Allowed)
        $this->client->request('GET', '/task/' . $task->getId() . '/toggle');
        $this->assertResponseStatusCodeSame(405);
    }

    public function testDeleteTaskSuccessfully(): void
    {
        // Testaufgabe erstellen
        $task = $this->createTask('Zu löschende Aufgabe');
        $taskId = $task->getId();

        // POST: Aufgabe löschen
        $this->client->request('POST', '/task/' . $taskId . '/delete');
        $this->assertResponseRedirects('/');

        // Prüfen ob gelöscht
        $crawler = $this->client->followRedirect();
        $this->assertSelectorExists('div.flash-success');
        $this->assertSelectorTextContains('.flash-success', 'Aufgabe wurde erfolgreich gelöscht!');

        // EntityManager neu holen und prüfen ob wirklich aus DB entfernt
        $this->refreshEntityManager();
        $deletedTask = $this->entityManager->getRepository(Task::class)->find($taskId);
        $this->assertNull($deletedTask);
    }

    public function testDeleteWithGetMethodFails(): void
    {
        $task = $this->createTask('Delete Test');

        // GET sollte nicht erlaubt sein (405 Method Not Allowed)
        $this->client->request('GET', '/task/' . $task->getId() . '/delete');
        $this->assertResponseStatusCodeSame(405);
    }

    public function testCompleteWorkflow(): void
    {
        // 1. Liste ist leer
        $crawler = $this->client->request('GET', '/');
        $this->assertSelectorTextContains('li', 'Keine Aufgaben vorhanden.');

        // 2. Aufgabe erstellen
        $this->client->request('GET', '/task/new');
        $this->client->submitForm('Speichern', ['title' => 'Workflow Test']);
        $this->client->followRedirect();

        // 3. Task neu aus DB holen
        $this->refreshEntityManager();
        $task = $this->entityManager->getRepository(Task::class)->findOneBy(['title' => 'Workflow Test']);
        $this->assertNotNull($task);
        $taskId = $task->getId();

        // 4. Aufgabe abschließen
        $this->client->request('POST', '/task/' . $taskId . '/toggle');
        $this->client->followRedirect();

        // 5. Aufgabe bearbeiten
        $this->client->request('GET', '/task/' . $taskId . '/edit');
        $this->client->submitForm('Speichern', ['title' => 'Workflow Test Bearbeitet']);
        $crawler = $this->client->followRedirect();
        $this->assertGreaterThan(0, $crawler->filter('li:contains("Workflow Test Bearbeitet")')->count());

        // 6. Aufgabe löschen
        $this->client->request('POST', '/task/' . $taskId . '/delete');
        $crawler = $this->client->followRedirect();
        $this->assertSelectorTextContains('li', 'Keine Aufgaben vorhanden.');
    }

    /**
     * Hilfsmethode: Testaufgabe erstellen
     */
    private function createTask(string $title, bool $completed = false): Task
    {
        $task = new Task();
        $task->setTitle($title);
        $task->setCompleted($completed);

        $this->entityManager->persist($task);
        $this->entityManager->flush();

        return $task;
    }
}
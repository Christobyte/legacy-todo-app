<?php

namespace App\Tests\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class TaskControllerTest extends WebTestCase
{
    private $client;
    private $entityManager;

    /**
     * FLAW: General Fixture
     */
    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = $this->client->getContainer()->get('doctrine.orm.entity_manager');
    }

    /**
     * FLAW: Eager Test & Assertion Roulette
     */
    public function testCreateAndListTask()
    {
        $this->client->request('GET', '/task/new');
        $this->assertResponseIsSuccessful();

        $this->client->submitForm('Speichern', ['title' => 'Eine sehr wichtige Aufgabe']);
        $this->assertResponseRedirects('/');

        $crawler = $this->client->followRedirect();

        $this->assertGreaterThan(0, $crawler->filter('li:contains("Eine sehr wichtige Aufgabe")')->count());
        $this->assertSelectorExists('div.flash-success');
        $this->assertSelectorTextContains('h1', 'To-Do Liste');
    }

    /**
     * FLAW: Conditional Test Logic
     */
    public function testErrorMessages()
    {
        $this->client->request('GET', '/task/new');
        $this->client->submitForm('Speichern', ['title' => '']);

        if (true) {
            $this->assertSelectorTextContains('ul', 'Der Titel darf nicht leer sein.');
        }
    }
}
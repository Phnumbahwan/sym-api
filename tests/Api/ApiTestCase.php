<?php

declare(strict_types=1);

namespace App\Tests\Api;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class ApiTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->purgeDatabase();
    }

    private function purgeDatabase(): void
    {
        $this->em->getConnection()->executeStatement(
            'TRUNCATE TABLE refresh_tokens, users RESTART IDENTITY CASCADE'
        );
    }

    protected function request(string $method, string $url, array $body = [], array $headers = []): void
    {
        $server = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT'  => 'application/json',
        ];

        foreach ($headers as $name => $value) {
            $server['HTTP_' . strtoupper(str_replace('-', '_', $name))] = $value;
        }

        // Always send a JSON body so MapRequestPayload triggers validation (422)
        // rather than "invalid json data" (400) for empty payloads.
        $content = json_encode($body !== [] ? $body : (object) [], JSON_THROW_ON_ERROR);

        $this->client->request(
            method: $method,
            uri: $url,
            server: $server,
            content: $content,
        );
    }

    protected function responseData(): array
    {
        $content = $this->client->getResponse()->getContent();

        if (!$content || $content === 'null') {
            return [];
        }

        return json_decode($content, true, 512, JSON_THROW_ON_ERROR);
    }

    protected function statusCode(): int
    {
        return $this->client->getResponse()->getStatusCode();
    }

    protected function registerUser(array $overrides = []): array
    {
        $this->request('POST', '/api/v1/auth/register', array_merge([
            'email'     => 'test@example.com',
            'password'  => 'password123',
            'firstName' => 'John',
            'lastName'  => 'Doe',
            'role'      => 'ROLE_JOBSEEKER',
        ], $overrides));

        return $this->responseData();
    }
}

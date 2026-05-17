<?php

declare(strict_types=1);

namespace App\Tests\Api\Auth;

use App\Tests\Api\ApiTestCase;
use Symfony\Component\HttpFoundation\Response;

class AuthControllerTest extends ApiTestCase
{
    // =========================================================
    // POST /api/v1/auth/register
    // =========================================================

    public function testRegisterSuccess(): void
    {
        $this->registerUser();

        $this->assertSame(Response::HTTP_CREATED, $this->statusCode());

        $data = $this->responseData();
        $this->assertArrayHasKey('token', $data);
        $this->assertArrayHasKey('refreshToken', $data);
        $this->assertSame('test@example.com', $data['user']['email']);
        $this->assertSame('John', $data['user']['firstName']);
        $this->assertSame('Doe', $data['user']['lastName']);
        $this->assertContains('ROLE_JOBSEEKER', $data['user']['roles']);
        $this->assertArrayHasKey('id', $data['user']);
        $this->assertArrayHasKey('createdAt', $data['user']);
    }

    public function testRegisterDuplicateEmail(): void
    {
        $this->registerUser();
        $this->registerUser();

        $this->assertSame(Response::HTTP_CONFLICT, $this->statusCode());
    }

    public function testRegisterMissingFields(): void
    {
        $this->request('POST', '/api/v1/auth/register', []);

        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $this->statusCode());
    }

    public function testRegisterInvalidEmail(): void
    {
        $this->request('POST', '/api/v1/auth/register', [
            'email'     => 'not-an-email',
            'password'  => 'password123',
            'firstName' => 'John',
            'lastName'  => 'Doe',
            'role'      => 'ROLE_JOBSEEKER',
        ]);

        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $this->statusCode());
    }

    public function testRegisterPasswordTooShort(): void
    {
        $this->request('POST', '/api/v1/auth/register', [
            'email'     => 'test@example.com',
            'password'  => 'short',
            'firstName' => 'John',
            'lastName'  => 'Doe',
            'role'      => 'ROLE_JOBSEEKER',
        ]);

        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $this->statusCode());
    }

    public function testRegisterInvalidRole(): void
    {
        $this->request('POST', '/api/v1/auth/register', [
            'email'     => 'test@example.com',
            'password'  => 'password123',
            'firstName' => 'John',
            'lastName'  => 'Doe',
            'role'      => 'ROLE_INVALID',
        ]);

        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $this->statusCode());
    }

    // =========================================================
    // POST /api/v1/auth/login
    // =========================================================

    public function testLoginSuccess(): void
    {
        $this->registerUser();

        $this->request('POST', '/api/v1/auth/login', [
            'email'    => 'test@example.com',
            'password' => 'password123',
        ]);

        $this->assertSame(Response::HTTP_OK, $this->statusCode());

        $data = $this->responseData();
        $this->assertArrayHasKey('token', $data);
        $this->assertArrayHasKey('refreshToken', $data);
        $this->assertSame('test@example.com', $data['user']['email']);
    }

    public function testLoginWrongPassword(): void
    {
        $this->registerUser();

        $this->request('POST', '/api/v1/auth/login', [
            'email'    => 'test@example.com',
            'password' => 'wrongpassword',
        ]);

        $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->statusCode());
    }

    public function testLoginNonExistentUser(): void
    {
        $this->request('POST', '/api/v1/auth/login', [
            'email'    => 'nobody@example.com',
            'password' => 'password123',
        ]);

        $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->statusCode());
    }

    public function testLoginMissingFields(): void
    {
        $this->request('POST', '/api/v1/auth/login', []);

        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $this->statusCode());
    }

    // =========================================================
    // POST /api/v1/auth/refresh
    // =========================================================

    public function testRefreshSuccess(): void
    {
        $registered = $this->registerUser();
        $oldToken = $registered['token'];
        $refreshToken = $registered['refreshToken'];

        $this->request('POST', '/api/v1/auth/refresh', ['refreshToken' => $refreshToken]);

        $this->assertSame(Response::HTTP_OK, $this->statusCode());

        $data = $this->responseData();
        $this->assertNotEmpty($data['token']);
        $this->assertNotEmpty($data['refreshToken']);
        $this->assertSame('test@example.com', $data['user']['email']);
    }

    public function testRefreshInvalidToken(): void
    {
        $this->request('POST', '/api/v1/auth/refresh', ['refreshToken' => 'invalid-token-string']);

        $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->statusCode());
    }

    public function testRefreshMissingToken(): void
    {
        $this->request('POST', '/api/v1/auth/refresh', []);

        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $this->statusCode());
    }

    // =========================================================
    // POST /api/v1/auth/logout
    // =========================================================

    public function testLogoutSuccess(): void
    {
        $registered = $this->registerUser();

        $this->request('POST', '/api/v1/auth/logout', ['refreshToken' => $registered['refreshToken']]);

        $this->assertSame(Response::HTTP_NO_CONTENT, $this->statusCode());
    }

    public function testLogoutWithInvalidToken(): void
    {
        // Logout is idempotent — no error for unknown tokens
        $this->request('POST', '/api/v1/auth/logout', ['refreshToken' => 'nonexistent-token']);

        $this->assertSame(Response::HTTP_NO_CONTENT, $this->statusCode());
    }

    // =========================================================
    // GET /api/v1/auth/me
    // =========================================================

    public function testMeSuccess(): void
    {
        $registered = $this->registerUser();

        $this->request('GET', '/api/v1/auth/me', headers: [
            'Authorization' => 'Bearer ' . $registered['token'],
        ]);

        $this->assertSame(Response::HTTP_OK, $this->statusCode());

        $data = $this->responseData();
        $this->assertArrayHasKey('id', $data);
        $this->assertSame('test@example.com', $data['email']);
        $this->assertSame('John', $data['firstName']);
        $this->assertSame('Doe', $data['lastName']);
        $this->assertContains('ROLE_JOBSEEKER', $data['roles']);
        $this->assertArrayHasKey('createdAt', $data);
    }

    public function testMeUnauthenticated(): void
    {
        $this->request('GET', '/api/v1/auth/me');

        $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->statusCode());
    }
}

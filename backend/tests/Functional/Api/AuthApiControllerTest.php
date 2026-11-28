<?php

declare(strict_types=1);

namespace App\Tests\Functional\Api;

use App\Tests\Traits\ApiTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Email;

final class AuthApiControllerTest extends WebTestCase
{
    use ApiTestTrait;

    #[\Override]
    protected function setUp(): void
    {
        $this->client = self::createClient();
    }

    public function testLoginWithValidCredentialsReturnsUserData(): void
    {
        $this->client->jsonRequest('POST', '/api/auth/login', [
            'email'    => 'luka.maret@etu.univ-lyon1.fr',
            'password' => 'password',
        ]);

        self::assertResponseIsSuccessful();
        $data = $this->responseData();
        self::assertArrayHasKey('email', $data);
        self::assertSame('luka.maret@etu.univ-lyon1.fr', $data['email']);
        self::assertArrayHasKey('isAdmin', $data);
        self::assertTrue((bool) $data['isAdmin']);
    }

    public function testLoginWithInvalidCredentialsReturnsUnauthorized(): void
    {
        $this->client->jsonRequest('POST', '/api/auth/login', [
            'email'    => 'luka.maret@etu.univ-lyon1.fr',
            'password' => 'wrong_password',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
        $error = $this->responseError();
        self::assertArrayHasKey('code', $error);
    }

    public function testLoginWithUnknownEmailReturnsUnauthorized(): void
    {
        $this->client->jsonRequest('POST', '/api/auth/login', [
            'email'    => 'unknown@etu.univ-lyon1.fr',
            'password' => 'password',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testMeWhenAuthenticatedReturnsUserProfile(): void
    {
        $this->loginAs('luka.maret@etu.univ-lyon1.fr');

        $this->client->request(Request::METHOD_GET, '/api/auth/me');

        self::assertResponseIsSuccessful();
        $data = $this->responseData();
        self::assertSame('luka.maret@etu.univ-lyon1.fr', $data['email']);
        self::assertArrayHasKey('person', $data);
    }

    public function testMeWhenNotAuthenticatedReturnsUnauthorized(): void
    {
        $this->client->request(Request::METHOD_GET, '/api/auth/me');

        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
        $error = $this->responseError();
        self::assertSame('UNAUTHORIZED', $error['code']);
    }

    public function testLogoutWhenAuthenticatedReturnsSuccess(): void
    {
        $this->loginAs('luka.maret@etu.univ-lyon1.fr');

        $this->client->jsonRequest('POST', '/api/auth/logout');

        self::assertResponseIsSuccessful();
        self::assertSame(['data' => null], $this->responseBody());

        $this->client->jsonRequest('GET', '/api/auth/me');
        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testLogoutWithGetDoesNotLogOut(): void
    {
        $this->loginAs('luka.maret@etu.univ-lyon1.fr');

        $this->client->jsonRequest('GET', '/api/auth/logout');
        self::assertResponseStatusCodeSame(Response::HTTP_METHOD_NOT_ALLOWED);

        $this->client->jsonRequest('GET', '/api/auth/me');
        self::assertResponseIsSuccessful();
    }

    public function testMalformedJsonBodyReturnsApiError(): void
    {
        $this->client->request(
            'POST',
            '/api/auth/register',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: '{"email": ',
        );

        self::assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
        self::assertSame('VALIDATION_ERROR', $this->responseError()['code']);
    }

    public function testRegisterWithMissingFieldsReturnsValidationError(): void
    {
        $this->client->jsonRequest('POST', '/api/auth/register', [
            'email' => 'test@etu.univ-lyon1.fr',
        ]);

        self::assertResponseIsUnprocessable();
        $error = $this->responseError();
        self::assertSame('VALIDATION_ERROR', $error['code']);
    }

    public function testResetPasswordRequestAlwaysReturnsSuccess(): void
    {
        $this->client->jsonRequest('POST', '/api/auth/reset-password/request', [
            'email' => 'unknown@etu.univ-lyon1.fr',
        ]);

        self::assertResponseIsSuccessful();
        self::assertEmailCount(0);
    }

    public function testResetLinkIgnoresClientSuppliedUrl(): void
    {
        $this->client->jsonRequest('POST', '/api/auth/reset-password/request', [
            'email'       => 'luka.maret@etu.univ-lyon1.fr',
            'callbackUrl' => 'https://attacker.example/reset-password',
        ]);

        self::assertResponseIsSuccessful();
        $html = $this->lastEmailHtml();
        self::assertStringNotContainsString('attacker.example', $html);
        self::assertStringContainsString('http://localhost/reset-password?token=', $html);
    }

    public function testResetTokenCanOnlyBeUsedOnce(): void
    {
        $this->client->jsonRequest('POST', '/api/auth/reset-password/request', [
            'email' => 'luka.maret@etu.univ-lyon1.fr',
        ]);
        self::assertSame(1, preg_match('/token=([A-Za-z0-9_-]+)/', $this->lastEmailHtml(), $matches));
        $token = $matches[1];

        $this->client->jsonRequest('POST', '/api/auth/reset-password/confirm', ['token' => $token]);
        self::assertResponseIsSuccessful();
        self::assertIsString($this->responseData()['password'] ?? null);

        $this->client->jsonRequest('POST', '/api/auth/reset-password/confirm', ['token' => $token]);
        self::assertResponseIsUnprocessable();
        self::assertSame('Token invalide', $this->responseError()['message']);
    }

    public function testResetPasswordConfirmWithInvalidTokenReturnsError(): void
    {
        $this->client->jsonRequest('POST', '/api/auth/reset-password/confirm', [
            'token'    => 'invalid_token',
            'password' => 'NewStr0ng!Pass',
        ]);

        self::assertResponseIsUnprocessable();
        $error = $this->responseError();
        self::assertSame('VALIDATION_ERROR', $error['code']);
    }

    private function lastEmailHtml(): string
    {
        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        $html = $email->getHtmlBody();
        self::assertIsString($html);

        return $html;
    }
}

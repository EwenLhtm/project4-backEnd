<?php

namespace App\Tests\Functional\Controller;

use App\DTO\UploadRequest;
use App\Entity\Fichier;
use App\Entity\User;
use App\Entity\Tag;
use App\Service\FichierService;
use App\Service\SeaweedS3Service;
use App\Service\RequestValidator;
use App\Service\TagService;
use Doctrine\ORM\EntityManagerInterface;
use GuzzleHttp\Psr7\Utils;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class FichierControllerTest extends WebTestCase
{
    private $client;
    private $fichierService;
    private $seaweedS3Service;
    private $requestValidator;
    private $tagService;

    private User $user;
    private string $email;
    private string $password = 'Test1234!';

    private ?string $tempFile = null;
    private bool $rejectUpload = false;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        // Keep the test container and its service mocks alive between login
        // and the authenticated upload request.
        $this->client->disableReboot();

        // Création des mocks des services du contrôleur
        $this->fichierService = $this->createMock(FichierService::class);
        $this->seaweedS3Service = $this->createMock(SeaweedS3Service::class);
        $this->requestValidator = $this->createMock(RequestValidator::class);
        $this->tagService = $this->createMock(TagService::class);

        static::getContainer()->set(
            FichierService::class,
            $this->fichierService
        );

        static::getContainer()->set(
            SeaweedS3Service::class,
            $this->seaweedS3Service
        );

        static::getContainer()->set(
            RequestValidator::class,
            $this->requestValidator
        );

        static::getContainer()->set(
            TagService::class,
            $this->tagService
        );

        // Le validateur laisse passer le login et les uploads,
        // sauf lorsqu'un test demande explicitement une erreur.
        $this->requestValidator
            ->method('validate')
            ->willReturnCallback(function ($dto): void {
                if ($this->rejectUpload && $dto instanceof UploadRequest) {
                    throw new UnprocessableEntityHttpException(
                        '{"file":"Le fichier est invalide"}'
                    );
                }
            });

        // Création d'un véritable utilisateur dans la base de test
        $this->email = 'test_' . bin2hex(random_bytes(6)) . '@example.com';

        $this->user = new User();
        $this->user->setEmail($this->email);

        $passwordHasher = static::getContainer()->get(
            UserPasswordHasherInterface::class
        );

        $this->user->setPassword(
            $passwordHasher->hashPassword($this->user, $this->password)
        );

        $entityManager = static::getContainer()->get(
            EntityManagerInterface::class
        );

        $entityManager->persist($this->user);
        $entityManager->flush();
    }

    protected function tearDown(): void
    {
        if ($this->tempFile && file_exists($this->tempFile)) {
            unlink($this->tempFile);
        }

        parent::tearDown();
    }

    /**
     * Connexion réelle via /api/login.
     * Retourne le JWT généré par Symfony.
     */
    private function authenticate(): string
    {
        $this->client->request(
            'POST',
            '/api/login',
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
            ],
            json_encode([
                'email' => $this->email,
                'password' => $this->password,
            ], JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $data = json_decode(
            $this->client->getResponse()->getContent(),
            true
        );

        self::assertIsArray($data);
        self::assertArrayHasKey(
            'token',
            $data,
            'La réponse de /api/login doit contenir la clé token.'
        );

        self::assertNotEmpty($data['token']);

        return $data['token'];
    }

    /**
     * Effectue une requête avec un véritable JWT.
     */
    private function requestWithJwt(
        string $method,
        string $uri,
        array $parameters = [],
        array $files = [],
        ?string $content = null
    ): void {
        $token = $this->authenticate();

        $this->client->request(
            $method,
            $uri,
            $parameters,
            $files,
            [
                'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
                'HTTP_ACCEPT' => 'application/json',
            ],
            $content
        );
    }

    private function createUploadedFile(): UploadedFile
    {
        $this->tempFile = tempnam(sys_get_temp_dir(), 'test_');

        file_put_contents($this->tempFile, 'Contenu de test');

        return new UploadedFile(
            $this->tempFile,
            'test.txt',
            'text/plain',
            null,
            true
        );
    }

    // --------------------------------------------------
    // UPLOAD
    // --------------------------------------------------

    public function testUploadSuccess(): void
    {
        $file = $this->createUploadedFile();
        $fichier = $this->createMock(Fichier::class);

        $this->fichierService
            ->expects(self::once())
            ->method('createFichier')
            ->with(
                'test.txt',
                self::isType('string'),
                self::isType('int'),
                self::isInstanceOf(\DateTime::class),
                false,
                null,
                self::callback(
                    fn (mixed $user): bool =>
                        $user instanceof User
                        && $user->getEmail() === $this->email
                ),
                []
            )
            ->willReturn($fichier);

        $this->seaweedS3Service
            ->expects(self::once())
            ->method('uploadFile');

        $this->requestWithJwt(
            'POST',
            '/api/upload',
            ['expiration_time' => 7],
            ['file' => $file]
        );

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
    }

    public function testUploadValidationError(): void
    {
        $this->rejectUpload = true;

        $file = $this->createUploadedFile();

        $this->fichierService
            ->expects(self::never())
            ->method('createFichier');

        $this->requestWithJwt(
            'POST',
            '/api/upload',
            [],
            ['file' => $file]
        );

        self::assertResponseStatusCodeSame(
            Response::HTTP_UNPROCESSABLE_ENTITY
        );
    }

    public function testUploadReturns500WhenS3Fails(): void
    {
        $file = $this->createUploadedFile();

        $fichier = $this->createMock(Fichier::class);

        $this->fichierService
            ->method('createFichier')
            ->willReturn($fichier);

        $this->seaweedS3Service
            ->expects(self::once())
            ->method('uploadFile')
            ->willThrowException(new \Exception('S3 error'));

        $this->requestWithJwt(
            'POST',
            '/api/upload',
            [],
            ['file' => $file]
        );

        self::assertResponseStatusCodeSame(
            Response::HTTP_INTERNAL_SERVER_ERROR
        );
    }

    // --------------------------------------------------
    // UPLOAD ANONYMOUS
    // --------------------------------------------------

    public function testAnonymousUploadSuccess(): void
    {
        $file = $this->createUploadedFile();

        $fichier = $this->createMock(Fichier::class);

        $this->fichierService
            ->expects(self::once())
            ->method('createFichier')
            ->with(
                'test.txt',
                self::isType('string'),
                self::isType('int'),
                self::isInstanceOf(\DateTime::class),
                false,
                null,
                null,
                []
            )
            ->willReturn($fichier);

        $this->seaweedS3Service
            ->expects(self::once())
            ->method('uploadFile');

        // Pas de JWT : cette route doit être accessible anonymement.
        $this->client->request(
            'POST',
            '/api/upload_anonymous',
            [],
            ['file' => $file]
        );

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
    }

    public function testAnonymousUploadRejectsConnectedUser(): void
    {
        $file = $this->createUploadedFile();

        $this->fichierService
            ->expects(self::never())
            ->method('createFichier');

        $this->requestWithJwt(
            'POST',
            '/api/upload_anonymous',
            [],
            ['file' => $file]
        );

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    // --------------------------------------------------
    // DOWNLOAD
    // --------------------------------------------------

    public function testDownloadReturns404WhenFileDoesNotExist(): void
    {
        $this->fichierService
            ->expects(self::once())
            ->method('getFichierByToken')
            ->with('unknown-token')
            ->willReturn(null);

        $this->requestWithJwt(
            'GET',
            '/api/download/unknown-token'
        );

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testDownloadRejectsExpiredFile(): void
    {
        $fichier = $this->createMock(Fichier::class);

        $fichier->method('isExpired')->willReturn(true);

        $this->fichierService
            ->method('getFichierByToken')
            ->willReturn($fichier);

        $this->seaweedS3Service
            ->expects(self::never())
            ->method('download');

        $this->client->request(
            'GET',
            '/api/download/token123'
        );

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testDownloadRejectsIncorrectPassword(): void
    {
        $fichier = $this->createMock(Fichier::class);

        $fichier->method('isExpired')->willReturn(false);

        $fichier->method('getPassword')->willReturn(
            password_hash('correct-password', PASSWORD_BCRYPT)
        );

        $this->fichierService
            ->method('getFichierByToken')
            ->willReturn($fichier);

        $this->seaweedS3Service
            ->expects(self::never())
            ->method('download');

        $this->client->request(
            'GET',
            '/api/download/token123',
            ['password' => 'wrong-password']
        );

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testDownloadSuccess(): void
    {
        $fichier = $this->createMock(Fichier::class);

        $fichier->method('isExpired')->willReturn(false);
        $fichier->method('getPassword')->willReturn(null);
        $fichier->method('getToken')->willReturn('token123');
        $fichier->method('getName')->willReturn('test.txt');

        $this->fichierService
            ->method('getFichierByToken')
            ->willReturn($fichier);

        $this->seaweedS3Service
            ->expects(self::once())
            ->method('download')
            ->with('token123')
            ->willReturn(Utils::streamFor('Contenu du fichier'));

        $this->client->request(
            'GET',
            '/api/download/token123'
        );

        self::assertResponseIsSuccessful();

        self::assertSame(
            'application/octet-stream',
            $this->client->getResponse()->headers->get('content-type')
        );

        self::assertStringContainsString(
            'attachment',
            $this->client->getResponse()->headers->get('content-disposition')
        );
    }

    // --------------------------------------------------
    // INFO
    // --------------------------------------------------

    public function testInfoReturns404WhenFileDoesNotExist(): void
    {
        $this->fichierService
            ->expects(self::once())
            ->method('getFichierByToken')
            ->with('unknown-token')
            ->willReturn(null);

        $this->client->request(
            'GET',
            '/api/info/unknown-token'
        );

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testInfoReturnsFileWhenItExists(): void
    {
        $fichier = new Fichier();
        $fichier->setName('document.txt');
        $fichier->setToken('known-token');
        $fichier->setUrlToken('known-url-token');
        $fichier->setSize(1024);
        $fichier->setUploadDate(new \DateTime());
        $fichier->setExpirationDate(new \DateTime('+7 days'));
        $fichier->setIsExpired(false);

        $this->fichierService
            ->expects(self::once())
            ->method('getFichierByToken')
            ->with('known-token')
            ->willReturn($fichier);

        $this->client->request(
            'GET',
            '/api/info/known-token'
        );

        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $response = json_decode(
            $this->client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertSame('Fichier récupéré avec succès', $response['message']);
        self::assertSame('document.txt', $response['fichier']['name']);
    }

    public function testInfoReturns500WhenServiceFails(): void
    {
        $this->fichierService
            ->expects(self::once())
            ->method('getFichierByToken')
            ->willThrowException(new \Exception('Lookup failed'));

        $this->client->request(
            'GET',
            '/api/info/known-token'
        );

        self::assertResponseStatusCodeSame(
            Response::HTTP_INTERNAL_SERVER_ERROR
        );
    }

    // --------------------------------------------------
    // HISTORY
    // --------------------------------------------------

    public function testHistoryReturns401WhenUserIsNotConnected(): void
    {
        $this->client->request('GET', '/api/history');

        self::assertResponseStatusCodeSame(
            Response::HTTP_UNAUTHORIZED
        );
    }

    public function testHistoryReturnsActiveFilesForConnectedUser(): void
    {
        $activeFile = new Fichier();
        $activeFile->setName('active.txt');
        $activeFile->setToken('active-token');
        $activeFile->setUrlToken('active-url-token');
        $activeFile->setSize(10);
        $activeFile->setUploadDate(new \DateTime());
        $activeFile->setExpirationDate(new \DateTime('+7 days'));
        $activeFile->setIsExpired(false);

        $expiredFile = new Fichier();
        $expiredFile->setName('expired.txt');
        $expiredFile->setToken('expired-token');
        $expiredFile->setUrlToken('expired-url-token');
        $expiredFile->setSize(20);
        $expiredFile->setUploadDate(new \DateTime());
        $expiredFile->setExpirationDate(new \DateTime('-1 day'));
        $expiredFile->setIsExpired(true);

        $this->user->addFichier($activeFile);
        $this->user->addFichier($expiredFile);

        $entityManager = static::getContainer()->get(
            EntityManagerInterface::class
        );
        $entityManager->persist($activeFile);
        $entityManager->persist($expiredFile);
        $entityManager->flush();

        $this->requestWithJwt('GET', '/api/history');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $response = json_decode(
            $this->client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertSame(
            'Historique récupéré avec succès',
            $response['message']
        );
        self::assertCount(1, $response['fichiers']);
        self::assertSame('active.txt', $response['fichiers'][0]['name']);
    }

    public function testHistoryFiltersFilesByTag(): void
    {
        $matchingFile = new Fichier();
        $matchingFile->setName('matching.txt');
        $matchingFile->setToken('matching-token');
        $matchingFile->setUrlToken('matching-url-token');
        $matchingFile->setSize(10);
        $matchingFile->setUploadDate(new \DateTime());
        $matchingFile->setExpirationDate(new \DateTime('+7 days'));
        $matchingFile->setIsExpired(false);

        $otherFile = new Fichier();
        $otherFile->setName('other.txt');
        $otherFile->setToken('other-token');
        $otherFile->setUrlToken('other-url-token');
        $otherFile->setSize(20);
        $otherFile->setUploadDate(new \DateTime());
        $otherFile->setExpirationDate(new \DateTime('+7 days'));
        $otherFile->setIsExpired(false);

        $tag = new Tag();
        $tag->setName('work');
        $tag->setCreator($this->user);
        $matchingFile->addTag($tag);

        $this->user->addFichier($matchingFile);
        $this->user->addFichier($otherFile);

        $entityManager = static::getContainer()->get(
            EntityManagerInterface::class
        );
        $entityManager->persist($tag);
        $entityManager->persist($matchingFile);
        $entityManager->persist($otherFile);
        $entityManager->flush();

        $this->tagService
            ->expects(self::once())
            ->method('getAllTagsByName')
            ->with(['work'])
            ->willReturn([$tag]);

        $this->requestWithJwt('GET', '/api/history?tags=work');

        self::assertResponseStatusCodeSame(Response::HTTP_OK);

        $response = json_decode(
            $this->client->getResponse()->getContent(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertCount(1, $response['fichiers']);
        self::assertSame('matching.txt', $response['fichiers'][0]['name']);
    }

    public function testHistoryReturns500WhenTagLookupFails(): void
    {
        $this->tagService
            ->expects(self::once())
            ->method('getAllTagsByName')
            ->with(['work'])
            ->willThrowException(new \Exception('Tag lookup failed'));

        $this->requestWithJwt('GET', '/api/history?tags=work');

        self::assertResponseStatusCodeSame(
            Response::HTTP_INTERNAL_SERVER_ERROR
        );
    }

    // --------------------------------------------------
    // DELETE
    // --------------------------------------------------

    public function testDeleteReturns404WhenFileDoesNotExist(): void
    {
        $this->fichierService
            ->expects(self::once())
            ->method('getFichierById')
            ->with(
                10,
                self::callback(
                    fn (mixed $user): bool =>
                        $user instanceof User
                        && $user->getEmail() === $this->email
                )
            )
            ->willReturn(null);

        $this->seaweedS3Service
            ->expects(self::never())
            ->method('delete');

        $this->requestWithJwt(
            'DELETE',
            '/api/delete/10'
        );

        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testDeleteSuccess(): void
    {
        $fichier = $this->createMock(Fichier::class);

        $fichier->method('getToken')->willReturn('token123');

        $this->fichierService
            ->expects(self::once())
            ->method('getFichierById')
            ->with(
                10,
                self::callback(
                    fn (mixed $user): bool =>
                        $user instanceof User
                        && $user->getEmail() === $this->email
                )
            )
            ->willReturn($fichier);

        $this->seaweedS3Service
            ->expects(self::once())
            ->method('delete')
            ->with('token123');

        $this->fichierService
            ->expects(self::once())
            ->method('deleteFichier')
            ->with(
                $fichier,
                self::callback(
                    fn (mixed $user): bool =>
                        $user instanceof User
                        && $user->getEmail() === $this->email
                )
            );

        $this->requestWithJwt(
            'DELETE',
            '/api/delete/10'
        );

        self::assertResponseStatusCodeSame(Response::HTTP_OK);
    }

    public function testDeleteReturns500WhenS3Fails(): void
    {
        $fichier = $this->createMock(Fichier::class);

        $fichier->method('getToken')->willReturn('token123');

        $this->fichierService
            ->method('getFichierById')
            ->willReturn($fichier);

        $this->seaweedS3Service
            ->expects(self::once())
            ->method('delete')
            ->willThrowException(new \Exception('S3 error'));

        $this->fichierService
            ->expects(self::never())
            ->method('deleteFichier');

        $this->requestWithJwt(
            'DELETE',
            '/api/delete/10'
        );

        self::assertResponseStatusCodeSame(
            Response::HTTP_INTERNAL_SERVER_ERROR
        );
    }
}

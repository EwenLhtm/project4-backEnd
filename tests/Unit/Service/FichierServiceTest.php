<?php

namespace App\Tests\Unit\Service;

use App\Entity\Fichier;
use App\Entity\Tag;
use App\Entity\User;
use App\Repository\FichierRepository;
use App\Service\FichierService;
use App\Service\SeaweedS3Service;
use App\Service\TagService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

// Ce test vérifie le comportement du service Fichier
class FichierServiceTest extends TestCase
{
    /** @var FichierRepository&MockObject */
    private FichierRepository $fichierRepository;
    /** @var EntityManagerInterface&MockObject */
    private EntityManagerInterface $entityManager;
    /** @var TagService&MockObject */
    private TagService $tagService;
    /** @var SeaweedS3Service&MockObject */
    private SeaweedS3Service $seaweedS3Service;
    /** @var FichierService&MockObject */
    private FichierService $fichierService;

    // Méthode setUp pour initialiser les dépendances avant chaque test
    protected function setUp(): void
    {
        $this->fichierRepository = $this->createMock(FichierRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->tagService = $this->createMock(TagService::class);
        $this->seaweedS3Service = $this->createMock(SeaweedS3Service::class);

        $this->fichierService = new FichierService(
            $this->fichierRepository,
            $this->entityManager,
            $this->tagService,
            $this->seaweedS3Service
        );
    }

    // test pour la récupération de tous les fichiers d'un utilisateur
    public function testGetAllFichiers(): void
    {
        $user = new User();
        $fichiers = [new Fichier(), new Fichier()];

        $this->fichierRepository
            ->expects(self::once())
            ->method('findBy')
            ->with(['creator' => $user])
            ->willReturn($fichiers);

        $result = $this->fichierService->getAllFichiers($user);

        self::assertSame($fichiers, $result);
    }

    // test pour la récupération d'un fichier par son ID
    public function testGetFichierByIdReturnsFichierWhenUserIsCreator(): void
    {
        $user = new User();
        $fichier = new Fichier();
        $fichier->addCreator($user);

        $this->fichierRepository
            ->expects(self::once())
            ->method('find')
            ->with(1)
            ->willReturn($fichier);

        $result = $this->fichierService->getFichierById(1, $user);

        self::assertSame($fichier, $result);
    }

    // test pour la récupération d'un fichier par son ID lorsque l'utilisateur n'est pas le créateur
    public function testGetFichierByIdReturnsNullWhenUserIsNotCreator(): void
    {
        $user = new User();
        $fichier = new Fichier();

        $this->fichierRepository
            ->expects(self::once())
            ->method('find')
            ->with(1)
            ->willReturn($fichier);

        $result = $this->fichierService->getFichierById(1, $user);

        self::assertNull($result);
    }

    // test pour la récupération d'un fichier par son ID lorsque le fichier n'existe pas
    public function testGetFichierByIdReturnsNullWhenFijchierDoesNotExist(): void
    {
        $user = new User();

        $this->fichierRepository
            ->expects(self::once())
            ->method('find')
            ->with(1)
            ->willReturn(null);

        $result = $this->fichierService->getFichierById(1, $user);

        self::assertNull($result);
    }

    // test pour la récupération d'un fichier par son token
    public function testGetFichierByToken(): void
    {
        $fichier = new Fichier();

        $this->fichierRepository
            ->expects(self::once())
            ->method('findOneBy')
            ->with(['url_token' => 'my-token'])
            ->willReturn($fichier);

        $result = $this->fichierService->getFichierByToken('my-token');

        self::assertSame($fichier, $result);
    }

    // test pour la création d'un fichier
    public function testCreateFichierWithoutPasswordAndTags(): void
    {
        $user = new User();
        $expirationDate = new \DateTime('+7 days');

        $this->entityManager
            ->expects(self::once())
            ->method('persist')
            ->with(self::isInstanceOf(Fichier::class));

        $this->entityManager
            ->expects(self::once())
            ->method('flush');

        $result = $this->fichierService->createFichier(
            'document.pdf',
            'storage-token',
            1024,
            $expirationDate,
            false,
            null,
            $user,
            []
        );

        self::assertInstanceOf(Fichier::class, $result);
        self::assertSame('document.pdf', $result->getName());
        self::assertSame('storage-token', $result->getToken());
        self::assertSame(1024, $result->getSize());
        self::assertSame($expirationDate, $result->getExpirationDate());
        self::assertFalse($result->isExpired());
        self::assertNull($result->getPassword());
        self::assertSame($user, $result->getCreator()->first());

        self::assertMatchesRegularExpression(
            '/^[a-f0-9]{10}$/',
            $result->getUrlToken()
        );
    }

    // test pour la création d'un fichier avec un mot de passe
    public function testCreateFichierWithPassword(): void
    {
        $user = new User();

        $result = $this->fichierService->createFichier(
            'document.pdf',
            'storage-token',
            1024,
            new \DateTime('+7 days'),
            false,
            'Password123',
            $user,
            []
        );

        self::assertNotSame('Password123', $result->getPassword());
        self::assertTrue(
            password_verify('Password123', $result->getPassword())
        );
    }

    // test pour la création d'un fichier avec un tag existant
    public function testCreateFichierWithExistingTag(): void
    {
        $user = new User();
        $tag = new Tag();
        $tag->setName('sport');

        $this->tagService
            ->expects(self::once())
            ->method('getTagByName')
            ->with('sport')
            ->willReturn($tag);

        $this->tagService
            ->expects(self::never())
            ->method('createTag');

        $result = $this->fichierService->createFichier(
            'document.pdf',
            'storage-token',
            1024,
            new \DateTime('+7 days'),
            false,
            null,
            $user,
            ['sport']
        );

        self::assertTrue($result->getTags()->contains($tag));
    }

    // test pour la création d'un fichier avec un nouveau tag
    public function testCreateFichierWithNewTag(): void
    {
        $user = new User();
        $tag = new Tag();
        $tag->setName('sport');

        $this->tagService
            ->expects(self::once())
            ->method('getTagByName')
            ->with('sport')
            ->willReturn(null);

        $this->tagService
            ->expects(self::once())
            ->method('createTag')
            ->with('sport', $user)
            ->willReturn($tag);

        $result = $this->fichierService->createFichier(
            'document.pdf',
            'storage-token',
            1024,
            new \DateTime('+7 days'),
            false,
            null,
            $user,
            ['sport']
        );

        self::assertTrue($result->getTags()->contains($tag));
    }

    // test pour la mise à jour d'un fichier
    public function testUpdateFichier(): void
    {
        $user = new User();
        $fichier = new Fichier();
        $fichier->addCreator($user);

        $expirationDate = new \DateTime('+14 days');

        $this->fichierRepository
            ->expects(self::once())
            ->method('save')
            ->with($fichier, true);

        $result = $this->fichierService->updateFichier(
            $fichier,
            $user,
            'new-name.pdf',
            'new-token',
            2048,
            $expirationDate,
            false,
            null,
            ['sport']
        );

        self::assertSame($fichier, $result);
        self::assertSame('new-name.pdf', $fichier->getName());
        self::assertSame('new-token', $fichier->getToken());
        self::assertSame(2048, $fichier->getSize());
        self::assertSame($expirationDate, $fichier->getExpirationDate());
        self::assertFalse($fichier->isExpired());
    }

    // test pour la mise à jour d'un fichier avec un mot de passe
    public function testUpdateFichierWithPassword(): void
    {
        $user = new User();
        $fichier = new Fichier();
        $fichier->addCreator($user);

        $this->fichierRepository
            ->expects(self::once())
            ->method('save');

        $this->fichierService->updateFichier(
            $fichier,
            $user,
            'document.pdf',
            'new-token',
            1024,
            new \DateTime('+7 days'),
            false,
            'NewPassword123',
            []
        );

        self::assertTrue(
            password_verify('NewPassword123', $fichier->getPassword())
        );
    }

    // test pour la mise à jour d'un fichier lorsque l'utilisateur n'est pas le créateur
    public function testUpdateFichierThrowsExceptionWhenUserIsNotCreator(): void
    {
        $user = new User();
        $fichier = new Fichier();

        $this->fichierRepository
            ->expects(self::never())
            ->method('save');

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(
            "L'utilisateur n'est pas le créateur du fichier."
        );

        $this->fichierService->updateFichier(
            $fichier,
            $user,
            'document.pdf',
            'token',
            1024,
            new \DateTime('+7 days'),
            false,
            null,
            []
        );
    }

    // test pour la suppression d'un fichier
    public function testDeleteFichier(): void
    {
        $user = new User();
        $fichier = new Fichier();
        $fichier->addCreator($user);

        $this->fichierRepository
            ->expects(self::once())
            ->method('remove')
            ->with($fichier, true);

        $this->fichierService->deleteFichier($fichier, $user);
    }

    // test pour la suppression d'un fichier lorsque l'utilisateur n'est pas le créateur
    public function testDeleteFichierThrowsExceptionWhenUserIsNotCreator(): void
    {
        $user = new User();
        $fichier = new Fichier();

        $this->fichierRepository
            ->expects(self::never())
            ->method('remove');

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(
            "L'utilisateur n'est pas le créateur du fichier."
        );

        $this->fichierService->deleteFichier($fichier, $user);
    }

    // test pour la suppression automatique d'un fichier
    public function testAutoDelete(): void
    {
        $fichier = new Fichier();
        $fichier->setToken('storage-token');

        $this->fichierRepository
            ->expects(self::once())
            ->method('save')
            ->with($fichier, true);

        $this->seaweedS3Service
            ->expects(self::once())
            ->method('delete')
            ->with('storage-token');

        $this->fichierService->autoDelete($fichier);

        self::assertTrue($fichier->isExpired());
    }
}

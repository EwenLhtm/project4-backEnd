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
        // Création d'un utilisateur et de fichiers associés
        $user = new User();
        $fichiers = [new Fichier(), new Fichier()];

        // Configure le mock pour s'assurer que la méthode findBy() est appelée une fois avec l'utilisateur et retourne les fichiers
        $this->fichierRepository
            ->expects(self::once())
            ->method('findBy')
            ->with(['creator' => $user])
            ->willReturn($fichiers);

        // Appelle la méthode getAllFichiers du service
        $result = $this->fichierService->getAllFichiers($user);

        // Vérifie que le résultat est le même que les fichiers attendus
        self::assertSame($fichiers, $result);
    }

    // test pour la récupération d'un fichier par son ID
    public function testGetFichierByIdReturnsFichierWhenUserIsCreator(): void
    {
        // Création d'un utilisateur et d'un fichier associé
        $user = new User();
        $fichier = new Fichier();
        $fichier->addCreator($user);

        // Configure le mock pour s'assurer que la méthode find() est appelée une fois avec l'ID du fichier et retourne le fichier
        $this->fichierRepository
            ->expects(self::once())
            ->method('find')
            ->with(1)
            ->willReturn($fichier);

        // Appelle la méthode getFichierById du service
        $result = $this->fichierService->getFichierById(1, $user);

        // Vérifie que le résultat est le même que le fichier attendu
        self::assertSame($fichier, $result);
    }

    // test pour la récupération d'un fichier par son ID lorsque l'utilisateur n'est pas le créateur
    public function testGetFichierByIdReturnsNullWhenUserIsNotCreator(): void
    {
        // Création d'un utilisateur et d'un fichier associé
        $user = new User();
        $fichier = new Fichier();

        // Configure le mock pour s'assurer que la méthode find() est appelée une fois avec l'ID du fichier et retourne le fichier
        $this->fichierRepository
            ->expects(self::once())
            ->method('find')
            ->with(1)
            ->willReturn($fichier);

        // Appelle la méthode getFichierById du service
        $result = $this->fichierService->getFichierById(1, $user);

        // Vérifie que le résultat est null car l'utilisateur n'est pas le créateur du fichier
        self::assertNull($result);
    }

    // test pour la récupération d'un fichier par son ID lorsque le fichier n'existe pas
    public function testGetFichierByIdReturnsNullWhenFichierDoesNotExist(): void
    {
        // Création d'un utilisateur
        $user = new User();

        // Configure le mock pour s'assurer que la méthode find() est appelée une fois avec l'ID du fichier et retourne null
        $this->fichierRepository
            ->expects(self::once())
            ->method('find')
            ->with(1)
            ->willReturn(null);

        // Appelle la méthode getFichierById du service
        $result = $this->fichierService->getFichierById(1, $user);

        // Vérifie que le résultat est null car le fichier n'existe pas
        self::assertNull($result);
    }

    // test pour la récupération d'un fichier par son token
    public function testGetFichierByToken(): void
    {
        // Configure le mock pour s'assurer que la méthode findOneBy() est appelée une fois avec le token et retourne un fichier
        $fichier = new Fichier();

        // Configure le mock pour s'assurer que la méthode findOneBy() est appelée une fois avec le token et retourne un fichier
        $this->fichierRepository
            ->expects(self::once())
            ->method('findOneBy')
            ->with(['url_token' => 'my-token'])
            ->willReturn($fichier);

        // Appelle la méthode getFichierByToken du service
        $result = $this->fichierService->getFichierByToken('my-token');

        // Vérifie que le résultat est le même que le fichier attendu
        self::assertSame($fichier, $result);
    }

    // test pour la création d'un fichier
    public function testCreateFichierWithoutPasswordAndTags(): void
    {
        // Création d'un utilisateur et d'une date d'expiration
        $user = new User();
        $expirationDate = new \DateTime('+7 days');

        // Configure le mock pour s'assurer que la méthode persist() est appelée une fois avec une instance de Fichier
        $this->entityManager
            ->expects(self::once())
            ->method('persist')
            ->with(self::isInstanceOf(Fichier::class));

        // Configure le mock pour s'assurer que la méthode flush() est appelée une fois
        $this->entityManager
            ->expects(self::once())
            ->method('flush');

        // Appelle la méthode createFichier du service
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

        // Vérifie que le résultat est une instance de Fichier et que ses propriétés sont correctement définies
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
        // Création d'un utilisateur
        $user = new User();

        // Appelle la méthode createFichier du service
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

        // Vérifie que le mot de passe est correctement haché et stocké
        self::assertNotSame('Password123', $result->getPassword());
        self::assertTrue(
            password_verify('Password123', $result->getPassword())
        );
    }

    // test pour la création d'un fichier avec un tag existant
    public function testCreateFichierWithExistingTag(): void
    {
        // Création d'un utilisateur et d'un tag existant
        $user = new User();
        $tag = new Tag();
        $tag->setName('sport');

        // Configure le mock pour s'assurer que la méthode getTagByName() est appelée une fois avec le nom du tag et retourne le tag existant
        $this->tagService
            ->expects(self::once())
            ->method('getTagByName')
            ->with('sport')
            ->willReturn($tag);

        // Configure le mock pour s'assurer que la méthode createTag() n'est jamais appelée car le tag existe déjà
        $this->tagService
            ->expects(self::never())
            ->method('createTag');

        // Appelle la méthode createFichier du service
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

        // Vérifie que le tag est correctement associé au fichier
        self::assertTrue($result->getTags()->contains($tag));
    }

    // test pour la création d'un fichier avec un nouveau tag
    public function testCreateFichierWithNewTag(): void
    {
        // Création d'un utilisateur
        $user = new User();
        $tag = new Tag();
        $tag->setName('sport');

        // Configure le mock pour s'assurer que la méthode getTagByName() est appelée une fois avec le nom du tag et retourne null (le tag n'existe pas)
        $this->tagService
            ->expects(self::once())
            ->method('getTagByName')
            ->with('sport')
            ->willReturn(null);

        // Configure le mock pour s'assurer que la méthode createTag() est appelée une fois avec le nom du tag et l'utilisateur, et retourne le nouveau tag
        $this->tagService
            ->expects(self::once())
            ->method('createTag')
            ->with('sport', $user)
            ->willReturn($tag);

        // Appelle la méthode createFichier du service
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

        // Vérifie que le nouveau tag est correctement associé au fichier
        self::assertTrue($result->getTags()->contains($tag));
    }

    // test pour la mise à jour d'un fichier
    public function testUpdateFichier(): void
    {
        // Création d'un utilisateur et d'un fichier associé
        $user = new User();
        $fichier = new Fichier();
        $fichier->addCreator($user);

        $expirationDate = new \DateTime('+14 days');

        // Configure le mock pour s'assurer que la méthode save() est appelée une fois avec le fichier et true
        $this->fichierRepository
            ->expects(self::once())
            ->method('save')
            ->with($fichier, true);

        // Appelle la méthode updateFichier du service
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

        // Vérifie que le fichier a été mis à jour correctement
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
        // Création d'un utilisateur et d'un fichier associé
        $user = new User();
        $fichier = new Fichier();
        $fichier->addCreator($user);

        // Configure le mock pour s'assurer que la méthode save() est appelée une fois avec le fichier et true
        $this->fichierRepository
            ->expects(self::once())
            ->method('save');

        // Appelle la méthode updateFichier du service avec un mot de passe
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

        // Vérifie que le mot de passe est correctement haché et stocké
        self::assertTrue(
            password_verify('NewPassword123', $fichier->getPassword())
        );
    }

    // test pour la mise à jour d'un fichier lorsque l'utilisateur n'est pas le créateur
    public function testUpdateFichierThrowsExceptionWhenUserIsNotCreator(): void
    {
        // Création d'un utilisateur et d'un fichier associé
        $user = new User();
        $fichier = new Fichier();

        // Configure le mock pour s'assurer que la méthode save() n'est jamais appelée car l'utilisateur n'est pas le créateur
        $this->fichierRepository
            ->expects(self::never())
            ->method('save');

        // Configure le test pour s'attendre à une exception avec un message spécifique
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(
            "L'utilisateur n'est pas le créateur du fichier."
        );

        // Appelle la méthode updateFichier du service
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
        // Création d'un utilisateur et d'un fichier associé
        $user = new User();
        $fichier = new Fichier();
        $fichier->addCreator($user);

        // Configure le mock pour s'assurer que la méthode remove() est appelée une fois avec le fichier et true
        $this->fichierRepository
            ->expects(self::once())
            ->method('remove')
            ->with($fichier, true);

        // Appelle la méthode deleteFichier du service
        $this->fichierService->deleteFichier($fichier, $user);
    }

    // test pour la suppression d'un fichier lorsque l'utilisateur n'est pas le créateur
    public function testDeleteFichierThrowsExceptionWhenUserIsNotCreator(): void
    {
        // Création d'un utilisateur et d'un fichier associé
        $user = new User();
        $fichier = new Fichier();

        // Configure le mock pour s'assurer que la méthode remove() n'est jamais appelée car l'utilisateur n'est pas le créateur
        $this->fichierRepository
            ->expects(self::never())
            ->method('remove');

        // Configure le test pour s'attendre à une exception avec un message spécifique
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage(
            "L'utilisateur n'est pas le créateur du fichier."
        );

        // Appelle la méthode deleteFichier du service
        $this->fichierService->deleteFichier($fichier, $user);
    }

    // test pour la suppression automatique d'un fichier
    public function testAutoDelete(): void
    {
        // Création d'un fichier avec un token
        $fichier = new Fichier();
        $fichier->setToken('storage-token');

        // Configure le mock pour s'assurer que la méthode save() est appelée une fois avec le fichier et true
        $this->fichierRepository
            ->expects(self::once())
            ->method('save')
            ->with($fichier, true);

        // Configure le mock pour s'assurer que la méthode delete() du service SeaweedS3Service est appelée une fois avec le token du fichier
        $this->seaweedS3Service
            ->expects(self::once())
            ->method('delete')
            ->with('storage-token');

        // Appelle la méthode autoDelete du service
        $this->fichierService->autoDelete($fichier);

        // Vérifie que le fichier est marqué comme expiré
        self::assertTrue($fichier->isExpired());
    }
}

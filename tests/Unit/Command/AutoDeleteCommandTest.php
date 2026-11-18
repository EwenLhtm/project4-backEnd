<?php

namespace App\Tests\Unit\Command;

use App\Command\AutoDeleteCommand;
use App\Entity\Fichier;
use App\Service\FichierService;
use App\Service\SeaweedS3Service;
use App\Service\UserService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class AutoDeleteCommandTest extends TestCase
{
    /** @var EntityManagerInterface&MockObject */
    private EntityManagerInterface $entityManager;
    /** @var FichierService&MockObject */
    private FichierService $fichierService;
    private AutoDeleteCommand $command;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->fichierService = $this->createMock(FichierService::class);

        $seaweedS3Service = $this->createMock(SeaweedS3Service::class);
        $userService = $this->createMock(UserService::class);

        $this->command = new AutoDeleteCommand(
            $this->entityManager,
            $this->fichierService,
            $seaweedS3Service,
            $userService
        );
    }

    public function testDeletesExpiredFiles(): void
    {
        $fichier = $this->createMock(Fichier::class);

        $fichier->method('getExpirationDate')
            ->willReturn(new \DateTime('-1 day'));

        $fichier->method('getName')
            ->willReturn('test.txt');

        $repository = $this->createMock(EntityRepository::class);

        $repository->expects(self::once())
            ->method('findBy')
            ->with(['isExpired' => false])
            ->willReturn([$fichier]);

        $this->entityManager->expects(self::once())
            ->method('getRepository')
            ->with(Fichier::class)
            ->willReturn($repository);

        $this->fichierService->expects(self::once())
            ->method('autoDelete')
            ->with($fichier);

        $tester = new CommandTester($this->command);

        $exitCode = $tester->execute([]);

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertStringContainsString(
            'Le fichier "test.txt" a été supprimé.',
            $tester->getDisplay()
        );
    }

    public function testDoesNotDeleteNonExpiredFiles(): void
    {
        $fichier = $this->createMock(Fichier::class);

        $fichier->method('getExpirationDate')
            ->willReturn(new \DateTime('+1 day'));

        $repository = $this->createMock(EntityRepository::class);

        $repository->method('findBy')
            ->willReturn([$fichier]);

        $this->entityManager->method('getRepository')
            ->with(Fichier::class)
            ->willReturn($repository);

        $this->fichierService->expects(self::never())
            ->method('autoDelete');

        $tester = new CommandTester($this->command);

        $exitCode = $tester->execute([]);

        self::assertSame(Command::SUCCESS, $exitCode);
    }

    public function testReturnsFailureWhenAnExceptionOccurs(): void
    {
        $this->entityManager->method('getRepository')
            ->with(Fichier::class)
            ->willThrowException(new \Exception('Database error'));

        $tester = new CommandTester($this->command);

        $exitCode = $tester->execute([]);

        self::assertSame(Command::FAILURE, $exitCode);
        self::assertStringContainsString(
            'Database error',
            $tester->getDisplay()
        );
    }
}
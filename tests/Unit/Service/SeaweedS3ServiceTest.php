<?php

namespace App\Tests\Unit\Service;

use App\Service\SeaweedS3Service;
use Aws\CommandInterface;
use Aws\MockHandler;
use Aws\Result;
use Aws\S3\S3Client;
use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;


class SeaweedS3ServiceTest extends TestCase
{
    private MockHandler $mockHandler;
    /** @var S3Client&MockObject */
    private S3Client $s3Client;
    /** @var SeaweedS3Service&MockObject */
    private SeaweedS3Service $seaweedS3Service;

    protected function setUp(): void
    {
        // Crée un mock du client S3 pour simuler les interactions avec le service S3
        $this->mockHandler = new MockHandler();

        // Crée un client S3 avec le mock handler
        $this->s3Client = new S3Client([
            'version' => 'latest',
            'region' => 'us-east-1',
            'endpoint' => 'http://localhost:8333',
            'use_path_style_endpoint' => true,
            'credentials' => [
                'key' => 'access-key',
                'secret' => 'secret-key',
            ],
            'handler' => $this->mockHandler,
        ]);

        // Crée une instance du service SeaweedS3Service avec le client S3 mocké
        $this->seaweedS3Service = new SeaweedS3Service(
            'http://localhost:8333',
            'us-east-1',
            'access-key',
            'secret-key',
            'test-bucket',
            $this->s3Client
        );
    }

    // Teste le téléchargement d'un fichier
    public function testUploadFile(): void
    {
        // Création d'un fichier temporaire
        $filePath = tempnam(sys_get_temp_dir(), 'test_');

        file_put_contents($filePath, 'Contenu de test');

        // Prépare la réponse simulée pour l'upload
        $this->mockHandler->append(new Result([]));

        try {
            // Appelle la méthode uploadFile du service
            $this->seaweedS3Service->uploadFile(
                'test.txt',
                $filePath,
                'text/plain'
            );

            // Vérifie que la commande envoyée est correcte
            $command = $this->mockHandler->getLastCommand();
            self::assertSame('PutObject', $command->getName());
            self::assertSame('test-bucket', $command['Bucket']);
            self::assertSame('test.txt', $command['Key']);
            self::assertSame('text/plain', $command['ContentType']);

            self::assertTrue(true);
        } finally {
            // Suppression du fichier temporaire
            unlink($filePath);
        }
    }

    // Teste le téléchargement d'un fichier
    public function testDownload(): void
    {
        // Prépare la réponse simulée pour le téléchargement
        $this->mockHandler->append(
            new Result([
                'Body' => Utils::streamFor('Contenu du fichier'),
            ])
        );

        // Appelle la méthode download du service
        $result = $this->seaweedS3Service->download('test.txt');

        // Vérifie que le contenu téléchargé est correct
        self::assertSame('Contenu du fichier', (string) $result);
    }

    // Teste la suppression d'un fichier
    public function testDelete(): void
    {
        // Prépare la réponse simulée pour la suppression
        $this->mockHandler->append(new Result([]));

        // Appelle la méthode delete du service
        $this->seaweedS3Service->delete('test.txt');

        // Vérifie que la commande envoyée est correcte
        $command = $this->mockHandler->getLastCommand();

        self::assertSame('DeleteObject', $command->getName());
        self::assertSame('test-bucket', $command['Bucket']);
        self::assertSame('test.txt', $command['Key']);
    }
    
}

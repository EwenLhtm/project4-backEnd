<?php 

namespace App\Command;

use App\Entity\{Fichier, Tag, User};
use App\Service\{FichierService, UserService, SeaweedS3Service};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:auto-delete',
    description: 'Supprime automatiquement les fichiers expirés.',
)]
class AutoDeleteCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FichierService $fichierService,
        private readonly SeaweedS3Service $seaweedS3Service,
        private readonly UserService $userService
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $fichiers = $this->entityManager->getRepository(Fichier::class)->findBy(['isExpired' => false]);

            foreach ($fichiers as $fichier) {
                if ($fichier->getExpirationDate() < new \DateTime()) {

                    $this->fichierService->autoDelete($fichier);

                    $io->success(sprintf('Le fichier "%s" a été supprimé.', $fichier->getName()));
                }
            }

            return Command::SUCCESS;
        }catch (\Exception $e) {
            $io->error('Une erreur est survenue lors de la suppression des fichiers expirés : ' . $e->getMessage());
            return Command::FAILURE;
        }

    }
}
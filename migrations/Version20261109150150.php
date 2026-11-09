<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261109150150 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE tag_fichier (tag_id INT NOT NULL, fichier_id INT NOT NULL, PRIMARY KEY (tag_id, fichier_id))');
        $this->addSql('CREATE INDEX IDX_A94778B5BAD26311 ON tag_fichier (tag_id)');
        $this->addSql('CREATE INDEX IDX_A94778B5F915CFE ON tag_fichier (fichier_id)');
        $this->addSql('ALTER TABLE tag_fichier ADD CONSTRAINT FK_A94778B5BAD26311 FOREIGN KEY (tag_id) REFERENCES tag (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tag_fichier ADD CONSTRAINT FK_A94778B5F915CFE FOREIGN KEY (fichier_id) REFERENCES fichier (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tag DROP CONSTRAINT fk_389b783f915cfe');
        $this->addSql('DROP INDEX idx_389b783f915cfe');
        $this->addSql('ALTER TABLE tag ADD creator_id INT NOT NULL');
        $this->addSql('ALTER TABLE tag DROP fichier_id');
        $this->addSql('ALTER TABLE tag ADD CONSTRAINT FK_389B78361220EA6 FOREIGN KEY (creator_id) REFERENCES "user" (id) NOT DEFERRABLE');
        $this->addSql('CREATE INDEX IDX_389B78361220EA6 ON tag (creator_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE tag_fichier DROP CONSTRAINT FK_A94778B5BAD26311');
        $this->addSql('ALTER TABLE tag_fichier DROP CONSTRAINT FK_A94778B5F915CFE');
        $this->addSql('DROP TABLE tag_fichier');
        $this->addSql('ALTER TABLE tag DROP CONSTRAINT FK_389B78361220EA6');
        $this->addSql('DROP INDEX IDX_389B78361220EA6');
        $this->addSql('ALTER TABLE tag ADD fichier_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE tag DROP creator_id');
        $this->addSql('ALTER TABLE tag ADD CONSTRAINT fk_389b783f915cfe FOREIGN KEY (fichier_id) REFERENCES fichier (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX idx_389b783f915cfe ON tag (fichier_id)');
    }
}

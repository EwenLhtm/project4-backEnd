<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261029110957 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE fichier_tag DROP CONSTRAINT fk_32579157f915cfe');
        $this->addSql('ALTER TABLE fichier_tag DROP CONSTRAINT fk_32579157bad26311');
        $this->addSql('DROP TABLE fichier_tag');
        $this->addSql('ALTER TABLE fichier ADD url_token VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE fichier ADD upload_date DATE NOT NULL');
        $this->addSql('ALTER TABLE tag ADD fichier_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE tag DROP color');
        $this->addSql('ALTER TABLE tag ADD CONSTRAINT FK_389B783F915CFE FOREIGN KEY (fichier_id) REFERENCES fichier (id)');
        $this->addSql('CREATE INDEX IDX_389B783F915CFE ON tag (fichier_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE fichier_tag (fichier_id INT NOT NULL, tag_id INT NOT NULL, PRIMARY KEY (fichier_id, tag_id))');
        $this->addSql('CREATE INDEX idx_32579157bad26311 ON fichier_tag (tag_id)');
        $this->addSql('CREATE INDEX idx_32579157f915cfe ON fichier_tag (fichier_id)');
        $this->addSql('ALTER TABLE fichier_tag ADD CONSTRAINT fk_32579157f915cfe FOREIGN KEY (fichier_id) REFERENCES fichier (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE fichier_tag ADD CONSTRAINT fk_32579157bad26311 FOREIGN KEY (tag_id) REFERENCES tag (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE fichier DROP url_token');
        $this->addSql('ALTER TABLE fichier DROP upload_date');
        $this->addSql('ALTER TABLE tag DROP CONSTRAINT FK_389B783F915CFE');
        $this->addSql('DROP INDEX IDX_389B783F915CFE');
        $this->addSql('ALTER TABLE tag ADD color VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE tag DROP fichier_id');
    }
}

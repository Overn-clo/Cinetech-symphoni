<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261124080914 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE category ADD name VARCHAR(100) NOT NULL');
        $this->addSql('ALTER TABLE movie DROP FOREIGN KEY `FK_1D5EF26F9777D11E`');
        $this->addSql('DROP INDEX IDX_1D5EF26F9777D11E ON movie');
        $this->addSql('ALTER TABLE movie ADD synopsis LONGTEXT DEFAULT NULL, ADD release_date DATE NOT NULL, ADD category_id INT NOT NULL, DROP year, DROP category_id_id, CHANGE title title VARCHAR(120) NOT NULL, CHANGE rate rate DOUBLE PRECISION DEFAULT NULL, CHANGE slug slug VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE movie ADD CONSTRAINT FK_1D5EF26F12469DE2 FOREIGN KEY (category_id) REFERENCES category (id)');
        $this->addSql('CREATE INDEX IDX_1D5EF26F12469DE2 ON movie (category_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE category DROP name');
        $this->addSql('ALTER TABLE movie DROP FOREIGN KEY FK_1D5EF26F12469DE2');
        $this->addSql('DROP INDEX IDX_1D5EF26F12469DE2 ON movie');
        $this->addSql('ALTER TABLE movie ADD category_id_id INT NOT NULL, DROP synopsis, DROP release_date, CHANGE title title VARCHAR(50) NOT NULL, CHANGE rate rate INT NOT NULL, CHANGE slug slug VARCHAR(255) NOT NULL, CHANGE category_id year INT NOT NULL');
        $this->addSql('ALTER TABLE movie ADD CONSTRAINT `FK_1D5EF26F9777D11E` FOREIGN KEY (category_id_id) REFERENCES movie (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE INDEX IDX_1D5EF26F9777D11E ON movie (category_id_id)');
    }
}

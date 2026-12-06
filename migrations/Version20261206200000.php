<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * v1.1.0 : ajout de la Watchlist (entité WatchlistItem reliée à User et Movie).
 */
final class Version20261206200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute la table watchlist_item (Watchlist v1.1.0)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE watchlist_item (id INT AUTO_INCREMENT NOT NULL, progress INT NOT NULL, status VARCHAR(20) NOT NULL, note LONGTEXT DEFAULT NULL, added_at DATETIME NOT NULL, owner_id INT NOT NULL, movie_id INT NOT NULL, INDEX IDX_1DEA83F67E3C61F9 (owner_id), INDEX IDX_1DEA83F68F93B6FC (movie_id), UNIQUE INDEX UNIQ_WATCHLIST_OWNER_MOVIE (owner_id, movie_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE watchlist_item ADD CONSTRAINT FK_1DEA83F67E3C61F9 FOREIGN KEY (owner_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE watchlist_item ADD CONSTRAINT FK_1DEA83F68F93B6FC FOREIGN KEY (movie_id) REFERENCES movie (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE watchlist_item DROP FOREIGN KEY FK_1DEA83F67E3C61F9');
        $this->addSql('ALTER TABLE watchlist_item DROP FOREIGN KEY FK_1DEA83F68F93B6FC');
        $this->addSql('DROP TABLE watchlist_item');
    }
}

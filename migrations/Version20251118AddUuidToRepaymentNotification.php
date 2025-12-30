<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration pour ajouter le champ uuid à la table repayment_notification
 */
final class Version20251118AddUuidToRepaymentNotification extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute le champ uuid à la table repayment_notification';
    }

    public function up(Schema $schema): void
    {
        // Ajouter la colonne uuid (nullable temporairement)
        $this->addSql('ALTER TABLE repayment_notification ADD uuid VARCHAR(36) DEFAULT NULL');
        
        // Générer des UUID pour les enregistrements existants
        $this->addSql('UPDATE repayment_notification SET uuid = UUID() WHERE uuid IS NULL');
        
        // Rendre la colonne non-nullable et unique
        $this->addSql('ALTER TABLE repayment_notification CHANGE uuid uuid VARCHAR(36) NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_repayment_notification_uuid ON repayment_notification (uuid)');
    }

    public function down(Schema $schema): void
    {
        // Supprimer l'index et la colonne
        $this->addSql('DROP INDEX UNIQ_repayment_notification_uuid ON repayment_notification');
        $this->addSql('ALTER TABLE repayment_notification DROP uuid');
    }
}

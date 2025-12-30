<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration pour créer la table repayment_notification
 */
final class Version20241118000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création de la table repayment_notification pour gérer les notifications de reversement';
    }

    public function up(Schema $schema): void
    {
        // Création de la table repayment_notification
        $this->addSql('CREATE TABLE repayment_notification (
            id INT AUTO_INCREMENT NOT NULL,
            mandate_id INT NOT NULL,
            owner_id INT NOT NULL,
            agency_id INT NOT NULL,
            user_id INT DEFAULT NULL,
            repayment_id INT DEFAULT NULL,
            type VARCHAR(50) NOT NULL,
            status VARCHAR(50) NOT NULL,
            title VARCHAR(255) NOT NULL,
            message LONGTEXT NOT NULL,
            repayment_due_date DATETIME NOT NULL,
            amount DOUBLE PRECISION NOT NULL,
            read_at DATETIME DEFAULT NULL,
            days_overdue INT DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            deleted_at DATETIME DEFAULT NULL,
            INDEX IDX_REPAYMENT_NOTIF_MANDATE (mandate_id),
            INDEX IDX_REPAYMENT_NOTIF_OWNER (owner_id),
            INDEX IDX_REPAYMENT_NOTIF_AGENCY (agency_id),
            INDEX IDX_REPAYMENT_NOTIF_USER (user_id),
            INDEX IDX_REPAYMENT_NOTIF_REPAYMENT (repayment_id),
            INDEX IDX_REPAYMENT_NOTIF_STATUS (status),
            INDEX IDX_REPAYMENT_NOTIF_TYPE (type),
            INDEX IDX_REPAYMENT_NOTIF_DUE_DATE (repayment_due_date),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Ajout des contraintes de clés étrangères
        $this->addSql('ALTER TABLE repayment_notification 
            ADD CONSTRAINT FK_REPAYMENT_NOTIF_MANDATE 
            FOREIGN KEY (mandate_id) REFERENCES mandate (id) ON DELETE CASCADE');
        
        $this->addSql('ALTER TABLE repayment_notification 
            ADD CONSTRAINT FK_REPAYMENT_NOTIF_OWNER 
            FOREIGN KEY (owner_id) REFERENCES owner (id) ON DELETE CASCADE');
        
        $this->addSql('ALTER TABLE repayment_notification 
            ADD CONSTRAINT FK_REPAYMENT_NOTIF_AGENCY 
            FOREIGN KEY (agency_id) REFERENCES agency (id) ON DELETE CASCADE');
        
        $this->addSql('ALTER TABLE repayment_notification 
            ADD CONSTRAINT FK_REPAYMENT_NOTIF_USER 
            FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        
        $this->addSql('ALTER TABLE repayment_notification 
            ADD CONSTRAINT FK_REPAYMENT_NOTIF_REPAYMENT 
            FOREIGN KEY (repayment_id) REFERENCES repayment (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // Suppression des contraintes de clés étrangères
        $this->addSql('ALTER TABLE repayment_notification DROP FOREIGN KEY FK_REPAYMENT_NOTIF_MANDATE');
        $this->addSql('ALTER TABLE repayment_notification DROP FOREIGN KEY FK_REPAYMENT_NOTIF_OWNER');
        $this->addSql('ALTER TABLE repayment_notification DROP FOREIGN KEY FK_REPAYMENT_NOTIF_AGENCY');
        $this->addSql('ALTER TABLE repayment_notification DROP FOREIGN KEY FK_REPAYMENT_NOTIF_USER');
        $this->addSql('ALTER TABLE repayment_notification DROP FOREIGN KEY FK_REPAYMENT_NOTIF_REPAYMENT');
        
        // Suppression de la table
        $this->addSql('DROP TABLE repayment_notification');
    }
}

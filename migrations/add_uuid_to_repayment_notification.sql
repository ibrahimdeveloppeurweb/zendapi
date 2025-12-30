-- Ajouter la colonne uuid à la table repayment_notification
ALTER TABLE repayment_notification ADD COLUMN uuid VARCHAR(36) NULL;

-- Générer des UUID pour les notifications existantes
UPDATE repayment_notification SET uuid = UUID() WHERE uuid IS NULL;

-- Rendre la colonne unique et non null
ALTER TABLE repayment_notification MODIFY uuid VARCHAR(36) NOT NULL UNIQUE;

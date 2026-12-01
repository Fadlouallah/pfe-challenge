<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201142838 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE achat (id INT AUTO_INCREMENT NOT NULL, date_achat DATETIME NOT NULL, reference VARCHAR(50) DEFAULT NULL, fournisseur_id INT NOT NULL, INDEX IDX_26A98456670C757F (fournisseur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE categorie (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, ordre INT DEFAULT 0 NOT NULL, UNIQUE INDEX UNIQ_497DD6346C6E55B5 (nom), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE choix_menu (id INT AUTO_INCREMENT NOT NULL, supplement NUMERIC(10, 2) NOT NULL, menu_section_id INT NOT NULL, plat_id INT NOT NULL, INDEX IDX_28777DA1F98E57A8 (menu_section_id), INDEX IDX_28777DA1D73DB560 (plat_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE commande (id INT AUTO_INCREMENT NOT NULL, numero VARCHAR(30) NOT NULL, statut VARCHAR(255) NOT NULL, date_ouverture DATETIME NOT NULL, date_service DATETIME DEFAULT NULL, table_id INT DEFAULT NULL, serveur_id INT DEFAULT NULL, INDEX IDX_6EEAA67DECFF285C (table_id), INDEX IDX_6EEAA67DB8F06499 (serveur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE fournisseur (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(150) NOT NULL, email VARCHAR(180) DEFAULT NULL, telephone VARCHAR(30) DEFAULT NULL, actif TINYINT DEFAULT 1 NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ingredient (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(150) NOT NULL, unite_base VARCHAR(255) NOT NULL, stock_courant NUMERIC(12, 3) NOT NULL, seuil_alerte NUMERIC(12, 3) NOT NULL, cout_unitaire NUMERIC(12, 4) NOT NULL, code_barres VARCHAR(50) DEFAULT NULL, allergenes JSON NOT NULL, allergenes_verifies TINYINT DEFAULT 0 NOT NULL, actif TINYINT DEFAULT 1 NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE inventaire (id INT AUTO_INCREMENT NOT NULL, date_inventaire DATETIME NOT NULL, statut VARCHAR(255) NOT NULL, utilisateur_id INT DEFAULT NULL, INDEX IDX_338920E0FB88E14F (utilisateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ligne_achat (id INT AUTO_INCREMENT NOT NULL, quantite NUMERIC(12, 3) NOT NULL, unite VARCHAR(255) NOT NULL, prix_unitaire NUMERIC(12, 4) NOT NULL, achat_id INT NOT NULL, ingredient_id INT NOT NULL, INDEX IDX_25056E66FE95D117 (achat_id), INDEX IDX_25056E66933FE08C (ingredient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ligne_commande (id INT AUTO_INCREMENT NOT NULL, quantite INT DEFAULT 1 NOT NULL, statut_ligne VARCHAR(255) NOT NULL, prix_vente_unitaire NUMERIC(10, 2) NOT NULL, cout_matiere_unitaire NUMERIC(12, 4) NOT NULL, commentaire VARCHAR(255) DEFAULT NULL, commande_id INT NOT NULL, plat_id INT DEFAULT NULL, menu_id INT DEFAULT NULL, ligne_parent_id INT DEFAULT NULL, INDEX IDX_3170B74B82EA2E54 (commande_id), INDEX IDX_3170B74BD73DB560 (plat_id), INDEX IDX_3170B74BCCD7E912 (menu_id), INDEX IDX_3170B74BBD9FC5F8 (ligne_parent_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ligne_inventaire (id INT AUTO_INCREMENT NOT NULL, stock_theorique NUMERIC(12, 3) NOT NULL, stock_compte NUMERIC(12, 3) DEFAULT NULL, inventaire_id INT NOT NULL, ingredient_id INT NOT NULL, INDEX IDX_D025CEFDCE430A85 (inventaire_id), INDEX IDX_D025CEFD933FE08C (ingredient_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ligne_preparation (id INT AUTO_INCREMENT NOT NULL, quantite NUMERIC(12, 3) NOT NULL, unite VARCHAR(255) NOT NULL, preparation_id INT NOT NULL, ingredient_id INT DEFAULT NULL, preparation_enfant_id INT DEFAULT NULL, INDEX IDX_9A156AC33DD9B8BA (preparation_id), INDEX IDX_9A156AC3933FE08C (ingredient_id), INDEX IDX_9A156AC36E31CBE5 (preparation_enfant_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ligne_recette (id INT AUTO_INCREMENT NOT NULL, quantite NUMERIC(12, 3) NOT NULL, unite VARCHAR(255) NOT NULL, plat_id INT NOT NULL, ingredient_id INT DEFAULT NULL, preparation_id INT DEFAULT NULL, INDEX IDX_D6225DA9D73DB560 (plat_id), INDEX IDX_D6225DA9933FE08C (ingredient_id), INDEX IDX_D6225DA93DD9B8BA (preparation_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE menu (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(150) NOT NULL, prix NUMERIC(10, 2) NOT NULL, actif TINYINT DEFAULT 1 NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE menu_section (id INT AUTO_INCREMENT NOT NULL, libelle VARCHAR(100) NOT NULL, ordre INT DEFAULT 0 NOT NULL, menu_id INT NOT NULL, INDEX IDX_A5A86751CCD7E912 (menu_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE mouvement_stock (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(255) NOT NULL, quantite NUMERIC(12, 3) NOT NULL, stock_apres NUMERIC(12, 3) DEFAULT NULL, date DATETIME NOT NULL, commentaire VARCHAR(255) DEFAULT NULL, ingredient_id INT NOT NULL, ligne_achat_id INT DEFAULT NULL, ligne_commande_id INT DEFAULT NULL, ligne_inventaire_id INT DEFAULT NULL, perte_id INT DEFAULT NULL, INDEX IDX_61E2C8EB933FE08C (ingredient_id), INDEX IDX_61E2C8EBAA9E377A (date), INDEX IDX_61E2C8EBA10FC021 (ligne_achat_id), INDEX IDX_61E2C8EBE10FEE63 (ligne_commande_id), INDEX IDX_61E2C8EBC5200BE4 (ligne_inventaire_id), INDEX IDX_61E2C8EBCFBCDC6D (perte_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE perte (id INT AUTO_INCREMENT NOT NULL, quantite NUMERIC(12, 3) NOT NULL, unite VARCHAR(255) NOT NULL, motif VARCHAR(255) NOT NULL, date DATETIME NOT NULL, commentaire VARCHAR(255) DEFAULT NULL, ingredient_id INT NOT NULL, utilisateur_id INT DEFAULT NULL, INDEX IDX_12F685F8933FE08C (ingredient_id), INDEX IDX_12F685F8FB88E14F (utilisateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE plat (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(150) NOT NULL, description LONGTEXT DEFAULT NULL, prix_vente NUMERIC(10, 2) NOT NULL, disponible TINYINT DEFAULT 1 NOT NULL, allergenes_calcules JSON NOT NULL, allergenes_verifies TINYINT DEFAULT 1 NOT NULL, actif TINYINT DEFAULT 1 NOT NULL, categorie_id INT DEFAULT NULL, INDEX IDX_2038A207BCF5E72D (categorie_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE preparation (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(150) NOT NULL, unite_rendement VARCHAR(255) NOT NULL, rendement NUMERIC(12, 3) NOT NULL, actif TINYINT DEFAULT 1 NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE table_resto (id INT AUTO_INCREMENT NOT NULL, numero VARCHAR(20) NOT NULL, capacite INT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE utilisateur (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, nom VARCHAR(100) NOT NULL, prenom VARCHAR(100) DEFAULT NULL, actif TINYINT DEFAULT 1 NOT NULL, UNIQUE INDEX uniq_utilisateur_email (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE achat ADD CONSTRAINT FK_26A98456670C757F FOREIGN KEY (fournisseur_id) REFERENCES fournisseur (id)');
        $this->addSql('ALTER TABLE choix_menu ADD CONSTRAINT FK_28777DA1F98E57A8 FOREIGN KEY (menu_section_id) REFERENCES menu_section (id)');
        $this->addSql('ALTER TABLE choix_menu ADD CONSTRAINT FK_28777DA1D73DB560 FOREIGN KEY (plat_id) REFERENCES plat (id)');
        $this->addSql('ALTER TABLE commande ADD CONSTRAINT FK_6EEAA67DECFF285C FOREIGN KEY (table_id) REFERENCES table_resto (id)');
        $this->addSql('ALTER TABLE commande ADD CONSTRAINT FK_6EEAA67DB8F06499 FOREIGN KEY (serveur_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE inventaire ADD CONSTRAINT FK_338920E0FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE ligne_achat ADD CONSTRAINT FK_25056E66FE95D117 FOREIGN KEY (achat_id) REFERENCES achat (id)');
        $this->addSql('ALTER TABLE ligne_achat ADD CONSTRAINT FK_25056E66933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT FK_3170B74B82EA2E54 FOREIGN KEY (commande_id) REFERENCES commande (id)');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT FK_3170B74BD73DB560 FOREIGN KEY (plat_id) REFERENCES plat (id)');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT FK_3170B74BCCD7E912 FOREIGN KEY (menu_id) REFERENCES menu (id)');
        $this->addSql('ALTER TABLE ligne_commande ADD CONSTRAINT FK_3170B74BBD9FC5F8 FOREIGN KEY (ligne_parent_id) REFERENCES ligne_commande (id)');
        $this->addSql('ALTER TABLE ligne_inventaire ADD CONSTRAINT FK_D025CEFDCE430A85 FOREIGN KEY (inventaire_id) REFERENCES inventaire (id)');
        $this->addSql('ALTER TABLE ligne_inventaire ADD CONSTRAINT FK_D025CEFD933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE ligne_preparation ADD CONSTRAINT FK_9A156AC33DD9B8BA FOREIGN KEY (preparation_id) REFERENCES preparation (id)');
        $this->addSql('ALTER TABLE ligne_preparation ADD CONSTRAINT FK_9A156AC3933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE ligne_preparation ADD CONSTRAINT FK_9A156AC36E31CBE5 FOREIGN KEY (preparation_enfant_id) REFERENCES preparation (id)');
        $this->addSql('ALTER TABLE ligne_recette ADD CONSTRAINT FK_D6225DA9D73DB560 FOREIGN KEY (plat_id) REFERENCES plat (id)');
        $this->addSql('ALTER TABLE ligne_recette ADD CONSTRAINT FK_D6225DA9933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE ligne_recette ADD CONSTRAINT FK_D6225DA93DD9B8BA FOREIGN KEY (preparation_id) REFERENCES preparation (id)');
        $this->addSql('ALTER TABLE menu_section ADD CONSTRAINT FK_A5A86751CCD7E912 FOREIGN KEY (menu_id) REFERENCES menu (id)');
        $this->addSql('ALTER TABLE mouvement_stock ADD CONSTRAINT FK_61E2C8EB933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE mouvement_stock ADD CONSTRAINT FK_61E2C8EBA10FC021 FOREIGN KEY (ligne_achat_id) REFERENCES ligne_achat (id)');
        $this->addSql('ALTER TABLE mouvement_stock ADD CONSTRAINT FK_61E2C8EBE10FEE63 FOREIGN KEY (ligne_commande_id) REFERENCES ligne_commande (id)');
        $this->addSql('ALTER TABLE mouvement_stock ADD CONSTRAINT FK_61E2C8EBC5200BE4 FOREIGN KEY (ligne_inventaire_id) REFERENCES ligne_inventaire (id)');
        $this->addSql('ALTER TABLE mouvement_stock ADD CONSTRAINT FK_61E2C8EBCFBCDC6D FOREIGN KEY (perte_id) REFERENCES perte (id)');
        $this->addSql('ALTER TABLE perte ADD CONSTRAINT FK_12F685F8933FE08C FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)');
        $this->addSql('ALTER TABLE perte ADD CONSTRAINT FK_12F685F8FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id)');
        $this->addSql('ALTER TABLE plat ADD CONSTRAINT FK_2038A207BCF5E72D FOREIGN KEY (categorie_id) REFERENCES categorie (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE achat DROP FOREIGN KEY FK_26A98456670C757F');
        $this->addSql('ALTER TABLE choix_menu DROP FOREIGN KEY FK_28777DA1F98E57A8');
        $this->addSql('ALTER TABLE choix_menu DROP FOREIGN KEY FK_28777DA1D73DB560');
        $this->addSql('ALTER TABLE commande DROP FOREIGN KEY FK_6EEAA67DECFF285C');
        $this->addSql('ALTER TABLE commande DROP FOREIGN KEY FK_6EEAA67DB8F06499');
        $this->addSql('ALTER TABLE inventaire DROP FOREIGN KEY FK_338920E0FB88E14F');
        $this->addSql('ALTER TABLE ligne_achat DROP FOREIGN KEY FK_25056E66FE95D117');
        $this->addSql('ALTER TABLE ligne_achat DROP FOREIGN KEY FK_25056E66933FE08C');
        $this->addSql('ALTER TABLE ligne_commande DROP FOREIGN KEY FK_3170B74B82EA2E54');
        $this->addSql('ALTER TABLE ligne_commande DROP FOREIGN KEY FK_3170B74BD73DB560');
        $this->addSql('ALTER TABLE ligne_commande DROP FOREIGN KEY FK_3170B74BCCD7E912');
        $this->addSql('ALTER TABLE ligne_commande DROP FOREIGN KEY FK_3170B74BBD9FC5F8');
        $this->addSql('ALTER TABLE ligne_inventaire DROP FOREIGN KEY FK_D025CEFDCE430A85');
        $this->addSql('ALTER TABLE ligne_inventaire DROP FOREIGN KEY FK_D025CEFD933FE08C');
        $this->addSql('ALTER TABLE ligne_preparation DROP FOREIGN KEY FK_9A156AC33DD9B8BA');
        $this->addSql('ALTER TABLE ligne_preparation DROP FOREIGN KEY FK_9A156AC3933FE08C');
        $this->addSql('ALTER TABLE ligne_preparation DROP FOREIGN KEY FK_9A156AC36E31CBE5');
        $this->addSql('ALTER TABLE ligne_recette DROP FOREIGN KEY FK_D6225DA9D73DB560');
        $this->addSql('ALTER TABLE ligne_recette DROP FOREIGN KEY FK_D6225DA9933FE08C');
        $this->addSql('ALTER TABLE ligne_recette DROP FOREIGN KEY FK_D6225DA93DD9B8BA');
        $this->addSql('ALTER TABLE menu_section DROP FOREIGN KEY FK_A5A86751CCD7E912');
        $this->addSql('ALTER TABLE mouvement_stock DROP FOREIGN KEY FK_61E2C8EB933FE08C');
        $this->addSql('ALTER TABLE mouvement_stock DROP FOREIGN KEY FK_61E2C8EBA10FC021');
        $this->addSql('ALTER TABLE mouvement_stock DROP FOREIGN KEY FK_61E2C8EBE10FEE63');
        $this->addSql('ALTER TABLE mouvement_stock DROP FOREIGN KEY FK_61E2C8EBC5200BE4');
        $this->addSql('ALTER TABLE mouvement_stock DROP FOREIGN KEY FK_61E2C8EBCFBCDC6D');
        $this->addSql('ALTER TABLE perte DROP FOREIGN KEY FK_12F685F8933FE08C');
        $this->addSql('ALTER TABLE perte DROP FOREIGN KEY FK_12F685F8FB88E14F');
        $this->addSql('ALTER TABLE plat DROP FOREIGN KEY FK_2038A207BCF5E72D');
        $this->addSql('DROP TABLE achat');
        $this->addSql('DROP TABLE categorie');
        $this->addSql('DROP TABLE choix_menu');
        $this->addSql('DROP TABLE commande');
        $this->addSql('DROP TABLE fournisseur');
        $this->addSql('DROP TABLE ingredient');
        $this->addSql('DROP TABLE inventaire');
        $this->addSql('DROP TABLE ligne_achat');
        $this->addSql('DROP TABLE ligne_commande');
        $this->addSql('DROP TABLE ligne_inventaire');
        $this->addSql('DROP TABLE ligne_preparation');
        $this->addSql('DROP TABLE ligne_recette');
        $this->addSql('DROP TABLE menu');
        $this->addSql('DROP TABLE menu_section');
        $this->addSql('DROP TABLE mouvement_stock');
        $this->addSql('DROP TABLE perte');
        $this->addSql('DROP TABLE plat');
        $this->addSql('DROP TABLE preparation');
        $this->addSql('DROP TABLE table_resto');
        $this->addSql('DROP TABLE utilisateur');
        $this->addSql('DROP TABLE messenger_messages');
    }
}

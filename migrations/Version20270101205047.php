<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270101205047 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the SecureHire domain model';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE audit_log (id INT AUTO_INCREMENT NOT NULL, action VARCHAR(40) NOT NULL, entity_type VARCHAR(100) DEFAULT NULL, entity_id INT DEFAULT NULL, ip_address VARCHAR(45) DEFAULT NULL, created_at DATETIME NOT NULL, actor_id INT DEFAULT NULL, INDEX idx_audit_created_at (created_at), INDEX idx_audit_action (action), INDEX IDX_F6E1C0F510DAF24A (actor_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE category (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(100) NOT NULL, slug VARCHAR(120) NOT NULL, description LONGTEXT DEFAULT NULL, UNIQUE INDEX UNIQ_64C19C1989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE engagement (id INT AUTO_INCREMENT NOT NULL, reference VARCHAR(20) NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL, status VARCHAR(20) NOT NULL, total_price NUMERIC(10, 3) NOT NULL, authorization_accepted TINYINT NOT NULL, created_at DATETIME NOT NULL, client_id INT NOT NULL, package_id INT NOT NULL, researcher_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_D86F0141AEA34913 (reference), INDEX idx_engagement_status (status), INDEX idx_engagement_created_at (created_at), INDEX IDX_D86F014119EB6921 (client_id), INDEX IDX_D86F0141F44CABFF (package_id), INDEX IDX_D86F0141C7533BDE (researcher_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE finding (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(200) NOT NULL, severity VARCHAR(20) NOT NULL, cvss_score NUMERIC(3, 1) NOT NULL, description LONGTEXT NOT NULL, recommendation LONGTEXT NOT NULL, is_published TINYINT NOT NULL, engagement_id INT NOT NULL, INDEX IDX_A7191336D30F6F97 (engagement_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE report (id INT AUTO_INCREMENT NOT NULL, stored_filename VARCHAR(255) NOT NULL, original_name VARCHAR(255) NOT NULL, sha256 CHAR(64) NOT NULL, size INT NOT NULL, uploaded_at DATETIME NOT NULL, engagement_id INT NOT NULL, uploaded_by_id INT NOT NULL, UNIQUE INDEX UNIQ_C42F7784DF8EB9B7 (stored_filename), UNIQUE INDEX UNIQ_C42F7784D30F6F97 (engagement_id), INDEX IDX_C42F7784A2B28FE8 (uploaded_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE researcher (id INT AUTO_INCREMENT NOT NULL, bio LONGTEXT NOT NULL, skills VARCHAR(500) NOT NULL, certifications VARCHAR(500) DEFAULT NULL, cv_filename VARCHAR(255) NOT NULL, status VARCHAR(20) NOT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_75FF2EDEA76ED395 (user_id), INDEX idx_researcher_status (status), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE researcher_service_package (researcher_id INT NOT NULL, service_package_id INT NOT NULL, INDEX IDX_25F400F3C7533BDE (researcher_id), INDEX IDX_25F400F3621D924B (service_package_id), PRIMARY KEY (researcher_id, service_package_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE review (id INT AUTO_INCREMENT NOT NULL, rating SMALLINT NOT NULL, comment LONGTEXT NOT NULL, is_published TINYINT NOT NULL, created_at DATETIME NOT NULL, engagement_id INT NOT NULL, UNIQUE INDEX UNIQ_794381C6D30F6F97 (engagement_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE scope (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, value VARCHAR(255) NOT NULL, notes LONGTEXT DEFAULT NULL, engagement_id INT NOT NULL, INDEX IDX_AF55D3D30F6F97 (engagement_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE service_package (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(150) NOT NULL, description LONGTEXT NOT NULL, price NUMERIC(10, 3) NOT NULL, duration_days SMALLINT NOT NULL, image_filename VARCHAR(255) NOT NULL, brochure_filename VARCHAR(255) NOT NULL, is_active TINYINT NOT NULL, category_id INT NOT NULL, INDEX idx_package_active (is_active), INDEX IDX_11EC350912469DE2 (category_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE users (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, roles JSON NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, company_name VARCHAR(150) DEFAULT NULL, phone VARCHAR(20) DEFAULT NULL, is_verified TINYINT NOT NULL, is_active TINYINT NOT NULL, totp_secret VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_1483A5E9E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE audit_log ADD CONSTRAINT FK_F6E1C0F510DAF24A FOREIGN KEY (actor_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE engagement ADD CONSTRAINT FK_D86F014119EB6921 FOREIGN KEY (client_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE engagement ADD CONSTRAINT FK_D86F0141F44CABFF FOREIGN KEY (package_id) REFERENCES service_package (id)');
        $this->addSql('ALTER TABLE engagement ADD CONSTRAINT FK_D86F0141C7533BDE FOREIGN KEY (researcher_id) REFERENCES researcher (id)');
        $this->addSql('ALTER TABLE finding ADD CONSTRAINT FK_A7191336D30F6F97 FOREIGN KEY (engagement_id) REFERENCES engagement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE report ADD CONSTRAINT FK_C42F7784D30F6F97 FOREIGN KEY (engagement_id) REFERENCES engagement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE report ADD CONSTRAINT FK_C42F7784A2B28FE8 FOREIGN KEY (uploaded_by_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE researcher ADD CONSTRAINT FK_75FF2EDEA76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE researcher_service_package ADD CONSTRAINT FK_25F400F3C7533BDE FOREIGN KEY (researcher_id) REFERENCES researcher (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE researcher_service_package ADD CONSTRAINT FK_25F400F3621D924B FOREIGN KEY (service_package_id) REFERENCES service_package (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE review ADD CONSTRAINT FK_794381C6D30F6F97 FOREIGN KEY (engagement_id) REFERENCES engagement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE scope ADD CONSTRAINT FK_AF55D3D30F6F97 FOREIGN KEY (engagement_id) REFERENCES engagement (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE service_package ADD CONSTRAINT FK_11EC350912469DE2 FOREIGN KEY (category_id) REFERENCES category (id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE audit_log DROP FOREIGN KEY FK_F6E1C0F510DAF24A');
        $this->addSql('ALTER TABLE engagement DROP FOREIGN KEY FK_D86F014119EB6921');
        $this->addSql('ALTER TABLE engagement DROP FOREIGN KEY FK_D86F0141F44CABFF');
        $this->addSql('ALTER TABLE engagement DROP FOREIGN KEY FK_D86F0141C7533BDE');
        $this->addSql('ALTER TABLE finding DROP FOREIGN KEY FK_A7191336D30F6F97');
        $this->addSql('ALTER TABLE report DROP FOREIGN KEY FK_C42F7784D30F6F97');
        $this->addSql('ALTER TABLE report DROP FOREIGN KEY FK_C42F7784A2B28FE8');
        $this->addSql('ALTER TABLE researcher DROP FOREIGN KEY FK_75FF2EDEA76ED395');
        $this->addSql('ALTER TABLE researcher_service_package DROP FOREIGN KEY FK_25F400F3C7533BDE');
        $this->addSql('ALTER TABLE researcher_service_package DROP FOREIGN KEY FK_25F400F3621D924B');
        $this->addSql('ALTER TABLE review DROP FOREIGN KEY FK_794381C6D30F6F97');
        $this->addSql('ALTER TABLE scope DROP FOREIGN KEY FK_AF55D3D30F6F97');
        $this->addSql('ALTER TABLE service_package DROP FOREIGN KEY FK_11EC350912469DE2');
        $this->addSql('DROP TABLE audit_log');
        $this->addSql('DROP TABLE category');
        $this->addSql('DROP TABLE engagement');
        $this->addSql('DROP TABLE finding');
        $this->addSql('DROP TABLE report');
        $this->addSql('DROP TABLE researcher');
        $this->addSql('DROP TABLE researcher_service_package');
        $this->addSql('DROP TABLE review');
        $this->addSql('DROP TABLE scope');
        $this->addSql('DROP TABLE service_package');
        $this->addSql('DROP TABLE users');
    }
}

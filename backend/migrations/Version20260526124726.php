<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260526124726 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE project_members (project_id INT NOT NULL, user_id INT NOT NULL, PRIMARY KEY (project_id, user_id))');
        $this->addSql('CREATE INDEX IDX_D3BEDE9A166D1F9C ON project_members (project_id)');
        $this->addSql('CREATE INDEX IDX_D3BEDE9AA76ED395 ON project_members (user_id)');
        $this->addSql('CREATE TABLE user_role (user_id INT NOT NULL, role_id INT NOT NULL, PRIMARY KEY (user_id, role_id))');
        $this->addSql('CREATE INDEX IDX_2DE8C6A3A76ED395 ON user_role (user_id)');
        $this->addSql('CREATE INDEX IDX_2DE8C6A3D60322AC ON user_role (role_id)');
        $this->addSql('ALTER TABLE project_members ADD CONSTRAINT FK_D3BEDE9A166D1F9C FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE project_members ADD CONSTRAINT FK_D3BEDE9AA76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_role ADD CONSTRAINT FK_2DE8C6A3A76ED395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_role ADD CONSTRAINT FK_2DE8C6A3D60322AC FOREIGN KEY (role_id) REFERENCES role (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user_project DROP CONSTRAINT fk_77becee4166d1f9c');
        $this->addSql('ALTER TABLE user_project DROP CONSTRAINT fk_77becee4a76ed395');
        $this->addSql('DROP TABLE user_project');
        $this->addSql('ALTER TABLE notification DROP CONSTRAINT fk_bf5476caa76ed395');
        $this->addSql('DROP INDEX idx_bf5476caa76ed395');
        $this->addSql('ALTER TABLE notification ADD type VARCHAR(255) NOT NULL');
        $this->addSql('ALTER TABLE notification ADD link VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE notification ALTER message TYPE TEXT');
        $this->addSql('ALTER TABLE notification RENAME COLUMN user_id TO users_id');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT FK_BF5476CA67B3B43D FOREIGN KEY (users_id) REFERENCES "user" (id)');
        $this->addSql('CREATE INDEX IDX_BF5476CA67B3B43D ON notification (users_id)');
        $this->addSql('ALTER TABLE priority ADD couleur VARCHAR(50) DEFAULT NULL');
        $this->addSql('ALTER TABLE priority ADD niveau INT DEFAULT NULL');
        $this->addSql('ALTER TABLE project ALTER project_desc TYPE TEXT');
        $this->addSql('ALTER TABLE project ALTER project_created_at TYPE TIMESTAMP(0) WITHOUT TIME ZONE');
        $this->addSql('ALTER TABLE role RENAME COLUMN role_name TO role_nom');
        $this->addSql('ALTER TABLE status ADD couleur VARCHAR(50) DEFAULT NULL');
        $this->addSql('ALTER TABLE tasks ALTER task_desc TYPE TEXT');
        $this->addSql('ALTER TABLE tasks ALTER task_due_date TYPE TIMESTAMP(0) WITHOUT TIME ZONE');
        $this->addSql('ALTER TABLE tasks ALTER task_due_date DROP NOT NULL');
        $this->addSql('ALTER TABLE tasks ALTER task_created_at TYPE TIMESTAMP(0) WITHOUT TIME ZONE');
        $this->addSql('ALTER TABLE tasks ALTER task_last_change TYPE TIMESTAMP(0) WITHOUT TIME ZONE');
        $this->addSql('ALTER TABLE tasks ALTER task_project_id SET NOT NULL');
        $this->addSql('DROP INDEX uniq_identifier_email');
        $this->addSql('ALTER TABLE "user" DROP roles');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE user_project (user_id INT NOT NULL, project_id INT NOT NULL, PRIMARY KEY (user_id, project_id))');
        $this->addSql('CREATE INDEX idx_77becee4166d1f9c ON user_project (project_id)');
        $this->addSql('CREATE INDEX idx_77becee4a76ed395 ON user_project (user_id)');
        $this->addSql('ALTER TABLE user_project ADD CONSTRAINT fk_77becee4166d1f9c FOREIGN KEY (project_id) REFERENCES project (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE user_project ADD CONSTRAINT fk_77becee4a76ed395 FOREIGN KEY (user_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE project_members DROP CONSTRAINT FK_D3BEDE9A166D1F9C');
        $this->addSql('ALTER TABLE project_members DROP CONSTRAINT FK_D3BEDE9AA76ED395');
        $this->addSql('ALTER TABLE user_role DROP CONSTRAINT FK_2DE8C6A3A76ED395');
        $this->addSql('ALTER TABLE user_role DROP CONSTRAINT FK_2DE8C6A3D60322AC');
        $this->addSql('DROP TABLE project_members');
        $this->addSql('DROP TABLE user_role');
        $this->addSql('ALTER TABLE notification DROP CONSTRAINT FK_BF5476CA67B3B43D');
        $this->addSql('DROP INDEX IDX_BF5476CA67B3B43D');
        $this->addSql('ALTER TABLE notification DROP type');
        $this->addSql('ALTER TABLE notification DROP link');
        $this->addSql('ALTER TABLE notification ALTER message TYPE VARCHAR(255)');
        $this->addSql('ALTER TABLE notification RENAME COLUMN users_id TO user_id');
        $this->addSql('ALTER TABLE notification ADD CONSTRAINT fk_bf5476caa76ed395 FOREIGN KEY (user_id) REFERENCES "user" (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX idx_bf5476caa76ed395 ON notification (user_id)');
        $this->addSql('ALTER TABLE priority DROP couleur');
        $this->addSql('ALTER TABLE priority DROP niveau');
        $this->addSql('ALTER TABLE project ALTER project_desc TYPE VARCHAR(255)');
        $this->addSql('ALTER TABLE project ALTER project_created_at TYPE DATE');
        $this->addSql('ALTER TABLE role RENAME COLUMN role_nom TO role_name');
        $this->addSql('ALTER TABLE status DROP couleur');
        $this->addSql('ALTER TABLE tasks ALTER task_desc TYPE VARCHAR(255)');
        $this->addSql('ALTER TABLE tasks ALTER task_due_date TYPE DATE');
        $this->addSql('ALTER TABLE tasks ALTER task_due_date SET NOT NULL');
        $this->addSql('ALTER TABLE tasks ALTER task_created_at TYPE DATE');
        $this->addSql('ALTER TABLE tasks ALTER task_last_change TYPE DATE');
        $this->addSql('ALTER TABLE tasks ALTER task_project_id DROP NOT NULL');
        $this->addSql('ALTER TABLE "user" ADD roles JSON NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_identifier_email ON "user" (email)');
    }
}

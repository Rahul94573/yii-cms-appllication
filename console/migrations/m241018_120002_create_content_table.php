<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%content}}`.
 */
class m241018_120002_create_content_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $tableOptions = null;
        if ($this->db->driverName === 'mysql') {
            $tableOptions = 'CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE=InnoDB';
        }

        $this->createTable('{{%content}}', [
            'id' => $this->primaryKey(),
            'tenant_id' => $this->integer()->notNull()->comment('Foreign key to tenant table'),
            'title' => $this->string(255)->notNull()->comment('Content title'),
            'slug' => $this->string(255)->notNull()->comment('URL-friendly identifier'),
            'body' => $this->text()->comment('Rich text content body'),
            'excerpt' => $this->text()->comment('Content summary or excerpt'),
            'status' => "ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'draft' COMMENT 'Content publication status'",
            'author_id' => $this->integer()->notNull()->comment('Foreign key to user table (author)'),
            'created_at' => $this->integer()->notNull()->comment('Creation timestamp'),
            'updated_at' => $this->integer()->notNull()->comment('Last update timestamp'),
        ], $tableOptions);

        // Add foreign key constraints
        $this->addForeignKey(
            'fk-content-tenant_id',
            '{{%content}}',
            'tenant_id',
            '{{%tenant}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-content-author_id',
            '{{%content}}',
            'author_id',
            '{{%user}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        // Create indexes for better performance
        $this->createIndex('idx-content-tenant_id', '{{%content}}', 'tenant_id');
        $this->createIndex('idx-content-status', '{{%content}}', 'status');
        $this->createIndex('idx-content-author_id', '{{%content}}', 'author_id');
        $this->createIndex('idx-content-created_at', '{{%content}}', 'created_at');
        
        // Unique constraint for slug per tenant
        $this->createIndex('idx-content-tenant_slug', '{{%content}}', ['tenant_id', 'slug'], true);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%content}}');
    }
}
<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%file}}`.
 */
class m241018_120003_create_file_table extends Migration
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

        $this->createTable('{{%file}}', [
            'id' => $this->primaryKey(),
            'tenant_id' => $this->integer()->notNull()->comment('Foreign key to tenant table'),
            'filename' => $this->string(255)->notNull()->comment('Generated filename for storage'),
            'original_name' => $this->string(255)->notNull()->comment('Original uploaded filename'),
            'mime_type' => $this->string(100)->notNull()->comment('File MIME type'),
            'size' => $this->integer()->notNull()->comment('File size in bytes'),
            'path' => $this->string(500)->notNull()->comment('File storage path'),
            'uploader_id' => $this->integer()->notNull()->comment('Foreign key to user table (uploader)'),
            'created_at' => $this->integer()->notNull()->comment('Upload timestamp'),
        ], $tableOptions);

        // Add foreign key constraints
        $this->addForeignKey(
            'fk-file-tenant_id',
            '{{%file}}',
            'tenant_id',
            '{{%tenant}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-file-uploader_id',
            '{{%file}}',
            'uploader_id',
            '{{%user}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        // Create indexes for better performance
        $this->createIndex('idx-file-tenant_id', '{{%file}}', 'tenant_id');
        $this->createIndex('idx-file-uploader_id', '{{%file}}', 'uploader_id');
        $this->createIndex('idx-file-mime_type', '{{%file}}', 'mime_type');
        $this->createIndex('idx-file-created_at', '{{%file}}', 'created_at');
        $this->createIndex('idx-file-filename', '{{%file}}', 'filename');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%file}}');
    }
}
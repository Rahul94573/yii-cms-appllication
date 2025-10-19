<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%audit_log}}`.
 */
class m241018_120004_create_audit_log_table extends Migration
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

        $this->createTable('{{%audit_log}}', [
            'id' => $this->primaryKey(),
            'tenant_id' => $this->integer()->comment('Foreign key to tenant table (null for system-wide events)'),
            'user_id' => $this->integer()->comment('Foreign key to user table (null for system events)'),
            'action' => $this->string(50)->notNull()->comment('Action performed (create, update, delete, login, etc.)'),
            'model_class' => $this->string(255)->comment('Model class name that was affected'),
            'model_id' => $this->integer()->comment('ID of the affected model record'),
            'changes' => $this->json()->comment('JSON data of changes made'),
            'ip_address' => $this->string(45)->comment('User IP address (supports IPv6)'),
            'user_agent' => $this->text()->comment('User agent string'),
            'created_at' => $this->integer()->notNull()->comment('Event timestamp'),
        ], $tableOptions);

        // Add foreign key constraints (with SET NULL on delete to preserve audit history)
        $this->addForeignKey(
            'fk-audit_log-tenant_id',
            '{{%audit_log}}',
            'tenant_id',
            '{{%tenant}}',
            'id',
            'SET NULL',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-audit_log-user_id',
            '{{%audit_log}}',
            'user_id',
            '{{%user}}',
            'id',
            'SET NULL',
            'CASCADE'
        );

        // Create indexes for better performance on common queries
        $this->createIndex('idx-audit_log-tenant_id', '{{%audit_log}}', 'tenant_id');
        $this->createIndex('idx-audit_log-user_id', '{{%audit_log}}', 'user_id');
        $this->createIndex('idx-audit_log-action', '{{%audit_log}}', 'action');
        $this->createIndex('idx-audit_log-model_class', '{{%audit_log}}', 'model_class');
        $this->createIndex('idx-audit_log-created_at', '{{%audit_log}}', 'created_at');
        
        // Composite indexes for common filtering scenarios
        $this->createIndex('idx-audit_log-tenant_action', '{{%audit_log}}', ['tenant_id', 'action']);
        $this->createIndex('idx-audit_log-tenant_created', '{{%audit_log}}', ['tenant_id', 'created_at']);
        $this->createIndex('idx-audit_log-model_record', '{{%audit_log}}', ['model_class', 'model_id']);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%audit_log}}');
    }
}
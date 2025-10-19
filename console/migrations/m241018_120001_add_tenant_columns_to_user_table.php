<?php

use yii\db\Migration;

/**
 * Handles adding tenant_id and role columns to table `{{%user}}`.
 */
class m241018_120001_add_tenant_columns_to_user_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // Add tenant_id column
        $this->addColumn('{{%user}}', 'tenant_id', $this->integer()->notNull()->comment('Foreign key to tenant table'));
        
        // Add role column
        $this->addColumn('{{%user}}', 'role', $this->string(50)->notNull()->defaultValue('viewer')->comment('User role: admin, editor, viewer'));

        // Add foreign key constraint to tenant table
        $this->addForeignKey(
            'fk-user-tenant_id',
            '{{%user}}',
            'tenant_id',
            '{{%tenant}}',
            'id',
            'CASCADE',
            'CASCADE'
        );

        // Create indexes for better performance
        $this->createIndex('idx-user-tenant_id', '{{%user}}', 'tenant_id');
        $this->createIndex('idx-user-role', '{{%user}}', 'role');
        $this->createIndex('idx-user-tenant_role', '{{%user}}', ['tenant_id', 'role']);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Drop foreign key and indexes
        $this->dropForeignKey('fk-user-tenant_id', '{{%user}}');
        $this->dropIndex('idx-user-tenant_id', '{{%user}}');
        $this->dropIndex('idx-user-role', '{{%user}}');
        $this->dropIndex('idx-user-tenant_role', '{{%user}}');
        
        // Drop columns
        $this->dropColumn('{{%user}}', 'tenant_id');
        $this->dropColumn('{{%user}}', 'role');
    }
}
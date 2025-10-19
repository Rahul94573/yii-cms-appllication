<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%tenant}}`.
 */
class m241018_120000_create_tenant_table extends Migration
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

        $this->createTable('{{%tenant}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string(255)->notNull()->comment('Tenant organization name'),
            'domain' => $this->string(255)->unique()->comment('Tenant domain for identification'),
            'settings' => $this->json()->comment('JSON configuration settings for tenant'),
            'status' => $this->tinyInteger(1)->notNull()->defaultValue(1)->comment('Tenant status: 1=active, 0=inactive'),
            'created_at' => $this->integer()->notNull()->comment('Creation timestamp'),
            'updated_at' => $this->integer()->notNull()->comment('Last update timestamp'),
        ], $tableOptions);

        // Create indexes for better performance
        $this->createIndex('idx-tenant-status', '{{%tenant}}', 'status');
        $this->createIndex('idx-tenant-domain', '{{%tenant}}', 'domain');
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%tenant}}');
    }
}
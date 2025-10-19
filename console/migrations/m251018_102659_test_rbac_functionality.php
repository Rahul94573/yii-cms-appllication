<?php

use yii\db\Migration;

class m251018_102659_test_rbac_functionality extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {

    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m251018_102659_test_rbac_functionality cannot be reverted.\n";

        return false;
    }

    /*
    // Use up()/down() to run migration code without a transaction.
    public function up()
    {

    }

    public function down()
    {
        echo "m251018_102659_test_rbac_functionality cannot be reverted.\n";

        return false;
    }
    */
}

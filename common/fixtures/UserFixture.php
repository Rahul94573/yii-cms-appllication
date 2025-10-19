<?php

namespace common\fixtures;

use yii\test\ActiveFixture;

class UserFixture extends ActiveFixture
{
    public $modelClass = 'common\models\User';
    public $dataFile = '@backend/tests/_data/user.php';
    public $depends = [TenantFixture::class];
}

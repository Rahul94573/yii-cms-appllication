<?php

namespace common\fixtures;

use yii\test\ActiveFixture;

class FileFixture extends ActiveFixture
{
    public $modelClass = 'common\models\File';
    public $dataFile = '@backend/tests/_data/file.php';
    public $depends = [TenantFixture::class, UserFixture::class];
}
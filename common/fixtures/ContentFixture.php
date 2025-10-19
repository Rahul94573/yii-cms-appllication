<?php

namespace common\fixtures;

use yii\test\ActiveFixture;

class ContentFixture extends ActiveFixture
{
    public $modelClass = 'common\models\Content';
    public $dataFile = '@backend/tests/_data/content.php';
    public $depends = [TenantFixture::class, UserFixture::class];
}
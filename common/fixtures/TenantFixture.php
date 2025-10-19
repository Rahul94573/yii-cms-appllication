<?php

namespace common\fixtures;

use yii\test\ActiveFixture;

class TenantFixture extends ActiveFixture
{
    public $modelClass = 'common\models\Tenant';
    
    public $depends = [];
}
<?php

namespace common\fixtures;

use yii\test\ActiveFixture;

class AuditLogFixture extends ActiveFixture
{
    public $modelClass = 'common\models\AuditLog';
    public $dataFile = '@backend/tests/_data/audit_log.php';
    public $depends = [TenantFixture::class, UserFixture::class];
}
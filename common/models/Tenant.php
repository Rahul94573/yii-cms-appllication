<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Tenant model
 *
 * @property integer $id
 * @property string $name
 * @property string $domain
 * @property string $settings
 * @property integer $status
 * @property integer $created_at
 * @property integer $updated_at
 *
 * @property User[] $users
 * @property Content[] $contents
 * @property File[] $files
 * @property AuditLog[] $auditLogs
 */
class Tenant extends ActiveRecord
{
    const STATUS_INACTIVE = 0;
    const STATUS_ACTIVE = 1;
    const STATUS_SUSPENDED = 2;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%tenant}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['name'], 'required'],
            [['name'], 'string', 'max' => 255],
            [['domain'], 'string', 'max' => 255],
            [['domain'], 'unique'],
            [['domain'], 'match', 'pattern' => '/^[a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?(\.[a-zA-Z0-9]([a-zA-Z0-9\-]{0,61}[a-zA-Z0-9])?)*$/', 'message' => 'Invalid domain format'],
            [['settings'], 'string'],
            [['status'], 'default', 'value' => self::STATUS_ACTIVE],
            [['status'], 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_INACTIVE, self::STATUS_SUSPENDED]],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'name' => 'Name',
            'domain' => 'Domain',
            'settings' => 'Settings',
            'status' => 'Status',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Gets query for associated users.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUsers()
    {
        return $this->hasMany(User::class, ['tenant_id' => 'id']);
    }

    /**
     * Gets query for associated contents.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getContents()
    {
        return $this->hasMany(Content::class, ['tenant_id' => 'id']);
    }

    /**
     * Gets query for associated files.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getFiles()
    {
        return $this->hasMany(File::class, ['tenant_id' => 'id']);
    }

    /**
     * Gets query for associated audit logs.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAuditLogs()
    {
        return $this->hasMany(AuditLog::class, ['tenant_id' => 'id']);
    }

    /**
     * Finds tenant by domain
     *
     * @param string $domain
     * @return static|null
     */
    public static function findByDomain($domain)
    {
        return static::findOne(['domain' => $domain, 'status' => self::STATUS_ACTIVE]);
    }

    /**
     * Gets active tenants
     *
     * @return \yii\db\ActiveQuery
     */
    public static function getActive()
    {
        return static::find()->where(['status' => self::STATUS_ACTIVE]);
    }

    /**
     * Gets tenant settings as array
     *
     * @return array
     */
    public function getSettingsArray()
    {
        return $this->settings ? json_decode($this->settings, true) : [];
    }

    /**
     * Sets tenant settings from array
     *
     * @param array $settings
     */
    public function setSettingsArray($settings)
    {
        $this->settings = json_encode($settings);
    }

    /**
     * Checks if tenant is active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
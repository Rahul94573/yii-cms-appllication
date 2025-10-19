<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\web\UploadedFile;

/**
 * File model
 *
 * @property integer $id
 * @property integer $tenant_id
 * @property string $filename
 * @property string $original_name
 * @property string $mime_type
 * @property integer $size
 * @property string $path
 * @property integer $uploader_id
 * @property integer $created_at
 *
 * @property Tenant $tenant
 * @property User $uploader
 */
class File extends ActiveRecord
{
    // Maximum file size in bytes (10MB)
    const MAX_FILE_SIZE = 10485760;
    
    // Allowed image types
    const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    
    // Allowed document types
    const ALLOWED_DOCUMENT_TYPES = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain',
        'text/csv'
    ];

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%file}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class' => TimestampBehavior::class,
                'updatedAtAttribute' => false, // Only use created_at, no updated_at column
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['tenant_id', 'filename', 'original_name', 'mime_type', 'size', 'path', 'uploader_id'], 'required'],
            [['tenant_id', 'uploader_id', 'size'], 'integer'],
            [['tenant_id'], 'exist', 'targetClass' => Tenant::class, 'targetAttribute' => 'id'],
            [['uploader_id'], 'exist', 'targetClass' => User::class, 'targetAttribute' => 'id'],
            [['filename', 'original_name'], 'string', 'max' => 255],
            [['mime_type'], 'string', 'max' => 100],
            [['path'], 'string', 'max' => 500],
            [['size'], 'integer', 'max' => self::MAX_FILE_SIZE],
            [['mime_type'], 'validateMimeType'],
            [['filename'], 'validateFilename'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'tenant_id' => 'Tenant ID',
            'filename' => 'Filename',
            'original_name' => 'Original Name',
            'mime_type' => 'MIME Type',
            'size' => 'Size',
            'path' => 'Path',
            'uploader_id' => 'Uploader ID',
            'created_at' => 'Created At',
        ];
    }

    /**
     * Gets query for associated tenant.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getTenant()
    {
        return $this->hasOne(Tenant::class, ['id' => 'tenant_id']);
    }

    /**
     * Gets query for associated uploader.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUploader()
    {
        return $this->hasOne(User::class, ['id' => 'uploader_id']);
    }

    /**
     * Validates MIME type
     *
     * @param string $attribute
     * @param array $params
     */
    public function validateMimeType($attribute, $params)
    {
        $allowedTypes = array_merge(self::ALLOWED_IMAGE_TYPES, self::ALLOWED_DOCUMENT_TYPES);
        
        if (!in_array($this->$attribute, $allowedTypes)) {
            $this->addError($attribute, 'File type not allowed. Allowed types: ' . implode(', ', $allowedTypes));
        }
    }

    /**
     * Validates filename for security
     *
     * @param string $attribute
     * @param array $params
     */
    public function validateFilename($attribute, $params)
    {
        $filename = $this->$attribute;
        
        // Check for dangerous characters
        if (preg_match('/[<>:"|?*]/', $filename)) {
            $this->addError($attribute, 'Filename contains invalid characters.');
        }
        
        // Check for executable extensions
        $dangerousExtensions = ['exe', 'bat', 'cmd', 'com', 'pif', 'scr', 'vbs', 'js', 'jar', 'php', 'asp'];
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($extension, $dangerousExtensions)) {
            $this->addError($attribute, 'File extension not allowed for security reasons.');
        }
    }

    /**
     * Creates a File model from UploadedFile
     *
     * @param UploadedFile $uploadedFile
     * @param integer $tenantId
     * @param integer $uploaderId
     * @return static|null
     */
    public static function createFromUpload(UploadedFile $uploadedFile, $tenantId, $uploaderId)
    {
        if (!$uploadedFile || $uploadedFile->hasError) {
            return null;
        }

        $file = new static();
        $file->tenant_id = $tenantId;
        $file->uploader_id = $uploaderId;
        $file->original_name = $uploadedFile->name;
        $file->mime_type = $uploadedFile->type;
        $file->size = $uploadedFile->size;
        
        // Generate unique filename
        $extension = pathinfo($uploadedFile->name, PATHINFO_EXTENSION);
        $file->filename = Yii::$app->security->generateRandomString(32) . '.' . $extension;
        
        // Generate tenant-specific path
        $file->path = 'uploads/' . $tenantId . '/' . date('Y/m/') . $file->filename;
        
        return $file;
    }

    /**
     * Gets the full file path
     *
     * @return string
     */
    public function getFullPath()
    {
        return Yii::getAlias('@uploads') . '/' . str_replace('uploads/', '', $this->path);
    }

    /**
     * Gets the file URL
     *
     * @return string
     */
    public function getUrl()
    {
        return Yii::getAlias('@uploadsUrl') . '/' . str_replace('uploads/', '', $this->path);
    }

    /**
     * Checks if file is an image
     *
     * @return bool
     */
    public function isImage()
    {
        return in_array($this->mime_type, self::ALLOWED_IMAGE_TYPES);
    }

    /**
     * Checks if file is a document
     *
     * @return bool
     */
    public function isDocument()
    {
        return in_array($this->mime_type, self::ALLOWED_DOCUMENT_TYPES);
    }

    /**
     * Gets human-readable file size
     *
     * @return string
     */
    public function getHumanSize()
    {
        $bytes = $this->size;
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Gets file extension
     *
     * @return string
     */
    public function getExtension()
    {
        return strtolower(pathinfo($this->filename, PATHINFO_EXTENSION));
    }

    /**
     * Gets files within tenant
     *
     * @param integer $tenantId
     * @return \yii\db\ActiveQuery
     */
    public static function getByTenant($tenantId)
    {
        return static::find()->where(['tenant_id' => $tenantId]);
    }

    /**
     * Gets image files within tenant
     *
     * @param integer $tenantId
     * @return \yii\db\ActiveQuery
     */
    public static function getImagesByTenant($tenantId)
    {
        return static::find()->where(['tenant_id' => $tenantId, 'mime_type' => self::ALLOWED_IMAGE_TYPES]);
    }

    /**
     * Gets document files within tenant
     *
     * @param integer $tenantId
     * @return \yii\db\ActiveQuery
     */
    public static function getDocumentsByTenant($tenantId)
    {
        return static::find()->where(['tenant_id' => $tenantId, 'mime_type' => self::ALLOWED_DOCUMENT_TYPES]);
    }

    /**
     * Searches files by name within tenant
     *
     * @param string $query
     * @param integer $tenantId
     * @return \yii\db\ActiveQuery
     */
    public static function searchByName($query, $tenantId)
    {
        return static::find()
            ->where(['tenant_id' => $tenantId])
            ->andWhere(['like', 'original_name', $query]);
    }

    /**
     * Deletes the physical file
     *
     * @return bool
     */
    public function deletePhysicalFile()
    {
        $fullPath = $this->getFullPath();
        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }
        return true;
    }



    /**
     * Gets allowed file types for validation
     *
     * @return array
     */
    public static function getAllowedTypes()
    {
        return array_merge(self::ALLOWED_IMAGE_TYPES, self::ALLOWED_DOCUMENT_TYPES);
    }

    /**
     * Gets maximum file size in human readable format
     *
     * @return string
     */
    public static function getMaxSizeHuman()
    {
        return (self::MAX_FILE_SIZE / 1048576) . ' MB';
    }

    /**
     * Validates if current user can view this file
     *
     * @param User|null $user
     * @return bool
     */
    public function canView($user = null)
    {
        if (!$user) {
            $user = Yii::$app->user->identity;
        }

        if (!$user) {
            return false;
        }

        // Check tenant access
        if (!$user->validateTenantAccess($this->tenant_id)) {
            return false;
        }

        // Users with viewFiles permission can view files
        return $user->canViewFiles();
    }

    /**
     * Validates if current user can edit this file
     *
     * @param User|null $user
     * @return bool
     */
    public function canEdit($user = null)
    {
        if (!$user) {
            $user = Yii::$app->user->identity;
        }

        if (!$user) {
            return false;
        }

        // Check tenant access
        if (!$user->validateTenantAccess($this->tenant_id)) {
            return false;
        }

        // Users with manageFiles permission can edit files
        return $user->canManageFilesRBAC();
    }

    /**
     * Validates if current user can delete this file
     *
     * @param User|null $user
     * @return bool
     */
    public function canDelete($user = null)
    {
        if (!$user) {
            $user = Yii::$app->user->identity;
        }

        if (!$user) {
            return false;
        }

        // Check tenant access
        if (!$user->validateTenantAccess($this->tenant_id)) {
            return false;
        }

        // Users with manageFiles permission can delete files
        return $user->canManageFilesRBAC();
    }

    /**
     * Validates if current user can download this file
     *
     * @param User|null $user
     * @return bool
     */
    public function canDownload($user = null)
    {
        return $this->canView($user);
    }

    /**
     * {@inheritdoc}
     */
    public function beforeSave($insert)
    {
        if (parent::beforeSave($insert)) {
            // Skip permission validation in console applications
            if (Yii::$app instanceof \yii\console\Application) {
                return true;
            }
            
            // Validate permissions before saving
            $user = Yii::$app->user->identity;
            
            if ($user) {
                if ($insert) {
                    // Check if user can upload files
                    if (!$user->validateModelAccess('manageFiles', $this)) {
                        throw new \yii\web\ForbiddenHttpException('You do not have permission to upload files.');
                    }
                    
                    // Set uploader to current user if not set
                    if (!$this->uploader_id) {
                        $this->uploader_id = $user->id;
                    }
                    
                    // Set tenant to current user's tenant if not set
                    if (!$this->tenant_id) {
                        $this->tenant_id = $user->tenant_id;
                    }
                } else {
                    // Check if user can edit this file
                    if (!$this->canEdit($user)) {
                        throw new \yii\web\ForbiddenHttpException('You do not have permission to edit this file.');
                    }
                }
            }
            
            return true;
        }
        return false;
    }

    /**
     * {@inheritdoc}
     */
    public function beforeDelete()
    {
        if (parent::beforeDelete()) {
            // Skip permission validation in console applications
            if (Yii::$app instanceof \yii\console\Application) {
                return true;
            }
            
            // Validate permissions before deleting
            $user = Yii::$app->user->identity;
            
            if ($user && !$this->canDelete($user)) {
                throw new \yii\web\ForbiddenHttpException('You do not have permission to delete this file.');
            }
            
            // Delete physical file when model is deleted
            $this->deletePhysicalFile();
            return true;
        }
        return false;
    }

    /**
     * Gets files accessible by user based on permissions
     *
     * @param User $user
     * @return \yii\db\ActiveQuery
     */
    public static function getAccessibleFiles($user)
    {
        $query = static::find()->where(['tenant_id' => $user->tenant_id]);
        
        // All users with viewFiles permission can see all files in their tenant
        if ($user->canViewFiles()) {
            return $query;
        }
        
        // If no file viewing permission, return empty query
        return $query->where('1=0');
    }

    /**
     * Validates file upload permissions and constraints
     *
     * @param UploadedFile $uploadedFile
     * @param User $user
     * @return array Array of validation errors, empty if valid
     */
    public static function validateUpload(UploadedFile $uploadedFile, $user)
    {
        $errors = [];
        
        // Check if user has permission to upload files
        if (!$user->canManageFilesRBAC()) {
            $errors[] = 'You do not have permission to upload files.';
            return $errors;
        }
        
        // Check file size
        if ($uploadedFile->size > self::MAX_FILE_SIZE) {
            $errors[] = 'File size exceeds maximum allowed size of ' . self::getMaxSizeHuman() . '.';
        }
        
        // Check MIME type
        $allowedTypes = self::getAllowedTypes();
        if (!in_array($uploadedFile->type, $allowedTypes)) {
            $errors[] = 'File type not allowed. Allowed types: ' . implode(', ', $allowedTypes);
        }
        
        // Check for dangerous file extensions
        $dangerousExtensions = ['exe', 'bat', 'cmd', 'com', 'pif', 'scr', 'vbs', 'js', 'jar', 'php', 'asp'];
        $extension = strtolower(pathinfo($uploadedFile->name, PATHINFO_EXTENSION));
        
        if (in_array($extension, $dangerousExtensions)) {
            $errors[] = 'File extension not allowed for security reasons.';
        }
        
        return $errors;
    }
}
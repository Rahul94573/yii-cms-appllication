<?php

namespace common\components;

use Yii;
use yii\base\Component;
use yii\base\InvalidArgumentException;
use yii\web\UploadedFile;
use yii\helpers\FileHelper;
use yii\helpers\Url;
use common\models\File;

/**
 * FileManager component handles file upload operations with tenant isolation.
 * 
 * This component:
 * - Handles file upload operations
 * - Implements file validation, storage, and URL generation
 * - Adds support for tenant-specific file organization
 */
class FileManager extends Component
{
    /**
     * @var string Base upload directory relative to web root
     */
    public $uploadPath = '@webroot/uploads';

    /**
     * @var string Base URL for uploaded files
     */
    public $uploadUrl = '@web/uploads';

    /**
     * @var array Allowed file extensions
     */
    public $allowedExtensions = [
        'jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', // Images
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', // Documents
        'txt', 'rtf', 'csv', // Text files
        'zip', 'rar', '7z', // Archives
        'mp4', 'avi', 'mov', 'wmv', 'flv', // Videos
        'mp3', 'wav', 'ogg', 'flac', // Audio
    ];

    /**
     * @var array Allowed MIME types
     */
    public $allowedMimeTypes = [
        'image/jpeg', 'image/png', 'image/gif', 'image/bmp', 'image/webp',
        'application/pdf',
        'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/plain', 'text/rtf', 'text/csv',
        'application/zip', 'application/x-rar-compressed', 'application/x-7z-compressed',
        'video/mp4', 'video/x-msvideo', 'video/quicktime', 'video/x-ms-wmv', 'video/x-flv',
        'audio/mpeg', 'audio/wav', 'audio/ogg', 'audio/flac',
    ];

    /**
     * @var int Maximum file size in bytes (default: 10MB)
     */
    public $maxFileSize = 10485760;

    /**
     * @var array Image extensions for thumbnail generation
     */
    public $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];

    /**
     * Upload a file
     * @param UploadedFile $uploadedFile
     * @param array $options Additional options
     * @return File|null
     * @throws \Exception
     */
    public function upload($uploadedFile, $options = [])
    {
        if (!$uploadedFile instanceof UploadedFile) {
            throw new InvalidArgumentException('Invalid uploaded file.');
        }

        // Validate file
        $this->validateFile($uploadedFile);

        // Get current tenant ID
        $tenantId = $this->getCurrentTenantId();
        if ($tenantId === null) {
            throw new \Exception('No tenant context available for file upload.');
        }

        // Generate unique filename
        $extension = strtolower($uploadedFile->getExtension());
        $filename = $this->generateUniqueFilename($extension);

        // Create tenant-specific directory
        $tenantDir = $this->getTenantDirectory($tenantId);
        $this->ensureDirectoryExists($tenantDir);

        // Full file path
        $filePath = $tenantDir . DIRECTORY_SEPARATOR . $filename;

        // Save file
        if (!$uploadedFile->saveAs($filePath)) {
            throw new \Exception('Failed to save uploaded file.');
        }

        // Create File model
        $file = new File();
        $file->tenant_id = $tenantId;
        $file->filename = $filename;
        $file->original_name = $uploadedFile->name;
        $file->mime_type = $uploadedFile->type;
        $file->size = $uploadedFile->size;
        $file->path = $this->getRelativePath($filePath);
        
        if (!Yii::$app->user->isGuest) {
            $file->uploader_id = Yii::$app->user->id;
        }

        if (!$file->save()) {
            // Clean up uploaded file if model save fails
            @unlink($filePath);
            throw new \Exception('Failed to save file record: ' . implode(', ', $file->getFirstErrors()));
        }

        // Generate thumbnail for images
        if ($this->isImage($extension)) {
            $this->generateThumbnail($filePath, $options);
        }

        return $file;
    }

    /**
     * Validate uploaded file
     * @param UploadedFile $uploadedFile
     * @throws \Exception
     */
    public function validateFile($uploadedFile)
    {
        // Check file size
        if ($uploadedFile->size > $this->maxFileSize) {
            throw new \Exception('File size exceeds maximum allowed size of ' . $this->formatFileSize($this->maxFileSize) . '.');
        }

        // Check file extension
        $extension = strtolower($uploadedFile->getExtension());
        if (!in_array($extension, $this->allowedExtensions)) {
            throw new \Exception('File type "' . $extension . '" is not allowed.');
        }

        // Check MIME type
        if (!in_array($uploadedFile->type, $this->allowedMimeTypes)) {
            throw new \Exception('MIME type "' . $uploadedFile->type . '" is not allowed.');
        }

        // Additional security checks
        $this->performSecurityChecks($uploadedFile);
    }

    /**
     * Perform additional security checks on uploaded file
     * @param UploadedFile $uploadedFile
     * @throws \Exception
     */
    protected function performSecurityChecks($uploadedFile)
    {
        // Check for executable files
        $dangerousExtensions = ['php', 'phtml', 'php3', 'php4', 'php5', 'exe', 'bat', 'cmd', 'sh', 'js', 'html', 'htm'];
        $extension = strtolower($uploadedFile->getExtension());
        
        if (in_array($extension, $dangerousExtensions)) {
            throw new \Exception('Executable files are not allowed.');
        }

        // Check file content for images
        if ($this->isImage($extension)) {
            $imageInfo = @getimagesize($uploadedFile->tempName);
            if ($imageInfo === false) {
                throw new \Exception('Invalid image file.');
            }
        }
    }

    /**
     * Generate a unique filename
     * @param string $extension
     * @return string
     */
    protected function generateUniqueFilename($extension)
    {
        return uniqid() . '_' . time() . '.' . $extension;
    }

    /**
     * Get tenant-specific directory path
     * @param int $tenantId
     * @return string
     */
    protected function getTenantDirectory($tenantId)
    {
        $basePath = Yii::getAlias($this->uploadPath);
        return $basePath . DIRECTORY_SEPARATOR . 'tenant_' . $tenantId;
    }

    /**
     * Ensure directory exists
     * @param string $directory
     * @throws \Exception
     */
    protected function ensureDirectoryExists($directory)
    {
        if (!is_dir($directory)) {
            if (!FileHelper::createDirectory($directory, 0755)) {
                throw new \Exception('Failed to create upload directory.');
            }
        }
    }

    /**
     * Get relative path for storage
     * @param string $fullPath
     * @return string
     */
    protected function getRelativePath($fullPath)
    {
        $basePath = Yii::getAlias($this->uploadPath);
        return str_replace($basePath . DIRECTORY_SEPARATOR, '', $fullPath);
    }

    /**
     * Get URL for a file
     * @param File $file
     * @return string
     */
    public function getFileUrl($file)
    {
        $baseUrl = Yii::getAlias($this->uploadUrl);
        return $baseUrl . '/' . str_replace(DIRECTORY_SEPARATOR, '/', $file->path);
    }

    /**
     * Get thumbnail URL for an image file
     * @param File $file
     * @return string|null
     */
    public function getThumbnailUrl($file)
    {
        if (!$this->isImage(pathinfo($file->filename, PATHINFO_EXTENSION))) {
            return null;
        }

        $thumbnailPath = $this->getThumbnailPath($file);
        if (file_exists(Yii::getAlias($this->uploadPath) . DIRECTORY_SEPARATOR . $thumbnailPath)) {
            $baseUrl = Yii::getAlias($this->uploadUrl);
            return $baseUrl . '/' . str_replace(DIRECTORY_SEPARATOR, '/', $thumbnailPath);
        }

        return null;
    }

    /**
     * Delete a file
     * @param File $file
     * @return bool
     */
    public function deleteFile($file)
    {
        $fullPath = Yii::getAlias($this->uploadPath) . DIRECTORY_SEPARATOR . $file->path;
        
        // Delete main file
        if (file_exists($fullPath)) {
            @unlink($fullPath);
        }

        // Delete thumbnail if exists
        $thumbnailPath = $this->getThumbnailPath($file);
        $fullThumbnailPath = Yii::getAlias($this->uploadPath) . DIRECTORY_SEPARATOR . $thumbnailPath;
        if (file_exists($fullThumbnailPath)) {
            @unlink($fullThumbnailPath);
        }

        // Delete file record
        return $file->delete();
    }

    /**
     * Generate thumbnail for image
     * @param string $filePath
     * @param array $options
     */
    protected function generateThumbnail($filePath, $options = [])
    {
        $thumbnailWidth = isset($options['thumbnail_width']) ? $options['thumbnail_width'] : 200;
        $thumbnailHeight = isset($options['thumbnail_height']) ? $options['thumbnail_height'] : 200;

        try {
            $thumbnailPath = str_replace('.', '_thumb.', $filePath);
            
            // Simple thumbnail generation using GD
            $this->createThumbnail($filePath, $thumbnailPath, $thumbnailWidth, $thumbnailHeight);
        } catch (\Exception $e) {
            // Log error but don't fail the upload
            Yii::error('Failed to generate thumbnail: ' . $e->getMessage(), __CLASS__);
        }
    }

    /**
     * Create thumbnail using GD library
     * @param string $sourcePath
     * @param string $thumbnailPath
     * @param int $width
     * @param int $height
     */
    protected function createThumbnail($sourcePath, $thumbnailPath, $width, $height)
    {
        $imageInfo = getimagesize($sourcePath);
        if ($imageInfo === false) {
            return;
        }

        $sourceWidth = $imageInfo[0];
        $sourceHeight = $imageInfo[1];
        $mimeType = $imageInfo['mime'];

        // Create source image
        switch ($mimeType) {
            case 'image/jpeg':
                $sourceImage = imagecreatefromjpeg($sourcePath);
                break;
            case 'image/png':
                $sourceImage = imagecreatefrompng($sourcePath);
                break;
            case 'image/gif':
                $sourceImage = imagecreatefromgif($sourcePath);
                break;
            default:
                return;
        }

        if (!$sourceImage) {
            return;
        }

        // Calculate thumbnail dimensions
        $ratio = min($width / $sourceWidth, $height / $sourceHeight);
        $thumbnailWidth = intval($sourceWidth * $ratio);
        $thumbnailHeight = intval($sourceHeight * $ratio);

        // Create thumbnail
        $thumbnail = imagecreatetruecolor($thumbnailWidth, $thumbnailHeight);
        
        // Preserve transparency for PNG and GIF
        if ($mimeType === 'image/png' || $mimeType === 'image/gif') {
            imagealphablending($thumbnail, false);
            imagesavealpha($thumbnail, true);
            $transparent = imagecolorallocatealpha($thumbnail, 255, 255, 255, 127);
            imagefilledrectangle($thumbnail, 0, 0, $thumbnailWidth, $thumbnailHeight, $transparent);
        }

        imagecopyresampled($thumbnail, $sourceImage, 0, 0, 0, 0, $thumbnailWidth, $thumbnailHeight, $sourceWidth, $sourceHeight);

        // Save thumbnail
        switch ($mimeType) {
            case 'image/jpeg':
                imagejpeg($thumbnail, $thumbnailPath, 85);
                break;
            case 'image/png':
                imagepng($thumbnail, $thumbnailPath);
                break;
            case 'image/gif':
                imagegif($thumbnail, $thumbnailPath);
                break;
        }

        imagedestroy($sourceImage);
        imagedestroy($thumbnail);
    }

    /**
     * Get thumbnail path for a file
     * @param File $file
     * @return string
     */
    protected function getThumbnailPath($file)
    {
        return str_replace('.', '_thumb.', $file->path);
    }

    /**
     * Check if file extension is an image
     * @param string $extension
     * @return bool
     */
    protected function isImage($extension)
    {
        return in_array(strtolower($extension), $this->imageExtensions);
    }

    /**
     * Format file size for display
     * @param int $bytes
     * @return string
     */
    public function formatFileSize($bytes)
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= (1 << (10 * $pow));
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }

    /**
     * Get current tenant ID
     * @return int|null
     */
    protected function getCurrentTenantId()
    {
        if (Yii::$app->has('tenantManager')) {
            return Yii::$app->tenantManager->getCurrentTenantId();
        }

        if (!Yii::$app->user->isGuest && property_exists(Yii::$app->user->identity, 'tenant_id')) {
            return Yii::$app->user->identity->tenant_id;
        }

        return null;
    }

    /**
     * Get files for current tenant
     * @param array $conditions Additional query conditions
     * @return \yii\db\ActiveQuery
     */
    public function getTenantFiles($conditions = [])
    {
        $tenantId = $this->getCurrentTenantId();
        if ($tenantId === null) {
            return File::find()->where('1=0'); // Return empty query
        }

        $query = File::find()->where(['tenant_id' => $tenantId]);
        
        if (!empty($conditions)) {
            $query->andWhere($conditions);
        }

        return $query;
    }
}
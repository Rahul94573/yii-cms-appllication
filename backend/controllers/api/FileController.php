<?php

namespace backend\controllers\api;

use Yii;
use yii\rest\ActiveController;
use yii\web\Response;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\UploadedFile;
use yii\filters\Cors;
use yii\data\ActiveDataProvider;
use yii\helpers\FileHelper;
use common\models\File;
use common\components\JwtAuth;

/**
 * File Management API Controller
 * 
 * Handles file upload, management, and serving with tenant isolation,
 * file validation, and metadata handling.
 */
class FileController extends ActiveController
{
    public $modelClass = 'common\models\File';

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        
        // Enable CORS for API access
        $behaviors['corsFilter'] = [
            'class' => Cors::class,
            'cors' => [
                'Origin' => ['*'],
                'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'],
                'Access-Control-Request-Headers' => ['*'],
                'Access-Control-Allow-Credentials' => true,
                'Access-Control-Max-Age' => 86400,
            ],
        ];

        // Set response format to JSON
        $behaviors['contentNegotiator']['formats']['application/json'] = Response::FORMAT_JSON;
        
        // Configure JWT authentication
        $behaviors['authenticator'] = [
            'class' => JwtAuth::class,
            'except' => ['options'], // Allow OPTIONS without authentication
        ];

        return $behaviors;
    }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        $actions = parent::actions();
        
        // Disable default actions to implement custom logic
        unset($actions['index'], $actions['view'], $actions['create'], $actions['update'], $actions['delete']);
        
        return $actions;
    }

    /**
     * {@inheritdoc}
     */
    protected function verbs()
    {
        return [
            'index' => ['GET'],
            'view' => ['GET'],
            'create' => ['POST'],
            'delete' => ['DELETE'],
        ];
    }

    /**
     * List files within current tenant
     * 
     * @return ActiveDataProvider
     * @throws ForbiddenHttpException
     */
    public function actionIndex()
    {
        $currentUser = Yii::$app->user->identity;
        
        // Check if user can view files
        if (!$currentUser->canViewFiles()) {
            throw new ForbiddenHttpException('You do not have permission to view files');
        }

        $query = File::find()
            ->where(['tenant_id' => $currentUser->tenant_id])
            ->with(['uploader', 'tenant']);

        // Filter by MIME type if provided
        $mimeType = Yii::$app->request->get('mime_type');
        if ($mimeType) {
            $query->andWhere(['like', 'mime_type', $mimeType]);
        }

        // Filter by uploader if provided and user has permission
        $uploaderId = Yii::$app->request->get('uploader_id');
        if ($uploaderId && $currentUser->canManageFilesRBAC()) {
            $query->andWhere(['uploader_id' => $uploaderId]);
        } elseif (!$currentUser->canManageFilesRBAC()) {
            // Non-managers can only see their own files
            $query->andWhere(['uploader_id' => $currentUser->id]);
        }

        return new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => Yii::$app->request->get('per-page', 20),
            ],
            'sort' => [
                'defaultOrder' => ['created_at' => SORT_DESC],
            ],
        ]);
    }

    /**
     * View file details
     * 
     * @param integer $id File ID
     * @return array File data
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionView($id)
    {
        $currentUser = Yii::$app->user->identity;
        $file = $this->findModel($id);

        // Check if user can view this file
        if (!$this->canAccessFile($currentUser, $file, 'view')) {
            throw new ForbiddenHttpException('You do not have permission to view this file');
        }

        return [
            'success' => true,
            'data' => [
                'id' => $file->id,
                'filename' => $file->filename,
                'original_name' => $file->original_name,
                'mime_type' => $file->mime_type,
                'size' => $file->size,
                'path' => $file->path,
                'url' => $this->generateFileUrl($file),
                'uploader_id' => $file->uploader_id,
                'tenant_id' => $file->tenant_id,
                'created_at' => $file->created_at,
                'uploader' => $file->uploader ? [
                    'id' => $file->uploader->id,
                    'username' => $file->uploader->username,
                    'email' => $file->uploader->email,
                ] : null,
                'tenant' => $file->tenant ? [
                    'id' => $file->tenant->id,
                    'name' => $file->tenant->name,
                    'domain' => $file->tenant->domain,
                ] : null,
            ]
        ];
    }

    /**
     * Upload new file
     * 
     * @return array Upload response
     * @throws BadRequestHttpException
     * @throws ForbiddenHttpException
     */
    public function actionCreate()
    {
        $currentUser = Yii::$app->user->identity;
        
        // Check if user can manage files
        if (!$currentUser->canManageFilesRBAC()) {
            throw new ForbiddenHttpException('You do not have permission to upload files');
        }

        $uploadedFile = UploadedFile::getInstanceByName('file');
        
        if (!$uploadedFile) {
            throw new BadRequestHttpException('No file uploaded');
        }

        // Validate file
        $this->validateFile($uploadedFile);

        $file = new File();
        
        // Set tenant and uploader context
        $file->tenant_id = $currentUser->tenant_id;
        $file->uploader_id = $currentUser->id;
        
        // Set file metadata
        $file->original_name = $uploadedFile->name;
        $file->mime_type = $uploadedFile->type;
        $file->size = $uploadedFile->size;
        
        // Generate unique filename
        $file->filename = $this->generateUniqueFilename($uploadedFile->name, $currentUser->tenant_id);
        
        // Set file path
        $file->path = $this->generateFilePath($file->filename, $currentUser->tenant_id);

        // Create upload directory if it doesn't exist
        $uploadDir = dirname(Yii::getAlias('@backend/web') . '/' . $file->path);
        if (!is_dir($uploadDir)) {
            FileHelper::createDirectory($uploadDir, 0755, true);
        }

        // Save file to disk
        $fullPath = Yii::getAlias('@backend/web') . '/' . $file->path;
        if (!$uploadedFile->saveAs($fullPath)) {
            throw new BadRequestHttpException('Failed to save file to disk');
        }

        // Save file record to database
        if ($file->save()) {
            return [
                'success' => true,
                'message' => 'File uploaded successfully',
                'data' => [
                    'id' => $file->id,
                    'filename' => $file->filename,
                    'original_name' => $file->original_name,
                    'mime_type' => $file->mime_type,
                    'size' => $file->size,
                    'path' => $file->path,
                    'url' => $this->generateFileUrl($file),
                    'uploader_id' => $file->uploader_id,
                    'tenant_id' => $file->tenant_id,
                    'created_at' => $file->created_at,
                ]
            ];
        } else {
            // Clean up file if database save failed
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
            throw new BadRequestHttpException('Failed to save file record: ' . implode(', ', $file->getFirstErrors()));
        }
    }

    /**
     * Delete file
     * 
     * @param integer $id File ID
     * @return array Deletion response
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionDelete($id)
    {
        $currentUser = Yii::$app->user->identity;
        $file = $this->findModel($id);

        // Check if user can manage this file
        if (!$this->canAccessFile($currentUser, $file, 'manage')) {
            throw new ForbiddenHttpException('You do not have permission to delete this file');
        }

        // Delete physical file
        $fullPath = Yii::getAlias('@backend/web') . '/' . $file->path;
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }

        // Delete database record
        if ($file->delete()) {
            return [
                'success' => true,
                'message' => 'File deleted successfully'
            ];
        } else {
            throw new BadRequestHttpException('Failed to delete file record');
        }
    }

    /**
     * Handle OPTIONS requests for CORS
     * 
     * @return array Empty response for preflight requests
     */
    public function actionOptions()
    {
        return [];
    }

    /**
     * Find file model within tenant context
     * 
     * @param integer $id File ID
     * @return File File model
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        $currentUser = Yii::$app->user->identity;
        
        $file = File::findOne([
            'id' => $id,
            'tenant_id' => $currentUser->tenant_id,
        ]);
        
        if ($file === null) {
            throw new NotFoundHttpException('File not found');
        }
        
        return $file;
    }

    /**
     * Check if user can access file for specific action
     * 
     * @param \common\models\User $user Current user
     * @param File $file File model
     * @param string $action Action type (view, manage)
     * @return bool Whether user can access file
     */
    protected function canAccessFile($user, $file, $action)
    {
        switch ($action) {
            case 'view':
                // Users can view files if they have view permission
                return $user->canViewFiles();
                
            case 'manage':
                // Admins can manage all files, editors can manage their own
                return $user->canManageFilesRBAC() && 
                       ($user->isAdmin() || $file->uploader_id === $user->id);
                       
            default:
                return false;
        }
    }

    /**
     * Validate uploaded file
     * 
     * @param UploadedFile $file Uploaded file
     * @throws BadRequestHttpException
     */
    protected function validateFile($file)
    {
        // Check file size (10MB limit)
        $maxSize = 10 * 1024 * 1024; // 10MB
        if ($file->size > $maxSize) {
            throw new BadRequestHttpException('File size exceeds maximum allowed size of 10MB');
        }

        // Check allowed MIME types
        $allowedMimeTypes = [
            // Images
            'image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp',
            // Documents
            'application/pdf', 'application/msword', 
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            // Text files
            'text/plain', 'text/csv',
            // Archives
            'application/zip', 'application/x-rar-compressed',
        ];

        if (!in_array($file->type, $allowedMimeTypes)) {
            throw new BadRequestHttpException('File type not allowed: ' . $file->type);
        }

        // Check file extension
        $allowedExtensions = [
            'jpg', 'jpeg', 'png', 'gif', 'webp',
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
            'txt', 'csv', 'zip', 'rar'
        ];

        $extension = strtolower(pathinfo($file->name, PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions)) {
            throw new BadRequestHttpException('File extension not allowed: ' . $extension);
        }

        // Additional security checks
        if (empty($file->name) || strpos($file->name, '..') !== false) {
            throw new BadRequestHttpException('Invalid file name');
        }
    }

    /**
     * Generate unique filename
     * 
     * @param string $originalName Original filename
     * @param integer $tenantId Tenant ID
     * @return string Unique filename
     */
    protected function generateUniqueFilename($originalName, $tenantId)
    {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $basename = pathinfo($originalName, PATHINFO_FILENAME);
        
        // Sanitize basename
        $basename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $basename);
        
        // Generate unique filename
        $timestamp = time();
        $random = Yii::$app->security->generateRandomString(8);
        
        return $basename . '_' . $timestamp . '_' . $random . '.' . $extension;
    }

    /**
     * Generate file path for tenant
     * 
     * @param string $filename Filename
     * @param integer $tenantId Tenant ID
     * @return string File path
     */
    protected function generateFilePath($filename, $tenantId)
    {
        $year = date('Y');
        $month = date('m');
        
        return "uploads/tenant_{$tenantId}/{$year}/{$month}/{$filename}";
    }

    /**
     * Generate public URL for file
     * 
     * @param File $file File model
     * @return string File URL
     */
    protected function generateFileUrl($file)
    {
        $baseUrl = Yii::$app->request->hostInfo;
        return $baseUrl . '/' . $file->path;
    }
}
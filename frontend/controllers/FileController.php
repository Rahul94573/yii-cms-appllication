<?php

namespace frontend\controllers;

use Yii;
use common\models\File;
use common\models\FileSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\UploadedFile;
use yii\web\Response;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\helpers\Json;

/**
 * FileController implements the CRUD actions for File model.
 */
class FileController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                    'upload-single' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all File models.
     *
     * @return string
     */
    public function actionIndex()
    {
        $user = Yii::$app->user->identity;
        
        // Check if user can view files
        if (!$user->canViewFiles()) {
            throw new ForbiddenHttpException('You do not have permission to view files.');
        }

        $searchModel = new FileSearch();
        $searchModel->tenant_id = $user->tenant_id; // Ensure tenant isolation
        $dataProvider = $searchModel->search($this->request->queryParams);

        // Calculate file statistics
        $totalFiles = File::find()->where(['tenant_id' => $user->tenant_id])->count();
        $imageFiles = File::find()
            ->where(['tenant_id' => $user->tenant_id])
            ->andWhere(['like', 'mime_type', 'image/%', false])
            ->count();
        $documentFiles = File::find()
            ->where(['tenant_id' => $user->tenant_id])
            ->andWhere(['like', 'mime_type', 'application/%', false])
            ->count();
        $totalSize = File::find()->where(['tenant_id' => $user->tenant_id])->sum('size') ?: 0;

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'totalFiles' => $totalFiles,
            'imageFiles' => $imageFiles,
            'documentFiles' => $documentFiles,
            'totalSize' => $totalSize,
        ]);
    }

    /**
     * Displays a single File model.
     * @param int $id ID
     * @return string
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        
        if (!$model->canView()) {
            throw new ForbiddenHttpException('You do not have permission to view this file.');
        }

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new File model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return string|\yii\web\Response
     */
    public function actionCreate()
    {
        $user = Yii::$app->user->identity;
        
        if (!$user->canManageFilesRBAC()) {
            throw new ForbiddenHttpException('You do not have permission to upload files.');
        }

        $model = new File();
        $model->tenant_id = $user->tenant_id;
        $model->uploader_id = $user->id;

        if ($this->request->isPost) {
            $uploadedFile = UploadedFile::getInstance($model, 'file');
            
            if ($uploadedFile) {
                $fileModel = File::createFromUpload($uploadedFile, $user->tenant_id, $user->id);
                
                if ($fileModel && $this->saveUploadedFile($uploadedFile, $fileModel)) {
                    if ($fileModel->save()) {
                        Yii::$app->session->setFlash('success', 'File uploaded successfully.');
                        return $this->redirect(['view', 'id' => $fileModel->id]);
                    }
                }
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing File model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param int $id ID
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        
        if (!$model->canEdit()) {
            throw new ForbiddenHttpException('You do not have permission to edit this file.');
        }

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'File updated successfully.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing File model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param int $id ID
     * @return \yii\web\Response
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        
        if (!$model->canDelete()) {
            throw new ForbiddenHttpException('You do not have permission to delete this file.');
        }

        $model->delete();
        Yii::$app->session->setFlash('success', 'File deleted successfully.');

        return $this->redirect(['index']);
    }

    /**
     * Download a file
     * @param int $id
     * @return \yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionDownload($id)
    {
        $model = $this->findModel($id);
        
        if (!$model->canDownload()) {
            throw new ForbiddenHttpException('You do not have permission to download this file.');
        }

        $filePath = $model->getFullPath();
        
        if (!file_exists($filePath)) {
            throw new NotFoundHttpException('File not found on disk.');
        }

        return Yii::$app->response->sendFile($filePath, $model->original_name);
    }

    /**
     * File upload page
     * @return string
     */
    public function actionUpload()
    {
        $user = Yii::$app->user->identity;
        
        if (!$user->canManageFilesRBAC()) {
            throw new ForbiddenHttpException('You do not have permission to upload files.');
        }

        return $this->render('upload');
    }



    /**
     * AJAX file upload endpoint
     * @return array
     */
    public function actionUploadSingle()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $user = Yii::$app->user->identity;
        
        if (!$user->canManageFilesRBAC()) {
            return [
                'success' => false,
                'message' => 'You do not have permission to upload files.'
            ];
        }

        $uploadedFile = UploadedFile::getInstanceByName('file');
        
        if (!$uploadedFile) {
            return [
                'success' => false,
                'message' => 'No file uploaded.'
            ];
        }

        // Validate file
        $errors = File::validateUpload($uploadedFile, $user);
        if (!empty($errors)) {
            return [
                'success' => false,
                'message' => implode(' ', $errors)
            ];
        }

        $fileModel = File::createFromUpload($uploadedFile, $user->tenant_id, $user->id);
        
        if (!$fileModel) {
            return [
                'success' => false,
                'message' => 'Failed to create file model.'
            ];
        }

        if ($this->saveUploadedFile($uploadedFile, $fileModel)) {
            if ($fileModel->save()) {
                return [
                    'success' => true,
                    'message' => 'File uploaded successfully.',
                    'file' => [
                        'id' => $fileModel->id,
                        'name' => $fileModel->original_name,
                        'size' => $fileModel->size,
                        'url' => $fileModel->getUrl(),
                        'type' => $fileModel->mime_type,
                    ]
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Failed to save file: ' . implode(', ', $fileModel->getFirstErrors())
                ];
            }
        }

        return [
            'success' => false,
            'message' => 'Failed to save uploaded file.'
        ];
    }

    /**
     * File browser for content editor
     * @return string
     */
    public function actionBrowse()
    {
        $user = Yii::$app->user->identity;
        
        if (!$user->canViewFiles()) {
            throw new ForbiddenHttpException('You do not have permission to browse files.');
        }

        $searchModel = new FileSearch();
        $searchModel->tenant_id = $user->tenant_id;
        $dataProvider = $searchModel->search($this->request->queryParams);
        $dataProvider->pagination->pageSize = 20;

        if ($this->request->isAjax) {
            return $this->renderAjax('browse', [
                'searchModel' => $searchModel,
                'dataProvider' => $dataProvider,
            ]);
        }

        return $this->render('browse', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Finds the File model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param int $id ID
     * @return File the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        $user = Yii::$app->user->identity;
        
        if (($model = File::find()->where(['id' => $id, 'tenant_id' => $user->tenant_id])->one()) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested file does not exist.');
    }

    /**
     * Save uploaded file to disk
     * @param UploadedFile $uploadedFile
     * @param File $fileModel
     * @return bool
     */
    protected function saveUploadedFile(UploadedFile $uploadedFile, File $fileModel)
    {
        $uploadPath = Yii::getAlias('@webroot') . '/' . dirname($fileModel->path);
        
        // Create directory if it doesn't exist
        if (!is_dir($uploadPath)) {
            if (!mkdir($uploadPath, 0755, true)) {
                return false;
            }
        }

        $fullPath = $fileModel->getFullPath();
        
        return $uploadedFile->saveAs($fullPath);
    }
}
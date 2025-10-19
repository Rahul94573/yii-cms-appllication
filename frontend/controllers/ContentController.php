<?php

namespace frontend\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\ForbiddenHttpException;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\data\ActiveDataProvider;
use yii\web\Response;
use common\models\Content;
use common\models\ContentSearch;

/**
 * ContentController implements the CRUD actions for Content model.
 */
class ContentController extends Controller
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
                    'publish' => ['POST'],
                    'unpublish' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all Content models.
     * @return mixed
     */
    public function actionIndex()
    {
        $user = Yii::$app->user->identity;
        
        // Check if user can view content
        if (!$user->canViewContent()) {
            throw new ForbiddenHttpException('You do not have permission to view content.');
        }

        $searchModel = new ContentSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, $user);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Content model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
        
        if (!$model->canView()) {
            throw new ForbiddenHttpException('You do not have permission to view this content.');
        }

        return $this->render('view', [
            'model' => $model,
        ]);
    }

    /**
     * Creates a new Content model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $user = Yii::$app->user->identity;
        
        if (!$user->canManageContent()) {
            throw new ForbiddenHttpException('You do not have permission to create content.');
        }

        $model = new Content();
        $model->tenant_id = $user->tenant_id;
        $model->author_id = $user->id;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Content created successfully.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Content model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        
        if (!$model->canEdit()) {
            throw new ForbiddenHttpException('You do not have permission to edit this content.');
        }

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Content updated successfully.');
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    /**
     * Deletes an existing Content model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        
        if (!$model->canDelete()) {
            throw new ForbiddenHttpException('You do not have permission to delete this content.');
        }

        $model->delete();
        Yii::$app->session->setFlash('success', 'Content deleted successfully.');

        return $this->redirect(['index']);
    }

    /**
     * Publishes content
     * @param integer $id
     * @return mixed
     */
    public function actionPublish($id)
    {
        $model = $this->findModel($id);
        
        if (!$model->canPublish()) {
            throw new ForbiddenHttpException('You do not have permission to publish this content.');
        }

        if ($model->publish()) {
            Yii::$app->session->setFlash('success', 'Content published successfully.');
        } else {
            Yii::$app->session->setFlash('error', 'Failed to publish content.');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Unpublishes content
     * @param integer $id
     * @return mixed
     */
    public function actionUnpublish($id)
    {
        $model = $this->findModel($id);
        
        if (!$model->canPublish()) {
            throw new ForbiddenHttpException('You do not have permission to unpublish this content.');
        }

        if ($model->unpublish()) {
            Yii::$app->session->setFlash('success', 'Content unpublished successfully.');
        } else {
            Yii::$app->session->setFlash('error', 'Failed to unpublish content.');
        }

        return $this->redirect(['view', 'id' => $model->id]);
    }

    /**
     * Preview content
     * @param integer $id
     * @return mixed
     */
    public function actionPreview($id)
    {
        $model = $this->findModel($id);
        
        if (!$model->canView()) {
            throw new ForbiddenHttpException('You do not have permission to preview this content.');
        }

        $this->layout = 'preview'; // Use a clean layout for preview
        
        return $this->render('preview', [
            'model' => $model,
        ]);
    }

    /**
     * Auto-save content via AJAX
     * @return array
     */
    public function actionAutoSave()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        
        $id = Yii::$app->request->post('id');
        $title = Yii::$app->request->post('title');
        $body = Yii::$app->request->post('body');
        $excerpt = Yii::$app->request->post('excerpt');
        
        if ($id) {
            $model = $this->findModel($id);
            if (!$model->canEdit()) {
                return ['success' => false, 'message' => 'Permission denied'];
            }
        } else {
            $user = Yii::$app->user->identity;
            if (!$user->canManageContent()) {
                return ['success' => false, 'message' => 'Permission denied'];
            }
            
            $model = new Content();
            $model->tenant_id = $user->tenant_id;
            $model->author_id = $user->id;
            $model->status = Content::STATUS_DRAFT;
        }
        
        $model->title = $title;
        $model->body = $body;
        $model->excerpt = $excerpt;
        
        if ($model->save()) {
            return [
                'success' => true,
                'id' => $model->id,
                'message' => 'Auto-saved at ' . date('H:i:s')
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Auto-save failed: ' . implode(', ', $model->getFirstErrors())
            ];
        }
    }

    /**
     * Finds the Content model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return Content the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        $user = Yii::$app->user->identity;
        
        // Find content within user's tenant
        if (($model = Content::find()->where(['id' => $id, 'tenant_id' => $user->tenant_id])->one()) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('The requested content does not exist.');
    }
}
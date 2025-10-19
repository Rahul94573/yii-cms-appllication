<?php

namespace backend\controllers\api;

use Yii;
use yii\rest\ActiveController;
use yii\web\Response;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\Cors;
use yii\data\ActiveDataProvider;
use yii\helpers\Html;
use common\models\Content;
use common\components\JwtAuth;

/**
 * Content Management API Controller
 * 
 * Handles CRUD operations for content management with tenant isolation,
 * rich text content validation, and content status workflow.
 */
class ContentController extends ActiveController
{
    public $modelClass = 'common\models\Content';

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
            'update' => ['PUT', 'PATCH'],
            'delete' => ['DELETE'],
        ];
    }

    /**
     * List content within current tenant
     * 
     * @return ActiveDataProvider
     * @throws ForbiddenHttpException
     */
    public function actionIndex()
    {
        $currentUser = Yii::$app->user->identity;
        
        // Check if user can view content
        if (!$currentUser->canViewContent()) {
            throw new ForbiddenHttpException('You do not have permission to view content');
        }

        $query = Content::find()
            ->where(['tenant_id' => $currentUser->tenant_id])
            ->with(['author', 'tenant']);

        // Filter by status if provided
        $status = Yii::$app->request->get('status');
        if ($status && in_array($status, [Content::STATUS_DRAFT, Content::STATUS_PUBLISHED, Content::STATUS_ARCHIVED])) {
            $query->andWhere(['status' => $status]);
        }

        // Filter by author if provided and user has permission
        $authorId = Yii::$app->request->get('author_id');
        if ($authorId && $currentUser->canManageContentRBAC()) {
            $query->andWhere(['author_id' => $authorId]);
        } elseif (!$currentUser->canManageContentRBAC()) {
            // Non-managers can only see their own content
            $query->andWhere(['author_id' => $currentUser->id]);
        }

        return new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => Yii::$app->request->get('per-page', 20),
            ],
            'sort' => [
                'defaultOrder' => ['updated_at' => SORT_DESC],
            ],
        ]);
    }

    /**
     * View content details
     * 
     * @param integer $id Content ID
     * @return array Content data
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionView($id)
    {
        $currentUser = Yii::$app->user->identity;
        $content = $this->findModel($id);

        // Check if user can view this content
        if (!$this->canAccessContent($currentUser, $content, 'view')) {
            throw new ForbiddenHttpException('You do not have permission to view this content');
        }

        return [
            'success' => true,
            'data' => [
                'id' => $content->id,
                'title' => $content->title,
                'slug' => $content->slug,
                'body' => $content->body,
                'excerpt' => $content->excerpt,
                'status' => $content->status,
                'author_id' => $content->author_id,
                'tenant_id' => $content->tenant_id,
                'created_at' => $content->created_at,
                'updated_at' => $content->updated_at,
                'author' => $content->author ? [
                    'id' => $content->author->id,
                    'username' => $content->author->username,
                    'email' => $content->author->email,
                ] : null,
                'tenant' => $content->tenant ? [
                    'id' => $content->tenant->id,
                    'name' => $content->tenant->name,
                    'domain' => $content->tenant->domain,
                ] : null,
            ]
        ];
    }

    /**
     * Create new content
     * 
     * @return array Creation response
     * @throws BadRequestHttpException
     * @throws ForbiddenHttpException
     */
    public function actionCreate()
    {
        $currentUser = Yii::$app->user->identity;
        
        // Check if user can manage content
        if (!$currentUser->canManageContentRBAC()) {
            throw new ForbiddenHttpException('You do not have permission to create content');
        }

        $request = Yii::$app->request;
        $content = new Content();
        
        // Set tenant and author context
        $content->tenant_id = $currentUser->tenant_id;
        $content->author_id = $currentUser->id;
        
        // Load content data from request
        $content->title = $request->post('title');
        $content->slug = $request->post('slug');
        $content->body = $this->sanitizeRichText($request->post('body'));
        $content->excerpt = $request->post('excerpt');
        $content->status = $request->post('status', Content::STATUS_DRAFT);

        // Generate slug if not provided
        if (empty($content->slug) && !empty($content->title)) {
            $content->slug = $this->generateSlug($content->title, $content->tenant_id);
        }

        // Validate status transition
        if (!$this->canSetStatus($currentUser, $content->status)) {
            throw new ForbiddenHttpException('You do not have permission to set this status');
        }

        if ($content->save()) {
            return [
                'success' => true,
                'message' => 'Content created successfully',
                'data' => [
                    'id' => $content->id,
                    'title' => $content->title,
                    'slug' => $content->slug,
                    'body' => $content->body,
                    'excerpt' => $content->excerpt,
                    'status' => $content->status,
                    'author_id' => $content->author_id,
                    'tenant_id' => $content->tenant_id,
                    'created_at' => $content->created_at,
                ]
            ];
        } else {
            throw new BadRequestHttpException('Failed to create content: ' . implode(', ', $content->getFirstErrors()));
        }
    }

    /**
     * Update existing content
     * 
     * @param integer $id Content ID
     * @return array Update response
     * @throws NotFoundHttpException
     * @throws BadRequestHttpException
     * @throws ForbiddenHttpException
     */
    public function actionUpdate($id)
    {
        $currentUser = Yii::$app->user->identity;
        $content = $this->findModel($id);

        // Check if user can manage this content
        if (!$this->canAccessContent($currentUser, $content, 'manage')) {
            throw new ForbiddenHttpException('You do not have permission to update this content');
        }

        $request = Yii::$app->request;
        
        // Update content fields
        if ($request->post('title') !== null) {
            $content->title = $request->post('title');
        }
        
        if ($request->post('slug') !== null) {
            $content->slug = $request->post('slug');
        }
        
        if ($request->post('body') !== null) {
            $content->body = $this->sanitizeRichText($request->post('body'));
        }
        
        if ($request->post('excerpt') !== null) {
            $content->excerpt = $request->post('excerpt');
        }
        
        // Handle status changes with validation
        if ($request->post('status') !== null) {
            $newStatus = $request->post('status');
            if (!$this->canChangeStatus($currentUser, $content, $newStatus)) {
                throw new ForbiddenHttpException('You do not have permission to change status to: ' . $newStatus);
            }
            $content->status = $newStatus;
        }

        // Generate slug if title changed and slug is empty
        if (empty($content->slug) && !empty($content->title)) {
            $content->slug = $this->generateSlug($content->title, $content->tenant_id, $content->id);
        }

        if ($content->save()) {
            return [
                'success' => true,
                'message' => 'Content updated successfully',
                'data' => [
                    'id' => $content->id,
                    'title' => $content->title,
                    'slug' => $content->slug,
                    'body' => $content->body,
                    'excerpt' => $content->excerpt,
                    'status' => $content->status,
                    'author_id' => $content->author_id,
                    'tenant_id' => $content->tenant_id,
                    'updated_at' => $content->updated_at,
                ]
            ];
        } else {
            throw new BadRequestHttpException('Failed to update content: ' . implode(', ', $content->getFirstErrors()));
        }
    }

    /**
     * Delete content
     * 
     * @param integer $id Content ID
     * @return array Deletion response
     * @throws NotFoundHttpException
     * @throws ForbiddenHttpException
     */
    public function actionDelete($id)
    {
        $currentUser = Yii::$app->user->identity;
        $content = $this->findModel($id);

        // Check if user can manage this content
        if (!$this->canAccessContent($currentUser, $content, 'manage')) {
            throw new ForbiddenHttpException('You do not have permission to delete this content');
        }

        if ($content->delete()) {
            return [
                'success' => true,
                'message' => 'Content deleted successfully'
            ];
        } else {
            throw new BadRequestHttpException('Failed to delete content');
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
     * Find content model within tenant context
     * 
     * @param integer $id Content ID
     * @return Content Content model
     * @throws NotFoundHttpException
     */
    protected function findModel($id)
    {
        $currentUser = Yii::$app->user->identity;
        
        $content = Content::findOne([
            'id' => $id,
            'tenant_id' => $currentUser->tenant_id,
        ]);
        
        if ($content === null) {
            throw new NotFoundHttpException('Content not found');
        }
        
        return $content;
    }

    /**
     * Check if user can access content for specific action
     * 
     * @param \common\models\User $user Current user
     * @param Content $content Content model
     * @param string $action Action type (view, manage)
     * @return bool Whether user can access content
     */
    protected function canAccessContent($user, $content, $action)
    {
        switch ($action) {
            case 'view':
                // Users can view published content or their own content
                if ($content->status === Content::STATUS_PUBLISHED) {
                    return $user->canViewContent();
                }
                return $user->canManageContentRBAC() || $content->author_id === $user->id;
                
            case 'manage':
                // Admins can manage all content, editors can manage their own
                return $user->canManageContentRBAC() && 
                       ($user->isAdmin() || $content->author_id === $user->id);
                       
            default:
                return false;
        }
    }

    /**
     * Check if user can set specific status
     * 
     * @param \common\models\User $user Current user
     * @param string $status Status to set
     * @return bool Whether user can set status
     */
    protected function canSetStatus($user, $status)
    {
        // Admins can set any status
        if ($user->isAdmin()) {
            return true;
        }
        
        // Editors can create drafts and publish their own content
        if ($user->isEditor()) {
            return in_array($status, [Content::STATUS_DRAFT, Content::STATUS_PUBLISHED]);
        }
        
        // Viewers cannot create content
        return false;
    }

    /**
     * Check if user can change content status
     * 
     * @param \common\models\User $user Current user
     * @param Content $content Content model
     * @param string $newStatus New status
     * @return bool Whether user can change status
     */
    protected function canChangeStatus($user, $content, $newStatus)
    {
        // Admins can change any status
        if ($user->isAdmin()) {
            return true;
        }
        
        // Editors can manage their own content status
        if ($user->isEditor() && $content->author_id === $user->id) {
            return in_array($newStatus, [Content::STATUS_DRAFT, Content::STATUS_PUBLISHED, Content::STATUS_ARCHIVED]);
        }
        
        return false;
    }

    /**
     * Sanitize rich text content
     * 
     * @param string $html Rich text HTML content
     * @return string Sanitized HTML content
     */
    protected function sanitizeRichText($html)
    {
        if (empty($html)) {
            return '';
        }
        
        // Allow common HTML tags for rich text content
        $allowedTags = '<p><br><strong><b><em><i><u><h1><h2><h3><h4><h5><h6><ul><ol><li><a><img><blockquote><code><pre>';
        
        // Strip dangerous tags and attributes
        $html = strip_tags($html, $allowedTags);
        
        // Additional XSS protection
        $html = Html::encode($html);
        $html = Html::decode($html); // Decode safe entities back
        
        return $html;
    }

    /**
     * Generate unique slug for content
     * 
     * @param string $title Content title
     * @param integer $tenantId Tenant ID
     * @param integer $excludeId Content ID to exclude from uniqueness check
     * @return string Generated slug
     */
    protected function generateSlug($title, $tenantId, $excludeId = null)
    {
        // Basic slug generation
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        
        // Ensure uniqueness within tenant
        $originalSlug = $slug;
        $counter = 1;
        
        while (true) {
            $query = Content::find()
                ->where(['tenant_id' => $tenantId, 'slug' => $slug]);
                
            if ($excludeId) {
                $query->andWhere(['!=', 'id', $excludeId]);
            }
            
            if (!$query->exists()) {
                break;
            }
            
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }
}
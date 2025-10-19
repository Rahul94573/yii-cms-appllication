<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\helpers\Html;

/**
 * Content model
 *
 * @property integer $id
 * @property integer $tenant_id
 * @property string $title
 * @property string $slug
 * @property string $body
 * @property string $excerpt
 * @property string $status
 * @property integer $author_id
 * @property integer $created_at
 * @property integer $updated_at
 *
 * @property Tenant $tenant
 * @property User $author
 */
class Content extends ActiveRecord
{
    const STATUS_DRAFT = 'draft';
    const STATUS_PUBLISHED = 'published';
    const STATUS_ARCHIVED = 'archived';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%content}}';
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
            [['tenant_id', 'title', 'author_id'], 'required'],
            [['tenant_id', 'author_id'], 'integer'],
            [['tenant_id'], 'exist', 'targetClass' => Tenant::class, 'targetAttribute' => 'id'],
            [['author_id'], 'exist', 'targetClass' => User::class, 'targetAttribute' => 'id'],
            [['title'], 'string', 'max' => 255],
            [['slug'], 'string', 'max' => 255],
            [['slug'], 'match', 'pattern' => '/^[a-z0-9\-]+$/', 'message' => 'Slug can only contain lowercase letters, numbers, and hyphens'],
            [['body', 'excerpt'], 'string'],
            [['body'], 'filter', 'filter' => [$this, 'sanitizeHtml']],
            [['status'], 'default', 'value' => self::STATUS_DRAFT],
            [['status'], 'in', 'range' => [self::STATUS_DRAFT, self::STATUS_PUBLISHED, self::STATUS_ARCHIVED]],
            [['slug'], 'unique', 'targetAttribute' => ['tenant_id', 'slug'], 'message' => 'Slug must be unique within tenant'],
            // Allow any meta fields as safe attributes (for future extensibility)
            [['meta_title', 'meta_description', 'meta_keywords', 'meta_title1'], 'safe'],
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
            'title' => 'Title',
            'slug' => 'Slug',
            'body' => 'Body',
            'excerpt' => 'Excerpt',
            'status' => 'Status',
            'author_id' => 'Author ID',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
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
     * Gets query for associated author.
     *
     * @return \yii\db\ActiveQuery
     */
    public function getAuthor()
    {
        return $this->hasOne(User::class, ['id' => 'author_id']);
    }

    /**
     * Sanitizes HTML content to prevent XSS attacks
     *
     * @param string $html
     * @return string
     */
    public function sanitizeHtml($html)
    {
        if (empty($html)) {
            return $html;
        }

        // Allow basic HTML tags for rich text content
        $allowedTags = [
            'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
            'ul', 'ol', 'li', 'a', 'img', 'blockquote', 'code', 'pre', 'table', 'thead',
            'tbody', 'tr', 'th', 'td', 'div', 'span'
        ];

        // Basic HTML sanitization - remove script tags and dangerous attributes
        $html = preg_replace('/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/mi', '', $html);
        $html = preg_replace('/on\w+="[^"]*"/i', '', $html);
        $html = preg_replace('/javascript:[^"\']*["\']?/i', '', $html);
        
        return $html;
    }

    /**
     * Generates a URL-friendly slug from title
     *
     * @param string $title
     * @return string
     */
    protected function generateSlug($title)
    {
        $slug = strtolower(trim($title));
        $slug = preg_replace('/[^a-z0-9\s\-]/', '', $slug);
        $slug = preg_replace('/[\s\-]+/', '-', $slug);
        $slug = trim($slug, '-');
        
        // Ensure uniqueness within tenant
        $originalSlug = $slug;
        $counter = 1;
        while ($this->slugExists($slug)) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }

    /**
     * Generates excerpt from body content
     *
     * @param string $body
     * @param int $length
     * @return string
     */
    protected function generateExcerpt($body, $length = 200)
    {
        $text = strip_tags($body);
        if (strlen($text) <= $length) {
            return $text;
        }
        
        $excerpt = substr($text, 0, $length);
        $lastSpace = strrpos($excerpt, ' ');
        if ($lastSpace !== false) {
            $excerpt = substr($excerpt, 0, $lastSpace);
        }
        
        return $excerpt . '...';
    }

    /**
     * Checks if slug exists within tenant
     *
     * @param string $slug
     * @return bool
     */
    protected function slugExists($slug)
    {
        $query = static::find()->where(['tenant_id' => $this->tenant_id, 'slug' => $slug]);
        if (!$this->isNewRecord) {
            $query->andWhere(['!=', 'id', $this->id]);
        }
        return $query->exists();
    }

    /**
     * Gets published content within tenant
     *
     * @param integer $tenantId
     * @return \yii\db\ActiveQuery
     */
    public static function getPublished($tenantId)
    {
        return static::find()->where(['tenant_id' => $tenantId, 'status' => self::STATUS_PUBLISHED]);
    }

    /**
     * Gets draft content within tenant
     *
     * @param integer $tenantId
     * @return \yii\db\ActiveQuery
     */
    public static function getDrafts($tenantId)
    {
        return static::find()->where(['tenant_id' => $tenantId, 'status' => self::STATUS_DRAFT]);
    }

    /**
     * Finds content by slug within tenant
     *
     * @param string $slug
     * @param integer $tenantId
     * @return static|null
     */
    public static function findBySlug($slug, $tenantId)
    {
        return static::findOne(['slug' => $slug, 'tenant_id' => $tenantId]);
    }

    /**
     * Checks if content is published
     *
     * @return bool
     */
    public function isPublished()
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    /**
     * Checks if content is draft
     *
     * @return bool
     */
    public function isDraft()
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Checks if content is archived
     *
     * @return bool
     */
    public function isArchived()
    {
        return $this->status === self::STATUS_ARCHIVED;
    }

    /**
     * Publishes the content
     *
     * @return bool
     */
    public function publish()
    {
        $this->status = self::STATUS_PUBLISHED;
        return $this->save(false);
    }

    /**
     * Archives the content
     *
     * @return bool
     */
    public function archive()
    {
        $this->status = self::STATUS_ARCHIVED;
        return $this->save(false);
    }

    /**
     * Moves content to draft
     *
     * @return bool
     */
    public function unpublish()
    {
        $this->status = self::STATUS_DRAFT;
        return $this->save(false);
    }

    /**
     * Gets content status options
     *
     * @return array
     */
    public static function getStatusOptions()
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_PUBLISHED => 'Published',
            self::STATUS_ARCHIVED => 'Archived',
        ];
    }

    /**
     * Validates if current user can view this content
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

        // Published content can be viewed by anyone with viewContent permission
        if ($this->isPublished() && $user->canViewContent()) {
            return true;
        }

        // Draft/archived content can only be viewed by content managers or authors
        if ($user->canManageContentRBAC() || ($this->author_id === $user->id && $user->canManageOwnContent($this))) {
            return true;
        }

        return false;
    }

    /**
     * Validates if current user can edit this content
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

        // Admins and editors can edit any content within their tenant
        if ($user->canManageContentRBAC()) {
            return true;
        }

        // Authors can edit their own content if they have the permission
        if ($this->author_id === $user->id && $user->canManageOwnContent($this)) {
            return true;
        }

        return false;
    }

    /**
     * Validates if current user can delete this content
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

        // Only admins and editors can delete content
        return $user->canManageContentRBAC();
    }

    /**
     * Validates if current user can publish/unpublish this content
     *
     * @param User|null $user
     * @return bool
     */
    public function canPublish($user = null)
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

        // Only admins and editors can publish content
        return $user->canManageContentRBAC();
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
                    // Check if user can create content
                    if (!$user->validateModelAccess('manageContent', $this) && !$user->validateModelAccess('manageOwnContent', $this)) {
                        throw new \yii\web\ForbiddenHttpException('You do not have permission to create content.');
                    }
                    
                    // Set author to current user if not set
                    if (!$this->author_id) {
                        $this->author_id = $user->id;
                    }
                    
                    // Set tenant to current user's tenant if not set
                    if (!$this->tenant_id) {
                        $this->tenant_id = $user->tenant_id;
                    }
                } else {
                    // Check if user can edit this content
                    if (!$this->canEdit($user)) {
                        throw new \yii\web\ForbiddenHttpException('You do not have permission to edit this content.');
                    }
                }
            }
            
            // Auto-generate slug from title if not provided
            if (empty($this->slug) && !empty($this->title)) {
                $this->slug = $this->generateSlug($this->title);
            }
            
            // Auto-generate excerpt from body if not provided
            if (empty($this->excerpt) && !empty($this->body)) {
                $this->excerpt = $this->generateExcerpt($this->body);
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
                throw new \yii\web\ForbiddenHttpException('You do not have permission to delete this content.');
            }
            
            return true;
        }
        return false;
    }

    /**
     * Gets content accessible by user based on permissions
     *
     * @param User $user
     * @return \yii\db\ActiveQuery
     */
    public static function getAccessibleContent($user)
    {
        $query = static::find()->where(['tenant_id' => $user->tenant_id]);
        
        // If user can manage all content, return all content
        if ($user->canManageContentRBAC()) {
            return $query;
        }
        
        // If user can only manage own content, return only their content and published content
        if ($user->canManageOwnContent()) {
            $query->andWhere([
                'or',
                ['author_id' => $user->id],
                ['status' => self::STATUS_PUBLISHED]
            ]);
        } else {
            // Viewers can only see published content
            $query->andWhere(['status' => self::STATUS_PUBLISHED]);
        }
        
        return $query;
    }

    /**
     * Magic getter to handle non-existent meta properties gracefully
     * @param string $name
     * @return mixed
     */
    public function __get($name)
    {
        // Handle meta fields that don't exist in database yet
        if (strpos($name, 'meta_') === 0) {
            return null;
        }
        
        return parent::__get($name);
    }

    /**
     * Magic setter to handle non-existent meta properties gracefully
     * @param string $name
     * @param mixed $value
     */
    public function __set($name, $value)
    {
        // Handle meta fields that don't exist in database yet
        if (strpos($name, 'meta_') === 0) {
            // Silently ignore meta fields for now
            return;
        }
        
        parent::__set($name, $value);
    }
}
<?php

namespace common\tests\unit\models;

use Yii;
use common\models\Content;
use common\models\Tenant;
use common\models\User;
use common\fixtures\ContentFixture;
use common\fixtures\TenantFixture;
use common\fixtures\UserFixture;

/**
 * Content model test
 */
class ContentTest extends \Codeception\Test\Unit
{
    /**
     * @var \common\tests\UnitTester
     */
    protected $tester;

    /**
     * @return array
     */
    public function _fixtures()
    {
        return [
            'tenant' => [
                'class' => TenantFixture::class,
                'dataFile' => codecept_data_dir() . 'tenant.php'
            ],
            'user' => [
                'class' => UserFixture::class,
                'dataFile' => codecept_data_dir() . 'user.php'
            ],
            'content' => [
                'class' => ContentFixture::class,
                'dataFile' => codecept_data_dir() . 'content.php'
            ]
        ];
    }

    public function testValidation()
    {
        $content = new Content();
        
        // Test required fields
        verify($content->validate())->false();
        verify($content->errors)->arrayHasKey('tenant_id');
        verify($content->errors)->arrayHasKey('title');
        verify($content->errors)->arrayHasKey('author_id');
        
        // Test valid content
        $content->tenant_id = 1;
        $content->title = 'Test Article';
        $content->author_id = 1;
        verify($content->validate())->true();
    }

    public function testTenantValidation()
    {
        $content = new Content();
        $content->title = 'Test Article';
        $content->author_id = 1;
        
        // Test invalid tenant_id
        $content->tenant_id = 999;
        verify($content->validate())->false();
        verify($content->errors)->arrayHasKey('tenant_id');
        
        // Test valid tenant_id
        $content->tenant_id = 1;
        verify($content->validate())->true();
    }

    public function testAuthorValidation()
    {
        $content = new Content();
        $content->tenant_id = 1;
        $content->title = 'Test Article';
        
        // Test invalid author_id
        $content->author_id = 999;
        verify($content->validate())->false();
        verify($content->errors)->arrayHasKey('author_id');
        
        // Test valid author_id
        $content->author_id = 1;
        verify($content->validate())->true();
    }

    public function testSlugValidation()
    {
        $content = new Content();
        $content->tenant_id = 1;
        $content->title = 'Test Article';
        $content->author_id = 1;
        
        // Test invalid slug format
        $content->slug = 'Invalid Slug With Spaces';
        verify($content->validate())->false();
        verify($content->errors)->arrayHasKey('slug');
        
        // Test valid slug
        $content->slug = 'valid-slug-format';
        verify($content->validate())->true();
    }

    public function testSlugUniqueness()
    {
        $content = new Content();
        $content->tenant_id = 1;
        $content->title = 'Test Article';
        $content->author_id = 1;
        $content->slug = 'test-article-1'; // Existing slug from fixture
        
        verify($content->validate())->false();
        verify($content->errors)->arrayHasKey('slug');
        
        // Test slug uniqueness across tenants (should be allowed)
        $content->tenant_id = 2;
        verify($content->validate())->true();
    }

    public function testStatusValidation()
    {
        $content = new Content();
        $content->tenant_id = 1;
        $content->title = 'Test Article';
        $content->author_id = 1;
        
        // Test invalid status
        $content->status = 'invalid_status';
        verify($content->validate())->false();
        verify($content->errors)->arrayHasKey('status');
        
        // Test valid statuses
        $validStatuses = [Content::STATUS_DRAFT, Content::STATUS_PUBLISHED, Content::STATUS_ARCHIVED];
        foreach ($validStatuses as $status) {
            $content->status = $status;
            verify($content->validate())->true();
        }
    }

    public function testDefaultStatus()
    {
        $content = new Content();
        $content->tenant_id = 1;
        $content->title = 'Test Article';
        $content->author_id = 1;
        $content->validate();
        
        verify($content->status)->equals(Content::STATUS_DRAFT);
    }

    public function testSlugGeneration()
    {
        $content = new Content();
        $content->tenant_id = 1;
        $content->title = 'Test Article With Special Characters!@#';
        $content->author_id = 1;
        
        verify($content->save())->true();
        verify($content->slug)->equals('test-article-with-special-characters');
    }

    public function testExcerptGeneration()
    {
        $content = new Content();
        $content->tenant_id = 1;
        $content->title = 'Test Article';
        $content->author_id = 1;
        $content->body = '<p>This is a very long body content that should be truncated to create an excerpt. ' .
                        'It contains multiple sentences and should be cut off at a reasonable length.</p>';
        
        verify($content->save())->true();
        verify($content->excerpt)->notNull();
        verify(strlen($content->excerpt))->lessThan(strlen(strip_tags($content->body)));
        verify($content->excerpt)->stringContainsString('...');
    }

    public function testHtmlSanitization()
    {
        $content = new Content();
        $content->tenant_id = 1;
        $content->title = 'Test Article';
        $content->author_id = 1;
        $content->body = '<p>Safe content</p><script>alert("xss")</script><p onclick="alert()">Unsafe</p>';
        
        verify($content->save())->true();
        verify($content->body)->stringNotContainsString('<script>');
        verify($content->body)->stringNotContainsString('onclick');
        verify($content->body)->stringContainsString('<p>Safe content</p>');
    }

    public function testStatusMethods()
    {
        $publishedContent = $this->tester->grabFixture('content', 0);
        $draftContent = $this->tester->grabFixture('content', 1);
        
        // Test status check methods
        verify($publishedContent->isPublished())->true();
        verify($publishedContent->isDraft())->false();
        verify($publishedContent->isArchived())->false();
        
        verify($draftContent->isPublished())->false();
        verify($draftContent->isDraft())->true();
        verify($draftContent->isArchived())->false();
    }

    public function testStatusTransitions()
    {
        $content = $this->tester->grabFixture('content', 1); // Draft content
        
        // Test publish
        verify($content->publish())->true();
        verify($content->status)->equals(Content::STATUS_PUBLISHED);
        
        // Test archive
        verify($content->archive())->true();
        verify($content->status)->equals(Content::STATUS_ARCHIVED);
        
        // Test unpublish
        verify($content->unpublish())->true();
        verify($content->status)->equals(Content::STATUS_DRAFT);
    }

    public function testFindBySlug()
    {
        $content = Content::findBySlug('test-article-1', 1);
        verify($content)->notNull();
        verify($content->title)->equals('Test Article 1');
        
        // Test slug in wrong tenant
        $content = Content::findBySlug('test-article-1', 2);
        verify($content)->null();
        
        // Test non-existent slug
        $content = Content::findBySlug('non-existent', 1);
        verify($content)->null();
    }

    public function testGetPublished()
    {
        $publishedContent = Content::getPublished(1)->all();
        verify(count($publishedContent))->equals(1);
        
        foreach ($publishedContent as $content) {
            verify($content->status)->equals(Content::STATUS_PUBLISHED);
            verify($content->tenant_id)->equals(1);
        }
    }

    public function testGetDrafts()
    {
        $draftContent = Content::getDrafts(1)->all();
        verify(count($draftContent))->equals(1);
        
        foreach ($draftContent as $content) {
            verify($content->status)->equals(Content::STATUS_DRAFT);
            verify($content->tenant_id)->equals(1);
        }
    }

    public function testGetStatusOptions()
    {
        $options = Content::getStatusOptions();
        verify($options)->arrayHasKey(Content::STATUS_DRAFT);
        verify($options)->arrayHasKey(Content::STATUS_PUBLISHED);
        verify($options)->arrayHasKey(Content::STATUS_ARCHIVED);
    }

    public function testRelationships()
    {
        $content = $this->tester->grabFixture('content', 0);
        
        // Test tenant relationship
        verify($content->getTenant())->isInstanceOf('yii\db\ActiveQuery');
        $tenant = $content->tenant;
        verify($tenant)->isInstanceOf(Tenant::class);
        verify($tenant->id)->equals($content->tenant_id);
        
        // Test author relationship
        verify($content->getAuthor())->isInstanceOf('yii\db\ActiveQuery');
        $author = $content->author;
        verify($author)->isInstanceOf(User::class);
        verify($author->id)->equals($content->author_id);
    }

    public function testTimestampBehavior()
    {
        $content = new Content();
        $content->tenant_id = 1;
        $content->title = 'New Article';
        $content->author_id = 1;
        
        verify($content->save())->true();
        verify($content->created_at)->notNull();
        verify($content->updated_at)->notNull();
        verify($content->created_at)->equals($content->updated_at);
        
        // Test update
        $originalUpdatedAt = $content->updated_at;
        sleep(1);
        $content->title = 'Updated Article';
        verify($content->save())->true();
        verify($content->updated_at)->greaterThan($originalUpdatedAt);
    }
}
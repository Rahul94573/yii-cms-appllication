<?php

namespace common\tests\unit\models;

use Yii;
use common\models\File;
use common\models\Tenant;
use common\models\User;
use common\fixtures\FileFixture;
use common\fixtures\TenantFixture;
use common\fixtures\UserFixture;

/**
 * File model test
 */
class FileTest extends \Codeception\Test\Unit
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
            'file' => [
                'class' => FileFixture::class,
                'dataFile' => codecept_data_dir() . 'file.php'
            ]
        ];
    }

    public function testValidation()
    {
        $file = new File();
        
        // Test required fields
        verify($file->validate())->false();
        verify($file->errors)->arrayHasKey('tenant_id');
        verify($file->errors)->arrayHasKey('filename');
        verify($file->errors)->arrayHasKey('original_name');
        verify($file->errors)->arrayHasKey('mime_type');
        verify($file->errors)->arrayHasKey('size');
        verify($file->errors)->arrayHasKey('path');
        verify($file->errors)->arrayHasKey('uploader_id');
        
        // Test valid file
        $file->tenant_id = 1;
        $file->filename = 'test.jpg';
        $file->original_name = 'test.jpg';
        $file->mime_type = 'image/jpeg';
        $file->size = 1024;
        $file->path = 'uploads/1/test.jpg';
        $file->uploader_id = 1;
        verify($file->validate())->true();
    }

    public function testTenantValidation()
    {
        $file = new File();
        $file->filename = 'test.jpg';
        $file->original_name = 'test.jpg';
        $file->mime_type = 'image/jpeg';
        $file->size = 1024;
        $file->path = 'uploads/1/test.jpg';
        $file->uploader_id = 1;
        
        // Test invalid tenant_id
        $file->tenant_id = 999;
        verify($file->validate())->false();
        verify($file->errors)->arrayHasKey('tenant_id');
        
        // Test valid tenant_id
        $file->tenant_id = 1;
        verify($file->validate())->true();
    }

    public function testUploaderValidation()
    {
        $file = new File();
        $file->tenant_id = 1;
        $file->filename = 'test.jpg';
        $file->original_name = 'test.jpg';
        $file->mime_type = 'image/jpeg';
        $file->size = 1024;
        $file->path = 'uploads/1/test.jpg';
        
        // Test invalid uploader_id
        $file->uploader_id = 999;
        verify($file->validate())->false();
        verify($file->errors)->arrayHasKey('uploader_id');
        
        // Test valid uploader_id
        $file->uploader_id = 1;
        verify($file->validate())->true();
    }

    public function testMimeTypeValidation()
    {
        $file = new File();
        $file->tenant_id = 1;
        $file->filename = 'test.exe';
        $file->original_name = 'test.exe';
        $file->size = 1024;
        $file->path = 'uploads/1/test.exe';
        $file->uploader_id = 1;
        
        // Test invalid MIME type
        $file->mime_type = 'application/x-executable';
        verify($file->validate())->false();
        verify($file->errors)->arrayHasKey('mime_type');
        
        // Test valid image MIME types
        $validImageTypes = File::ALLOWED_IMAGE_TYPES;
        foreach ($validImageTypes as $mimeType) {
            $file->mime_type = $mimeType;
            verify($file->validate())->true();
        }
        
        // Test valid document MIME types
        $validDocTypes = File::ALLOWED_DOCUMENT_TYPES;
        foreach ($validDocTypes as $mimeType) {
            $file->mime_type = $mimeType;
            verify($file->validate())->true();
        }
    }

    public function testFilenameValidation()
    {
        $file = new File();
        $file->tenant_id = 1;
        $file->original_name = 'test.jpg';
        $file->mime_type = 'image/jpeg';
        $file->size = 1024;
        $file->path = 'uploads/1/test.jpg';
        $file->uploader_id = 1;
        
        // Test dangerous characters
        $file->filename = 'test<script>.jpg';
        verify($file->validate())->false();
        verify($file->errors)->arrayHasKey('filename');
        
        // Test dangerous extensions
        $file->filename = 'test.exe';
        verify($file->validate())->false();
        verify($file->errors)->arrayHasKey('filename');
        
        // Test valid filename
        $file->filename = 'test-image.jpg';
        verify($file->validate())->true();
    }

    public function testSizeValidation()
    {
        $file = new File();
        $file->tenant_id = 1;
        $file->filename = 'test.jpg';
        $file->original_name = 'test.jpg';
        $file->mime_type = 'image/jpeg';
        $file->path = 'uploads/1/test.jpg';
        $file->uploader_id = 1;
        
        // Test file too large
        $file->size = File::MAX_FILE_SIZE + 1;
        verify($file->validate())->false();
        verify($file->errors)->arrayHasKey('size');
        
        // Test valid size
        $file->size = 1024;
        verify($file->validate())->true();
    }

    public function testIsImage()
    {
        $imageFile = $this->tester->grabFixture('file', 0);
        $documentFile = $this->tester->grabFixture('file', 1);
        
        verify($imageFile->isImage())->true();
        verify($documentFile->isImage())->false();
    }

    public function testIsDocument()
    {
        $imageFile = $this->tester->grabFixture('file', 0);
        $documentFile = $this->tester->grabFixture('file', 1);
        
        verify($imageFile->isDocument())->false();
        verify($documentFile->isDocument())->true();
    }

    public function testGetHumanSize()
    {
        $file = $this->tester->grabFixture('file', 0);
        
        $humanSize = $file->getHumanSize();
        verify($humanSize)->stringContainsString('KB');
        verify($humanSize)->stringContainsString('100');
    }

    public function testGetExtension()
    {
        $imageFile = $this->tester->grabFixture('file', 0);
        $documentFile = $this->tester->grabFixture('file', 1);
        
        verify($imageFile->getExtension())->equals('jpg');
        verify($documentFile->getExtension())->equals('pdf');
    }

    public function testGetByTenant()
    {
        $tenant1Files = File::getByTenant(1)->all();
        $tenant2Files = File::getByTenant(2)->all();
        
        verify(count($tenant1Files))->equals(2);
        verify(count($tenant2Files))->equals(1);
        
        foreach ($tenant1Files as $file) {
            verify($file->tenant_id)->equals(1);
        }
        
        foreach ($tenant2Files as $file) {
            verify($file->tenant_id)->equals(2);
        }
    }

    public function testGetImagesByTenant()
    {
        $images = File::getImagesByTenant(1)->all();
        verify(count($images))->equals(1);
        
        foreach ($images as $image) {
            verify($image->isImage())->true();
            verify($image->tenant_id)->equals(1);
        }
    }

    public function testGetDocumentsByTenant()
    {
        $documents = File::getDocumentsByTenant(1)->all();
        verify(count($documents))->equals(1);
        
        foreach ($documents as $document) {
            verify($document->isDocument())->true();
            verify($document->tenant_id)->equals(1);
        }
    }

    public function testSearchByName()
    {
        $results = File::searchByName('test', 1)->all();
        verify(count($results))->equals(1);
        
        $results = File::searchByName('document', 1)->all();
        verify(count($results))->equals(1);
        
        $results = File::searchByName('nonexistent', 1)->all();
        verify(count($results))->equals(0);
    }

    public function testGetUrl()
    {
        $file = $this->tester->grabFixture('file', 0);
        $url = $file->getUrl();
        
        verify($url)->stringContainsString($file->path);
    }

    public function testGetFullPath()
    {
        $file = $this->tester->grabFixture('file', 0);
        $fullPath = $file->getFullPath();
        
        verify($fullPath)->stringContainsString($file->path);
    }

    public function testGetAllowedTypes()
    {
        $allowedTypes = File::getAllowedTypes();
        
        verify($allowedTypes)->contains('image/jpeg');
        verify($allowedTypes)->contains('application/pdf');
        verify(count($allowedTypes))->greaterThan(0);
    }

    public function testGetMaxSizeHuman()
    {
        $maxSize = File::getMaxSizeHuman();
        verify($maxSize)->stringContainsString('MB');
    }

    public function testRelationships()
    {
        $file = $this->tester->grabFixture('file', 0);
        
        // Test tenant relationship
        verify($file->getTenant())->isInstanceOf('yii\db\ActiveQuery');
        $tenant = $file->tenant;
        verify($tenant)->isInstanceOf(Tenant::class);
        verify($tenant->id)->equals($file->tenant_id);
        
        // Test uploader relationship
        verify($file->getUploader())->isInstanceOf('yii\db\ActiveQuery');
        $uploader = $file->uploader;
        verify($uploader)->isInstanceOf(User::class);
        verify($uploader->id)->equals($file->uploader_id);
    }

    public function testTimestampBehavior()
    {
        $file = new File();
        $file->tenant_id = 1;
        $file->filename = 'new-file.jpg';
        $file->original_name = 'new-file.jpg';
        $file->mime_type = 'image/jpeg';
        $file->size = 1024;
        $file->path = 'uploads/1/new-file.jpg';
        $file->uploader_id = 1;
        
        verify($file->save())->true();
        verify($file->created_at)->notNull();
    }
}
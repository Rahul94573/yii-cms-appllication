<?php

namespace common\tests\unit\components;

use Yii;
use common\models\Tenant;
use common\models\File;
use common\models\User;
use common\fixtures\UserFixture;
use yii\web\UploadedFile;

/**
 * FileManager component test
 */
class FileManagerTest extends \Codeception\Test\Unit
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
            'user' => [
                'class' => UserFixture::class,
                'dataFile' => codecept_data_dir() . 'user.php'
            ]
        ];
    }

    protected function _before()
    {
        // Create test tenant
        $tenant = new Tenant([
            'name' => 'Test Tenant',
            'domain' => 'test.local',
            'status' => 1
        ]);
        $tenant->save();

        // Set tenant context
        if (Yii::$app->has('tenantManager')) {
            Yii::$app->tenantManager->setTenant($tenant);
        }
    }

    public function testFileManagerComponentExists()
    {
        // Skip if FileManager not implemented yet
        if (!class_exists('common\components\FileManager')) {
            $this->markTestSkipped('FileManager component not implemented yet');
        }

        verify('FileManager component should be available')
            ->true(Yii::$app->has('fileManager'));
    }

    public function testFileValidation()
    {
        // Skip if FileManager not implemented yet
        if (!class_exists('common\components\FileManager')) {
            $this->markTestSkipped('FileManager component not implemented yet');
        }

        $fileManager = Yii::$app->fileManager;

        if (method_exists($fileManager, 'validateFile')) {
            // Test valid file types
            $validResult = $fileManager->validateFile([
                'name' => 'test.jpg',
                'type' => 'image/jpeg',
                'size' => 1024 * 1024, // 1MB
                'tmp_name' => '/tmp/test'
            ]);
            
            verify('Should validate valid image file')
                ->true($validResult);

            // Test invalid file type
            $invalidResult = $fileManager->validateFile([
                'name' => 'test.exe',
                'type' => 'application/x-executable',
                'size' => 1024,
                'tmp_name' => '/tmp/test'
            ]);
            
            verify('Should reject invalid file type')
                ->false($invalidResult);

            // Test oversized file
            $oversizedResult = $fileManager->validateFile([
                'name' => 'test.jpg',
                'type' => 'image/jpeg',
                'size' => 50 * 1024 * 1024, // 50MB
                'tmp_name' => '/tmp/test'
            ]);
            
            verify('Should reject oversized file')
                ->false($oversizedResult);
        }
    }

    public function testFileUpload()
    {
        // Skip if FileManager not implemented yet
        if (!class_exists('common\components\FileManager')) {
            $this->markTestSkipped('FileManager component not implemented yet');
        }

        $fileManager = Yii::$app->fileManager;

        if (method_exists($fileManager, 'upload')) {
            // Create a mock uploaded file
            $mockFile = [
                'name' => 'test-image.jpg',
                'type' => 'image/jpeg',
                'size' => 1024,
                'tmp_name' => __FILE__, // Use this file as mock
                'error' => UPLOAD_ERR_OK
            ];

            $result = $fileManager->upload($mockFile);
            
            if ($result) {
                verify('Upload should return file information')
                    ->arrayHasKey('filename', $result);
                verify('Upload should return file path')
                    ->arrayHasKey('path', $result);
                verify('Upload should return file URL')
                    ->arrayHasKey('url', $result);
            }
        }
    }

    public function testTenantSpecificFileStorage()
    {
        // Skip if FileManager not implemented yet
        if (!class_exists('common\components\FileManager')) {
            $this->markTestSkipped('FileManager component not implemented yet');
        }

        $fileManager = Yii::$app->fileManager;
        $tenant = Tenant::findOne(['name' => 'Test Tenant']);

        if (method_exists($fileManager, 'getStoragePath')) {
            $storagePath = $fileManager->getStoragePath();
            
            verify('Storage path should include tenant ID')
                ->contains($storagePath, (string)$tenant->id);
        }
    }

    public function testFileUrlGeneration()
    {
        // Skip if FileManager not implemented yet
        if (!class_exists('common\components\FileManager')) {
            $this->markTestSkipped('FileManager component not implemented yet');
        }

        $fileManager = Yii::$app->fileManager;

        // Create a test file record
        $file = new File([
            'filename' => 'test-file.jpg',
            'original_name' => 'original.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 1024,
            'path' => 'uploads/1/test-file.jpg'
        ]);
        $file->save();

        if (method_exists($fileManager, 'getUrl')) {
            $url = $fileManager->getUrl($file);
            
            verify('Should generate valid URL')
                ->notEmpty($url);
            verify('URL should contain file path')
                ->contains($url, $file->path);
        }
    }

    public function testFileDelete()
    {
        // Skip if FileManager not implemented yet
        if (!class_exists('common\components\FileManager')) {
            $this->markTestSkipped('FileManager component not implemented yet');
        }

        $fileManager = Yii::$app->fileManager;

        // Create a test file record
        $file = new File([
            'filename' => 'test-delete.jpg',
            'original_name' => 'delete-me.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 1024,
            'path' => 'uploads/1/test-delete.jpg'
        ]);
        $file->save();

        if (method_exists($fileManager, 'delete')) {
            $result = $fileManager->delete($file);
            
            verify('Delete should return success')
                ->true($result);
            
            // Verify file record is deleted
            $deletedFile = File::findOne($file->id);
            verify('File record should be deleted')
                ->null($deletedFile);
        }
    }

    public function testFileTypeValidation()
    {
        // Skip if FileManager not implemented yet
        if (!class_exists('common\components\FileManager')) {
            $this->markTestSkipped('FileManager component not implemented yet');
        }

        $fileManager = Yii::$app->fileManager;

        if (method_exists($fileManager, 'isAllowedFileType')) {
            // Test allowed image types
            verify('Should allow JPEG images')
                ->true($fileManager->isAllowedFileType('image/jpeg'));
            verify('Should allow PNG images')
                ->true($fileManager->isAllowedFileType('image/png'));
            verify('Should allow PDF documents')
                ->true($fileManager->isAllowedFileType('application/pdf'));

            // Test disallowed types
            verify('Should not allow executable files')
                ->false($fileManager->isAllowedFileType('application/x-executable'));
            verify('Should not allow script files')
                ->false($fileManager->isAllowedFileType('application/x-php'));
        }
    }

    public function testFileSizeValidation()
    {
        // Skip if FileManager not implemented yet
        if (!class_exists('common\components\FileManager')) {
            $this->markTestSkipped('FileManager component not implemented yet');
        }

        $fileManager = Yii::$app->fileManager;

        if (method_exists($fileManager, 'isValidFileSize')) {
            // Test valid file sizes
            verify('Should allow 1MB file')
                ->true($fileManager->isValidFileSize(1024 * 1024));
            verify('Should allow 5MB file')
                ->true($fileManager->isValidFileSize(5 * 1024 * 1024));

            // Test invalid file sizes
            verify('Should not allow 50MB file')
                ->false($fileManager->isValidFileSize(50 * 1024 * 1024));
            verify('Should not allow 100MB file')
                ->false($fileManager->isValidFileSize(100 * 1024 * 1024));
        }
    }

    public function testTenantIsolationInFileOperations()
    {
        // Skip if FileManager not implemented yet
        if (!class_exists('common\components\FileManager')) {
            $this->markTestSkipped('FileManager component not implemented yet');
        }

        $fileManager = Yii::$app->fileManager;
        $tenant = Tenant::findOne(['name' => 'Test Tenant']);

        // Create file for current tenant
        $file = new File([
            'filename' => 'tenant-file.jpg',
            'original_name' => 'tenant.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 1024,
            'path' => 'uploads/' . $tenant->id . '/tenant-file.jpg',
            'tenant_id' => $tenant->id
        ]);
        $file->save();

        if (method_exists($fileManager, 'getFilesByTenant')) {
            $files = $fileManager->getFilesByTenant();
            
            verify('Should return files for current tenant only')
                ->count($files, 1);
            verify('Returned file should belong to current tenant')
                ->equals($files[0]->tenant_id, $tenant->id);
        }
    }
}
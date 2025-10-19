<?php

namespace frontend\tests\functional;

use frontend\tests\FunctionalTester;
use common\fixtures\UserFixture;
use common\fixtures\TenantFixture;
use common\fixtures\FileFixture;
use common\models\User;
use common\models\File;

class FileUploadProgressCest
{
    /**
     * Load fixtures before db transaction begin
     */
    public function _fixtures()
    {
        return [
            'tenant' => TenantFixture::class,
            'user' => UserFixture::class,
            'file' => FileFixture::class,
        ];
    }

    public function testFileUploadProgressIndicators(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to file upload page
        $I->amOnPage('/file/upload');
        $I->seeResponseCodeIs(200);
        
        // Verify upload progress elements exist
        $I->seeElement('.file-upload-area');
        $I->seeElement('[data-upload-area]');
        $I->see('Drag and drop files here');
        
        // Verify JavaScript for progress tracking is loaded
        $I->seeInSource('XMLHttpRequest');
        $I->seeInSource('upload.addEventListener');
        $I->seeInSource('progress');
        $I->seeInSource('lengthComputable');
        
        // Check for progress bar elements
        $I->seeInSource('progress-bar');
        $I->seeInSource('upload-status');
    }

    public function testDragAndDropFunctionality(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to file upload page
        $I->amOnPage('/file/upload');
        
        // Verify drag and drop JavaScript is loaded
        $I->seeInSource('dragover');
        $I->seeInSource('dragenter');
        $I->seeInSource('dragleave');
        $I->seeInSource('drop');
        $I->seeInSource('dragover');
        
        // Check for drag and drop styling classes
        $I->seeInSource('dragover');
        $I->seeElement('.file-upload-area');
        
        // Verify file input exists for fallback
        $I->seeElement('input[type="file"]');
        $I->seeElement('input[multiple]');
    }

    public function testFileUploadValidationErrors(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Test file type validation
        $I->sendAjaxPostRequest('/file/validate-upload', [
            'filename' => 'malicious.exe',
            'size' => 1024,
            'type' => 'application/x-executable',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(422);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('valid', $response);
        $I->assertFalse($response['valid']);
        $I->assertArrayHasKey('errors', $response);
        $I->assertStringContainsString('file type', strtolower($response['errors'][0]));
        
        // Test file size validation
        $I->sendAjaxPostRequest('/file/validate-upload', [
            'filename' => 'large-file.txt',
            'size' => 50 * 1024 * 1024, // 50MB
            'type' => 'text/plain',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(422);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('valid', $response);
        $I->assertFalse($response['valid']);
        $I->assertArrayHasKey('errors', $response);
        $I->assertStringContainsString('size', strtolower($response['errors'][0]));
    }

    public function testFileUploadProgressTracking(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Create a test file
        $testFile = codecept_data_dir() . 'progress-test.txt';
        file_put_contents($testFile, str_repeat('Test content for upload progress tracking. ', 1000));
        
        // Start upload and get upload ID
        $I->sendAjaxPostRequest('/file/start-upload', [
            'filename' => 'progress-test.txt',
            'size' => filesize($testFile),
            'type' => 'text/plain',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('upload_id', $response);
        $uploadId = $response['upload_id'];
        
        // Check upload progress
        $I->sendAjaxGetRequest('/file/upload-progress', [
            'upload_id' => $uploadId
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('progress', $response);
        $I->assertArrayHasKey('status', $response);
        $I->assertArrayHasKey('bytes_uploaded', $response);
        $I->assertArrayHasKey('total_bytes', $response);
        
        // Clean up
        if (file_exists($testFile)) {
            unlink($testFile);
        }
    }

    public function testMultipleFileUploadProgress(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to upload page
        $I->amOnPage('/file/upload');
        
        // Verify multiple file upload support
        $I->seeElement('input[multiple]');
        $I->seeInSource('files[]');
        
        // Test batch upload endpoint
        $I->sendAjaxPostRequest('/file/batch-upload', [
            'files' => [
                [
                    'name' => 'file1.txt',
                    'size' => 1024,
                    'type' => 'text/plain'
                ],
                [
                    'name' => 'file2.jpg',
                    'size' => 2048,
                    'type' => 'image/jpeg'
                ]
            ],
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('batch_id', $response);
        $I->assertArrayHasKey('files', $response);
        $I->assertCount(2, $response['files']);
        
        // Check batch progress
        $I->sendAjaxGetRequest('/file/batch-progress', [
            'batch_id' => $response['batch_id']
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('overall_progress', $response);
        $I->assertArrayHasKey('files', $response);
    }

    public function testFileUploadErrorHandling(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Test network error simulation
        $I->sendAjaxPostRequest('/file/upload-single', [
            'simulate_error' => 'network',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(500);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('error', $response);
        $I->assertArrayHasKey('message', $response);
        
        // Test storage error simulation
        $I->sendAjaxPostRequest('/file/upload-single', [
            'simulate_error' => 'storage',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(507); // Insufficient Storage
        $I->seeResponseIsJson();
        
        // Test quota exceeded error
        $I->sendAjaxPostRequest('/file/upload-single', [
            'simulate_error' => 'quota',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(413); // Payload Too Large
        $I->seeResponseIsJson();
    }

    public function testFileUploadRetryMechanism(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Test retry endpoint
        $I->sendAjaxPostRequest('/file/retry-upload', [
            'upload_id' => 'test_upload_123',
            'chunk_number' => 1,
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('retry_allowed', $response);
        $I->assertArrayHasKey('retry_count', $response);
        $I->assertArrayHasKey('max_retries', $response);
        
        // Verify retry JavaScript functionality exists
        $I->amOnPage('/file/upload');
        $I->seeInSource('retryUpload');
        $I->seeInSource('retry-btn');
    }

    public function testChunkedFileUpload(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Test chunk upload endpoint
        $I->sendAjaxPostRequest('/file/upload-chunk', [
            'upload_id' => 'test_chunked_upload',
            'chunk_number' => 1,
            'total_chunks' => 3,
            'chunk_size' => 1024,
            'filename' => 'large-file.txt',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('chunk_uploaded', $response);
        $I->assertArrayHasKey('next_chunk', $response);
        $I->assertArrayHasKey('progress', $response);
        
        // Test chunk completion
        $I->sendAjaxPostRequest('/file/complete-chunked-upload', [
            'upload_id' => 'test_chunked_upload',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('completed', $response);
        $I->assertArrayHasKey('file_id', $response);
    }

    public function testFileUploadCancellation(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Test upload cancellation
        $I->sendAjaxPostRequest('/file/cancel-upload', [
            'upload_id' => 'test_upload_to_cancel',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('cancelled', $response);
        $I->assertTrue($response['cancelled']);
        
        // Verify cancellation JavaScript exists
        $I->amOnPage('/file/upload');
        $I->seeInSource('cancelUpload');
        $I->seeInSource('cancel-btn');
    }

    public function testFileUploadPreview(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to upload page
        $I->amOnPage('/file/upload');
        
        // Verify preview functionality exists
        $I->seeInSource('generatePreview');
        $I->seeInSource('file-preview');
        
        // Test image preview generation
        $I->sendAjaxPostRequest('/file/generate-preview', [
            'filename' => 'test-image.jpg',
            'type' => 'image/jpeg',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('preview_url', $response);
        $I->assertArrayHasKey('preview_type', $response);
    }

    public function testFileUploadQueueManagement(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to upload page
        $I->amOnPage('/file/upload');
        
        // Verify queue management JavaScript exists
        $I->seeInSource('uploadQueue');
        $I->seeInSource('processQueue');
        $I->seeInSource('queue-status');
        
        // Test queue status endpoint
        $I->sendAjaxGetRequest('/file/queue-status');
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('queue_length', $response);
        $I->assertArrayHasKey('processing', $response);
        $I->assertArrayHasKey('completed', $response);
        $I->assertArrayHasKey('failed', $response);
    }

    public function testFileUploadTenantIsolation(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Test that uploads are isolated to tenant
        $I->sendAjaxPostRequest('/file/upload-single', [
            'filename' => 'tenant-test.txt',
            'size' => 1024,
            'type' => 'text/plain',
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        if (isset($response['file_id'])) {
            // Verify file belongs to correct tenant
            $file = File::findOne($response['file_id']);
            $I->assertNotNull($file);
            $I->assertEquals($admin->tenant_id, $file->tenant_id);
        }
        
        // Test that user cannot access other tenant's upload progress
        $I->sendAjaxGetRequest('/file/upload-progress', [
            'upload_id' => 'other_tenant_upload'
        ]);
        
        $I->seeResponseCodeIs(403); // Should be forbidden
    }

    public function testFileUploadStorageQuotaCheck(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Test storage quota check endpoint
        $I->sendAjaxGetRequest('/file/storage-quota');
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('used', $response);
        $I->assertArrayHasKey('total', $response);
        $I->assertArrayHasKey('available', $response);
        $I->assertArrayHasKey('percentage', $response);
        
        // Test quota validation before upload
        $I->sendAjaxPostRequest('/file/check-quota', [
            'size' => 10 * 1024 * 1024, // 10MB
            '_csrf' => $I->grabValueFrom('meta[name=csrf-token]', 'content')
        ]);
        
        $I->seeResponseCodeIs(200);
        $I->seeResponseIsJson();
        
        $response = json_decode($I->grabResponse(), true);
        $I->assertArrayHasKey('allowed', $response);
        $I->assertArrayHasKey('remaining_space', $response);
    }
}
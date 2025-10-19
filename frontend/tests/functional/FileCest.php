<?php

namespace frontend\tests\functional;

use frontend\tests\FunctionalTester;
use common\fixtures\UserFixture;
use common\fixtures\TenantFixture;
use common\fixtures\FileFixture;
use common\models\User;
use common\models\File;

class FileCest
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

    public function testFileIndexRequiresAuthentication(FunctionalTester $I)
    {
        $I->amOnPage('/file/index');
        $I->seeCurrentUrlEquals('/site/login');
    }

    public function testFileIndexForAdmin(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        $I->amOnPage('/file/index');
        $I->seeResponseCodeIs(200);
        $I->see('File Management');
        
        // Should see tenant-specific files only
        $I->see('sample-image.jpg');
        $I->see('document.pdf');
        $I->dontSee('tenant2-file.png'); // Should not see other tenant's files
        
        // Check for upload functionality
        $I->seeElement('.btn-success'); // Upload button
        $I->seeElement('[title="Download"]');
        $I->seeElement('[title="Delete"]');
    }

    public function testFileIndexForEditor(FunctionalTester $I)
    {
        $editor = User::findOne(['username' => 'editor']);
        $I->amLoggedInAs($editor);
        
        $I->amOnPage('/file/index');
        $I->seeResponseCodeIs(200);
        $I->see('File Management');
        
        // Editor should see files and upload functionality
        $I->see('sample-image.jpg');
        $I->see('document.pdf');
        $I->seeElement('.btn-success'); // Upload button
        $I->seeElement('[title="Download"]');
    }

    public function testFileIndexForViewer(FunctionalTester $I)
    {
        $viewer = User::findOne(['username' => 'viewer']);
        $I->amLoggedInAs($viewer);
        
        $I->amOnPage('/file/index');
        $I->seeResponseCodeIs(200);
        $I->see('File Management');
        
        // Viewer should only see files and download
        $I->see('sample-image.jpg');
        $I->see('document.pdf');
        $I->seeElement('[title="Download"]');
        $I->dontSeeElement('.btn-success'); // No upload button
        $I->dontSeeElement('[title="Delete"]');
    }

    public function testFileUploadPage(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to file index and click upload
        $I->amOnPage('/file/index');
        $I->click('.btn-success'); // Upload button
        
        // Should be on upload page
        $I->seeInCurrentUrl('/file/upload');
        $I->see('Upload Files');
        
        // Check for upload form elements
        $I->seeElement('input[type="file"]');
        $I->seeElement('.upload-area'); // Drag and drop area
        $I->see('Drag and drop files here');
    }

    public function testFileUploadWorkflow(FunctionalTester $I)
    {
        $editor = User::findOne(['username' => 'editor']);
        $I->amLoggedInAs($editor);
        
        // Go to upload page
        $I->amOnPage('/file/upload');
        
        // Create a test file for upload
        $testFile = codecept_data_dir() . 'test-upload.txt';
        file_put_contents($testFile, 'This is a test file for upload.');
        
        // Upload the file
        $I->attachFile('FileUploadForm[files][]', 'test-upload.txt');
        $I->click('Upload Files');
        
        // Should see success message
        $I->see('Files uploaded successfully');
        
        // Should redirect to file index
        $I->seeInCurrentUrl('/file/index');
        $I->see('test-upload.txt');
        
        // Clean up
        if (file_exists($testFile)) {
            unlink($testFile);
        }
    }

    public function testFileDownload(FunctionalTester $I)
    {
        $user = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($user);
        
        // Go to file index
        $I->amOnPage('/file/index');
        
        // Click download button
        $I->click('[title="Download"]');
        
        // Should trigger file download (check response headers)
        $I->seeResponseCodeIs(200);
    }

    public function testFileDeletion(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to file index
        $I->amOnPage('/file/index');
        
        // Count initial files
        $initialCount = File::find()->where(['tenant_id' => $admin->tenant_id])->count();
        
        // Delete file (assuming delete button triggers confirmation)
        $I->click('[title="Delete"]');
        
        // Confirm deletion if there's a confirmation dialog
        if ($I->tryToSee('Are you sure')) {
            $I->click('Delete');
        }
        
        // Verify file was deleted
        $I->see('File deleted successfully');
        
        // Verify count decreased
        $newCount = File::find()->where(['tenant_id' => $admin->tenant_id])->count();
        $I->assertEquals($initialCount - 1, $newCount);
    }

    public function testTenantIsolationInFiles(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Admin from tenant 1 should not see tenant 2 files
        $I->amOnPage('/file/index');
        $I->dontSee('tenant2-file.png');
        
        // Try to access tenant 2 file directly (should be forbidden)
        $tenant2File = File::findOne(['tenant_id' => 2]);
        if ($tenant2File) {
            $I->amOnPage('/file/download?id=' . $tenant2File->id);
            $I->seeResponseCodeIs(403); // Forbidden
        }
    }

    public function testFileUploadValidation(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to upload page
        $I->amOnPage('/file/upload');
        
        // Try to upload without selecting files
        $I->click('Upload Files');
        
        // Should see validation error
        $I->see('Please select files to upload');
    }

    public function testFileTypeValidation(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to upload page
        $I->amOnPage('/file/upload');
        
        // Create a test file with disallowed extension
        $testFile = codecept_data_dir() . 'test-script.exe';
        file_put_contents($testFile, 'This is a test executable file.');
        
        // Try to upload the file
        $I->attachFile('FileUploadForm[files][]', 'test-script.exe');
        $I->click('Upload Files');
        
        // Should see validation error
        $I->see('File type not allowed');
        
        // Clean up
        if (file_exists($testFile)) {
            unlink($testFile);
        }
    }

    public function testFileSizeValidation(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to upload page
        $I->amOnPage('/file/upload');
        
        // This test would require creating a large file or mocking the validation
        // For now, we'll just check that the validation message exists in the interface
        $I->see('Maximum file size');
    }

    public function testFileSearch(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to file index
        $I->amOnPage('/file/index');
        
        // Check if search functionality exists
        if ($I->tryToSeeElement('#file-search')) {
            $I->fillField('#file-search', 'sample');
            $I->click('.search-btn');
            
            // Should filter results
            $I->see('sample-image.jpg');
            $I->dontSee('document.pdf');
        }
    }

    public function testFilePreview(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to file index
        $I->amOnPage('/file/index');
        
        // Check for preview functionality (for image files)
        if ($I->tryToSeeElement('[title="Preview"]')) {
            $I->click('[title="Preview"]');
            
            // Should show preview modal or page
            $I->waitForElementVisible('.file-preview');
            $I->see('File Preview');
        }
    }

    public function testDragAndDropUpload(FunctionalTester $I)
    {
        $admin = User::findOne(['username' => 'admin']);
        $I->amLoggedInAs($admin);
        
        // Go to upload page
        $I->amOnPage('/file/upload');
        
        // Check for drag and drop area
        $I->seeElement('.upload-area');
        $I->see('Drag and drop files here');
        
        // Check for JavaScript functionality indicators
        $I->seeElement('[data-upload-area]');
    }
}
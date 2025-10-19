<?php

namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;
use common\models\Tenant;
use common\models\User;
use common\models\Content;
use common\models\File;
use yii\helpers\Security;

/**
 * Sample data generation controller
 */
class SampleDataController extends Controller
{
    /**
     * Generate all sample data
     */
    public function actionGenerate()
    {
        $this->stdout("Generating sample data...\n");
        
        // Generate tenants
        $tenants = $this->generateTenants();
        $this->stdout("Generated " . count($tenants) . " sample tenants.\n");
        
        // Generate users for each tenant
        $totalUsers = 0;
        foreach ($tenants as $tenant) {
            $users = $this->generateUsers($tenant);
            $totalUsers += count($users);
            
            // Generate content for each tenant
            $this->generateContent($tenant, $users);
            
            // Generate sample files
            $this->generateFiles($tenant, $users);
        }
        
        $this->stdout("Generated {$totalUsers} sample users.\n");
        $this->stdout("Sample data generation completed successfully.\n");
        
        return ExitCode::OK;
    }
    
    /**
     * Generate sample tenants
     * @return Tenant[]
     */
    protected function generateTenants()
    {
        $tenants = [];
        
        $tenantData = [
            [
                'name' => 'Acme Corporation',
                'domain' => 'acme.example.com',
                'settings' => json_encode([
                    'theme' => 'default',
                    'logo' => '/uploads/logos/acme-logo.png',
                    'primaryColor' => '#007bff',
                    'maxUsers' => 50,
                    'maxStorage' => 1024 * 1024 * 1024, // 1GB
                ]),
                'status' => 1,
            ],
            [
                'name' => 'TechStart Inc',
                'domain' => 'techstart.example.com',
                'settings' => json_encode([
                    'theme' => 'modern',
                    'logo' => '/uploads/logos/techstart-logo.png',
                    'primaryColor' => '#28a745',
                    'maxUsers' => 25,
                    'maxStorage' => 512 * 1024 * 1024, // 512MB
                ]),
                'status' => 1,
            ],
            [
                'name' => 'Creative Agency',
                'domain' => 'creative.example.com',
                'settings' => json_encode([
                    'theme' => 'creative',
                    'logo' => '/uploads/logos/creative-logo.png',
                    'primaryColor' => '#dc3545',
                    'maxUsers' => 15,
                    'maxStorage' => 2048 * 1024 * 1024, // 2GB
                ]),
                'status' => 1,
            ],
        ];
        
        foreach ($tenantData as $data) {
            $tenant = new Tenant();
            $tenant->setAttributes($data);
            if ($tenant->save()) {
                $tenants[] = $tenant;
            } else {
                $this->stderr("Failed to create tenant: " . implode(', ', $tenant->getFirstErrors()) . "\n");
            }
        }
        
        return $tenants;
    }
    
    /**
     * Generate sample users for a tenant
     * @param Tenant $tenant
     * @return User[]
     */
    protected function generateUsers(Tenant $tenant)
    {
        $users = [];
        $auth = Yii::$app->authManager;
        
        $userData = [
            [
                'username' => 'admin_' . strtolower(str_replace(' ', '_', $tenant->name)),
                'email' => 'admin@' . $tenant->domain,
                'role' => 'admin',
                'status' => User::STATUS_ACTIVE,
            ],
            [
                'username' => 'editor_' . strtolower(str_replace(' ', '_', $tenant->name)),
                'email' => 'editor@' . $tenant->domain,
                'role' => 'editor',
                'status' => User::STATUS_ACTIVE,
            ],
            [
                'username' => 'viewer_' . strtolower(str_replace(' ', '_', $tenant->name)),
                'email' => 'viewer@' . $tenant->domain,
                'role' => 'viewer',
                'status' => User::STATUS_ACTIVE,
            ],
        ];
        
        foreach ($userData as $data) {
            $user = new User();
            $user->tenant_id = $tenant->id;
            $user->username = $data['username'];
            $user->email = $data['email'];
            $user->role = $data['role'];
            $user->status = $data['status'];
            $user->setPassword('password123'); // Default password for demo
            $user->generateAuthKey();
            $user->generateEmailVerificationToken();
            
            if ($user->save()) {
                // Assign RBAC role
                $role = $auth->getRole($data['role']);
                if ($role) {
                    // Check if assignment already exists
                    $existingAssignment = $auth->getAssignment($data['role'], $user->id);
                    if (!$existingAssignment) {
                        $auth->assign($role, $user->id);
                    }
                }
                $users[] = $user;
            } else {
                $this->stderr("Failed to create user: " . implode(', ', $user->getFirstErrors()) . "\n");
            }
        }
        
        return $users;
    }
    
    /**
     * Generate sample content for a tenant
     * @param Tenant $tenant
     * @param User[] $users
     */
    protected function generateContent(Tenant $tenant, array $users)
    {
        $editor = null;
        foreach ($users as $user) {
            if ($user->role === 'editor' || $user->role === 'admin') {
                $editor = $user;
                break;
            }
        }
        
        if (!$editor) {
            return;
        }
        
        $contentData = [
            [
                'title' => 'Welcome to ' . $tenant->name,
                'slug' => 'welcome-to-' . strtolower(str_replace(' ', '-', $tenant->name)),
                'body' => '<h1>Welcome to Our CMS</h1><p>This is a sample welcome article for <strong>' . $tenant->name . '</strong>. Our content management system provides powerful tools for creating and managing your content.</p><p>Features include:</p><ul><li>Rich text editing</li><li>File management</li><li>User roles and permissions</li><li>Audit logging</li></ul>',
                'excerpt' => 'Welcome to our content management system. This article introduces the key features available to you.',
                'status' => 'published',
            ],
            [
                'title' => 'Getting Started Guide',
                'slug' => 'getting-started-guide',
                'body' => '<h1>Getting Started</h1><p>This guide will help you get started with the CMS platform.</p><h2>Creating Content</h2><p>To create new content, navigate to the Content section and click "Create New Article".</p><h2>Managing Files</h2><p>Upload and organize your media files in the File Manager section.</p><h2>User Management</h2><p>Administrators can manage user accounts and assign roles in the User Management section.</p>',
                'excerpt' => 'A comprehensive guide to help you get started with the CMS platform.',
                'status' => 'published',
            ],
            [
                'title' => 'Draft Article Example',
                'slug' => 'draft-article-example',
                'body' => '<h1>This is a Draft</h1><p>This article is currently in draft status and not visible to viewers.</p><p>Use drafts to work on content before publishing.</p>',
                'excerpt' => 'An example of a draft article that is not yet published.',
                'status' => 'draft',
            ],
        ];
        
        foreach ($contentData as $data) {
            $content = new Content();
            $content->tenant_id = $tenant->id;
            $content->author_id = $editor->id;
            $content->setAttributes($data);
            
            if (!$content->save()) {
                $this->stderr("Failed to create content: " . implode(', ', $content->getFirstErrors()) . "\n");
            }
        }
    }
    
    /**
     * Generate sample files for a tenant
     * @param Tenant $tenant
     * @param User[] $users
     */
    protected function generateFiles(Tenant $tenant, array $users)
    {
        $uploader = null;
        foreach ($users as $user) {
            if ($user->role === 'editor' || $user->role === 'admin') {
                $uploader = $user;
                break;
            }
        }
        
        if (!$uploader) {
            return;
        }
        
        // Create sample files (placeholder entries)
        $currentDate = date('Y/m');
        $fileData = [
            [
                'filename' => 'sample-image-1.jpg',
                'original_name' => 'Company Logo.jpg',
                'mime_type' => 'image/jpeg',
                'size' => 245760, // 240KB
                'path' => 'uploads/' . $tenant->id . '/' . $currentDate . '/sample-image-1.jpg',
            ],
            [
                'filename' => 'sample-document.pdf',
                'original_name' => 'Company Brochure.pdf',
                'mime_type' => 'application/pdf',
                'size' => 1048576, // 1MB
                'path' => 'uploads/' . $tenant->id . '/' . $currentDate . '/sample-document.pdf',
            ],
            [
                'filename' => 'sample-text.txt',
                'original_name' => 'README.txt',
                'mime_type' => 'text/plain',
                'size' => 2048, // 2KB
                'path' => 'uploads/' . $tenant->id . '/' . $currentDate . '/sample-text.txt',
            ],
        ];
        
        foreach ($fileData as $data) {
            $file = new File();
            $file->tenant_id = $tenant->id;
            $file->uploader_id = $uploader->id;
            $file->setAttributes($data);
            
            // Create the directory if it doesn't exist
            $webRoot = dirname(__DIR__, 2) . '/frontend/web';
            $fullPath = $webRoot . '/' . $data['path'];
            $directory = dirname($fullPath);
            if (!is_dir($directory)) {
                \yii\helpers\FileHelper::createDirectory($directory);
            }
            
            // Create a sample file if it doesn't exist
            if (!file_exists($fullPath)) {
                $this->createSampleFile($fullPath, $data['mime_type'], $data['size']);
            }
            
            if (!$file->save()) {
                $this->stderr("Failed to create file record: " . implode(', ', $file->getFirstErrors()) . "\n");
            }
        }
    }
    
    /**
     * Create a sample file with appropriate content
     * @param string $filePath
     * @param string $mimeType
     * @param int $targetSize
     */
    protected function createSampleFile($filePath, $mimeType, $targetSize)
    {
        switch ($mimeType) {
            case 'text/plain':
                $content = "This is a sample text file created for demonstration purposes.\n";
                $content .= "It contains some placeholder text to simulate a real file.\n";
                $content .= str_repeat("Lorem ipsum dolor sit amet, consectetur adipiscing elit. ", 20);
                file_put_contents($filePath, $content);
                break;
                
            case 'image/jpeg':
                // Create a simple colored rectangle as a placeholder image
                if (extension_loaded('gd')) {
                    $width = 400;
                    $height = 300;
                    $image = imagecreate($width, $height);
                    $bgColor = imagecolorallocate($image, 100, 150, 200);
                    $textColor = imagecolorallocate($image, 255, 255, 255);
                    imagestring($image, 5, $width/2 - 50, $height/2 - 10, 'Sample Image', $textColor);
                    imagejpeg($image, $filePath, 80);
                    imagedestroy($image);
                } else {
                    // Fallback if GD extension is not available
                    file_put_contents($filePath, "Sample JPEG image placeholder");
                }
                break;
                
            case 'application/pdf':
                // Create a minimal PDF content
                $pdfContent = "%PDF-1.4\n1 0 obj\n<<\n/Type /Catalog\n/Pages 2 0 R\n>>\nendobj\n";
                $pdfContent .= "2 0 obj\n<<\n/Type /Pages\n/Kids [3 0 R]\n/Count 1\n>>\nendobj\n";
                $pdfContent .= "3 0 obj\n<<\n/Type /Page\n/Parent 2 0 R\n/MediaBox [0 0 612 792]\n>>\nendobj\n";
                $pdfContent .= "xref\n0 4\n0000000000 65535 f \n0000000009 00000 n \n0000000074 00000 n \n";
                $pdfContent .= "0000000120 00000 n \ntrailer\n<<\n/Size 4\n/Root 1 0 R\n>>\nstartxref\n";
                $pdfContent .= "179\n%%EOF";
                file_put_contents($filePath, $pdfContent);
                break;
                
            default:
                // Create a generic text file
                file_put_contents($filePath, "Sample file content for MIME type: " . $mimeType);
                break;
        }
    }
    
    /**
     * Clear all sample data
     */
    public function actionClear()
    {
        $this->stdout("Clearing sample data...\n");
        
        // Clear RBAC assignments first
        $auth = Yii::$app->authManager;
        $auth->removeAllAssignments();
        
        // Clear in reverse order to respect foreign key constraints
        File::deleteAll();
        Content::deleteAll();
        User::deleteAll();
        Tenant::deleteAll();
        
        $this->stdout("Sample data cleared successfully.\n");
        
        return ExitCode::OK;
    }
}
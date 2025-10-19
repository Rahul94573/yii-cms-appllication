<?php
return [
    'adminEmail' => 'admin@example.com',
    'supportEmail' => 'support@example.com',
    'senderEmail' => 'noreply@example.com',
    'senderName' => 'Multi-Tenant CMS',
    'user.passwordResetTokenExpire' => 3600,
    'user.passwordMinLength' => 8,
    
    // JWT Configuration
    'jwt.key' => 'your-secret-jwt-key-change-this-in-production',
    'jwt.expiration' => 3600, // 1 hour
    'jwt.issuer' => 'multi-tenant-cms',
    'jwt.audience' => 'multi-tenant-cms-api',
    
    // File Upload Configuration
    'upload.maxFileSize' => 10 * 1024 * 1024, // 10MB
    'upload.allowedExtensions' => ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt'],
    'upload.path' => '@frontend/web/uploads',
    'upload.url' => '/uploads',
    
    // Security Configuration
    'security.encryptionKey' => 'your-encryption-key-change-this-in-production',
    'security.cookieValidationKey' => 'your-cookie-validation-key-change-this-in-production',
    'security.sessionTimeout' => 3600, // 1 hour
    'security.maxLoginAttempts' => 5,
    'security.lockoutDuration' => 300, // 5 minutes
    
    // Cache Configuration
    'cache.duration' => 3600, // 1 hour
    'cache.keyPrefix' => 'cms_',
    
    // Pagination Configuration
    'pagination.defaultPageSize' => 20,
    'pagination.maxPageSize' => 100,
    
    // Audit Configuration
    'audit.retentionDays' => 365, // Keep audit logs for 1 year
    'audit.enableIpTracking' => true,
    'audit.enableUserAgentTracking' => true,
    
    // Tenant Configuration
    'tenant.defaultStatus' => 1, // Active
    'tenant.maxUsers' => 100, // Default max users per tenant
    'tenant.maxStorage' => 1024 * 1024 * 1024, // 1GB default storage limit
    
    // Content Configuration
    'content.defaultStatus' => 'draft',
    'content.autoSaveInterval' => 30, // seconds
    'content.maxTitleLength' => 255,
    'content.maxExcerptLength' => 500,
];

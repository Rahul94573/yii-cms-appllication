<?php
/**
 * Security configuration for the Multi-Tenant CMS
 */
return [
    // Password policy
    'passwordPolicy' => [
        'minLength' => 8,
        'requireUppercase' => true,
        'requireLowercase' => true,
        'requireNumbers' => true,
        'requireSpecialChars' => false,
        'maxAge' => 90, // days
        'preventReuse' => 5, // last N passwords
    ],
    
    // Session security
    'session' => [
        'timeout' => 3600, // 1 hour
        'regenerateId' => true,
        'httpOnly' => true,
        'secure' => false, // Set to true in production with HTTPS
        'sameSite' => 'Lax',
    ],
    
    // CSRF protection
    'csrf' => [
        'enabled' => true,
        'cookieName' => '_csrf',
        'headerName' => 'X-CSRF-Token',
    ],
    
    // Rate limiting
    'rateLimit' => [
        'login' => [
            'maxAttempts' => 5,
            'timeWindow' => 300, // 5 minutes
            'lockoutDuration' => 900, // 15 minutes
        ],
        'api' => [
            'maxRequests' => 100,
            'timeWindow' => 3600, // 1 hour
        ],
        'fileUpload' => [
            'maxUploads' => 10,
            'timeWindow' => 300, // 5 minutes
        ],
    ],
    
    // File upload security
    'fileUpload' => [
        'maxSize' => 10 * 1024 * 1024, // 10MB
        'allowedExtensions' => [
            'images' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'documents' => ['pdf', 'doc', 'docx', 'txt', 'rtf'],
            'archives' => ['zip', 'rar'],
        ],
        'allowedMimeTypes' => [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'text/plain',
            'text/rtf',
            'application/zip',
            'application/x-rar-compressed',
        ],
        'scanForMalware' => false, // Enable in production with antivirus
        'quarantinePath' => '@runtime/quarantine',
    ],
    
    // Content security
    'content' => [
        'allowedHtmlTags' => [
            'p', 'br', 'strong', 'em', 'u', 'ol', 'ul', 'li',
            'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
            'blockquote', 'a', 'img', 'table', 'thead', 'tbody', 'tr', 'td', 'th',
        ],
        'allowedAttributes' => [
            'a' => ['href', 'title', 'target'],
            'img' => ['src', 'alt', 'title', 'width', 'height'],
            'table' => ['class'],
            'td' => ['colspan', 'rowspan'],
            'th' => ['colspan', 'rowspan'],
        ],
        'maxLength' => 100000, // characters
    ],
    
    // API security
    'api' => [
        'enableCors' => true,
        'corsOrigins' => ['*'], // Restrict in production
        'corsHeaders' => ['Content-Type', 'Authorization', 'X-Requested-With'],
        'corsMethods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
        'jwtExpiration' => 3600, // 1 hour
        'refreshTokenExpiration' => 86400, // 24 hours
    ],
    
    // Audit and monitoring
    'audit' => [
        'logFailedLogins' => true,
        'logSuccessfulLogins' => true,
        'logDataChanges' => true,
        'logFileOperations' => true,
        'logApiAccess' => true,
        'retentionPeriod' => 365, // days
        'alertOnSuspiciousActivity' => true,
    ],
    
    // Encryption
    'encryption' => [
        'algorithm' => 'AES-256-CBC',
        'keyRotationInterval' => 90, // days
    ],
];
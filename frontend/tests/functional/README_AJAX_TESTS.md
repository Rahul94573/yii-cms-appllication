# AJAX and Real-Time Feature Tests

This document describes the comprehensive test suite for AJAX functionality and real-time features in the Multi-Tenant CMS.

## Test Files Overview

### 1. AjaxFeaturesCest.php
Tests core AJAX functionality including form submissions, validation, and error handling.

**Key Test Areas:**
- AJAX form submissions for content, user, and file operations
- Client-side and server-side validation via AJAX
- PJAX grid updates and filtering
- Auto-save functionality
- Error handling and status codes
- Tenant isolation in AJAX requests
- CSRF protection
- Session timeout handling
- Bulk actions via AJAX
- Search functionality

**Sample Tests:**
- `testAjaxFormSubmissionForContentCreation()` - Tests content creation via AJAX
- `testAjaxFormValidationErrors()` - Tests validation error responses
- `testAutoSaveFunctionality()` - Tests auto-save endpoints
- `testPjaxGridUpdates()` - Tests PJAX grid filtering and updates
- `testAjaxTenantIsolation()` - Ensures tenant data isolation in AJAX requests

### 2. RealTimeCest.php
Tests real-time features including collaborative editing, live updates, and notifications.

**Key Test Areas:**
- Real-time auto-save with conflict detection
- Collaborative editing notifications
- Live content preview
- Real-time statistics updates
- Form validation feedback
- Notification system
- Content update notifications
- User activity tracking
- Search suggestions
- System health monitoring

**Sample Tests:**
- `testRealTimeAutoSaveFeature()` - Tests auto-save with indicators
- `testCollaborativeEditingNotifications()` - Tests multi-user editing alerts
- `testLiveContentPreview()` - Tests real-time preview generation
- `testRealTimeStatisticsUpdates()` - Tests dashboard statistics updates
- `testRealTimeNotificationSystem()` - Tests notification delivery

### 3. FileUploadProgressCest.php
Tests file upload functionality with progress tracking and error handling.

**Key Test Areas:**
- Upload progress indicators
- Drag and drop functionality
- File validation (type, size, security)
- Progress tracking for single and multiple files
- Error handling and retry mechanisms
- Chunked file uploads
- Upload cancellation
- File preview generation
- Upload queue management
- Storage quota checks

**Sample Tests:**
- `testFileUploadProgressIndicators()` - Tests progress bar functionality
- `testDragAndDropFunctionality()` - Tests drag-and-drop upload interface
- `testFileUploadValidationErrors()` - Tests file validation via AJAX
- `testMultipleFileUploadProgress()` - Tests batch upload progress
- `testChunkedFileUpload()` - Tests large file chunked uploads

## Test Coverage

### AJAX Form Functionality
✅ Form submission via AJAX  
✅ Validation error handling  
✅ Success response processing  
✅ Loading states and indicators  
✅ Client-side validation  
✅ Server-side validation integration  

### Real-Time Features
✅ Auto-save functionality  
✅ Live preview updates  
✅ Collaborative editing notifications  
✅ Real-time statistics  
✅ Activity tracking  
✅ Notification system  

### File Upload Features
✅ Progress tracking  
✅ Drag and drop interface  
✅ File validation  
✅ Error handling  
✅ Retry mechanisms  
✅ Chunked uploads  
✅ Queue management  

### Security and Isolation
✅ CSRF protection  
✅ Tenant isolation  
✅ Session timeout handling  
✅ Permission validation  
✅ Input sanitization  

## JavaScript Integration Tests

The tests verify that the following JavaScript functionality is properly loaded and functional:

### Core CMS JavaScript (cms.js)
- AJAX form handling
- Auto-save functionality
- Real-time notifications
- Client-side validation
- File upload progress
- Collaborative editing features

### Key JavaScript Functions Tested
- `initializeAjaxForms()`
- `handleAjaxFormSubmission()`
- `performAutoSave()`
- `updateLivePreview()`
- `showNotification()`
- `initializeCollaborativeEditing()`

## Test Requirements Coverage

### Requirement 7.3 (AJAX Form Submissions)
✅ Forms use AJAX for seamless user experience  
✅ Client-side validation with server-side verification  
✅ Loading indicators and error handling  
✅ Form data serialization and submission  

### Requirement 7.4 (Real-Time Updates)
✅ Auto-save functionality for content editing  
✅ Live preview for content changes  
✅ Collaborative editing notifications  
✅ Real-time statistics and activity updates  

### File Upload Progress (Requirements 4.1, 7.4)
✅ Drag-and-drop file upload functionality  
✅ Upload progress bars and status updates  
✅ File validation feedback and error handling  
✅ Multiple file upload support  

## Running the Tests

### Prerequisites
1. Test database must be configured
2. Fixtures must be loaded
3. Web server must be running for functional tests

### Commands
```bash
# Run all AJAX tests
php vendor/bin/codecept run frontend/tests/functional/AjaxFeaturesCest.php

# Run real-time feature tests
php vendor/bin/codecept run frontend/tests/functional/RealTimeCest.php

# Run file upload tests
php vendor/bin/codecept run frontend/tests/functional/FileUploadProgressCest.php

# Run all functional tests
php vendor/bin/codecept run functional
```

### Test Configuration
Tests use the following fixtures:
- `TenantFixture` - Multi-tenant test data
- `UserFixture` - User accounts with different roles
- `ContentFixture` - Sample content for testing
- `FileFixture` - Sample files for upload testing

## Expected Endpoints

The tests expect the following AJAX endpoints to be implemented:

### Content Management
- `POST /content/create` - Create content via AJAX
- `POST /content/update` - Update content via AJAX
- `POST /content/auto-save` - Auto-save content drafts
- `POST /content/preview` - Generate live preview
- `GET /content/active-editors` - Get active editors
- `POST /content/editing-status` - Update editing status

### User Management
- `POST /user/create` - Create user via AJAX
- `POST /user/update` - Update user via AJAX
- `POST /user/validate-field` - Real-time field validation

### File Management
- `POST /file/upload-single` - Single file upload
- `POST /file/batch-upload` - Multiple file upload
- `GET /file/upload-progress` - Upload progress status
- `POST /file/validate-upload` - File validation
- `POST /file/cancel-upload` - Cancel upload

### System Endpoints
- `GET /audit-log/get-statistics` - Real-time statistics
- `GET /audit-log/get-users` - User filter data
- `POST /site/notify` - Send notifications
- `GET /site/health-check` - System health status

## Error Handling Tests

The test suite includes comprehensive error handling scenarios:

### HTTP Status Codes
- `200` - Success responses
- `400` - Bad Request (missing CSRF, invalid data)
- `401` - Unauthorized (session timeout)
- `403` - Forbidden (permission denied, tenant isolation)
- `404` - Not Found (invalid resources)
- `409` - Conflict (auto-save conflicts)
- `413` - Payload Too Large (file size limits)
- `422` - Unprocessable Entity (validation errors)
- `500` - Internal Server Error
- `507` - Insufficient Storage

### Error Response Format
Tests expect consistent JSON error responses:
```json
{
    "success": false,
    "message": "Error description",
    "errors": {
        "field_name": ["Error message"]
    }
}
```

## Performance Considerations

The tests include scenarios for:
- Large file uploads with progress tracking
- Multiple concurrent AJAX requests
- Auto-save frequency and conflict resolution
- Real-time update polling intervals
- Client-side validation performance

## Browser Compatibility

Tests verify JavaScript functionality that should work across:
- Modern browsers with XMLHttpRequest support
- jQuery-based AJAX implementations
- Bootstrap 5 compatible interfaces
- File API support for drag-and-drop uploads

## Maintenance Notes

When adding new AJAX functionality:
1. Add corresponding test methods to appropriate test class
2. Verify endpoint URLs match actual implementation
3. Test both success and error scenarios
4. Include tenant isolation tests for multi-tenant features
5. Add performance tests for resource-intensive operations
6. Update this documentation with new test coverage
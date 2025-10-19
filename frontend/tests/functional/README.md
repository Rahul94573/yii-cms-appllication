# Frontend Functional Tests

This directory contains comprehensive functional tests for the Multi-Tenant CMS frontend interface.

## Test Coverage

### 1. Authentication and Login Tests (`LoginCest.php`)
- **Basic login validation**: Empty fields, wrong password, inactive accounts
- **Role-based login**: Admin, editor, and viewer login workflows
- **Tenant context verification**: Ensures proper tenant isolation after login
- **Session management**: Logout, session timeout, remember me functionality
- **Security features**: Brute force protection, login redirects
- **Multi-tenant scenarios**: Cross-tenant login verification

### 2. Content Management Tests (`ContentCest.php`)
- **Authentication requirements**: Ensures content pages require login
- **Role-based access control**: Different permissions for admin, editor, viewer
- **Content CRUD operations**: Create, read, update, delete workflows
- **Content status workflow**: Draft to published transitions
- **Tenant isolation**: Prevents cross-tenant content access
- **Form validation**: Required field validation and error handling
- **Rich text editing**: Content creation with formatting

### 3. File Management Tests (`FileCest.php`)
- **Authentication requirements**: File management requires login
- **Role-based permissions**: Upload, download, delete based on user role
- **File upload workflow**: Single and multiple file uploads
- **File validation**: Type, size, and security validation
- **Tenant isolation**: File separation between tenants
- **File operations**: Download, preview, search functionality
- **Drag and drop**: Modern upload interface testing

### 4. User Management Tests (`UserManagementCest.php`)
- **Admin-only access**: User management restricted to administrators
- **User CRUD operations**: Create, update, delete user accounts
- **Role assignment**: Admin, editor, viewer role management
- **Status management**: Active/inactive user status control
- **Password management**: Password change workflows
- **Tenant isolation**: User management within tenant boundaries
- **Form validation**: User creation and update validation

### 5. Audit Log Tests (`AuditLogCest.php`)
- **Access control**: Role-based audit log access
- **Log viewing**: Comprehensive activity tracking display
- **Filtering and search**: Date, user, and action type filters
- **Export functionality**: Audit data export capabilities
- **Real-time updates**: Live log refresh functionality
- **Tenant isolation**: Audit logs separated by tenant

## Test Features

### Multi-Tenant Testing
All tests verify proper tenant isolation:
- Users can only see data from their own tenant
- Cross-tenant access attempts are blocked (403 Forbidden)
- Tenant context is maintained throughout user sessions

### Role-Based Access Control
Tests verify three user roles:
- **Admin**: Full access to all features including user management
- **Editor**: Content and file management, limited user viewing
- **Viewer**: Read-only access to published content and files

### Security Testing
- Authentication requirements for all protected pages
- Authorization checks for role-based features
- Input validation and XSS protection
- Session management and timeout handling
- Brute force protection mechanisms

### User Experience Testing
- Form validation and error messaging
- AJAX functionality and real-time updates
- Responsive design and mobile compatibility
- File upload progress and drag-and-drop
- Rich text editor integration

## Test Data and Fixtures

### Fixtures Used
- `TenantFixture`: Sample tenant organizations
- `UserFixture`: Test users with different roles
- `ContentFixture`: Sample articles and pages
- `FileFixture`: Test media files and documents

### Test Data Structure
- **Tenant 1**: Primary test tenant with admin, editor, viewer users
- **Tenant 2**: Secondary tenant for isolation testing
- **Sample Content**: Published and draft articles for testing
- **Test Files**: Various file types for upload/download testing

## Running the Tests

```bash
# Run all functional tests
vendor/bin/codecept run functional

# Run specific test class
vendor/bin/codecept run functional ContentCest

# Run with verbose output
vendor/bin/codecept run functional --verbose

# Run specific test method
vendor/bin/codecept run functional ContentCest:testContentCreationWorkflow
```

## Test Environment Setup

The tests require:
1. Test database configuration in `common/config/test-local.php`
2. Proper fixture data loading
3. Web server running for functional testing
4. All CMS models and controllers implemented

## Coverage Areas

### ✅ Implemented Tests
- User authentication and session management
- Content management workflows
- File upload and management
- User administration (admin only)
- Audit log viewing and filtering
- Role-based access control
- Tenant isolation verification
- Form validation and error handling

### 🔄 Test Scenarios Covered
- Happy path workflows for all major features
- Error conditions and validation failures
- Security boundary testing
- Cross-tenant access prevention
- Role permission enforcement
- Session and authentication edge cases

## Notes

- Tests use Codeception framework with Yii2 module
- Database transactions ensure test isolation
- Fixtures provide consistent test data
- Tests verify both functionality and security
- Comprehensive coverage of frontend user workflows
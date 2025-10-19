<?php

namespace frontend\tests\functional;

use frontend\tests\FunctionalTester;
use common\fixtures\UserFixture;
use common\fixtures\TenantFixture;
use common\models\User;

class LoginCest
{
    /**
     * Load fixtures before db transaction begin
     */
    public function _fixtures()
    {
        return [
            'tenant' => TenantFixture::class,
            'user' => UserFixture::class,
        ];
    }

    public function _before(FunctionalTester $I)
    {
        $I->amOnRoute('site/login');
    }

    protected function formParams($login, $password)
    {
        return [
            'LoginForm[username]' => $login,
            'LoginForm[password]' => $password,
        ];
    }

    public function checkEmpty(FunctionalTester $I)
    {
        $I->submitForm('#login-form', $this->formParams('', ''));
        $I->seeValidationError('Username cannot be blank.');
        $I->seeValidationError('Password cannot be blank.');
    }

    public function checkWrongPassword(FunctionalTester $I)
    {
        $I->submitForm('#login-form', $this->formParams('admin', 'wrong'));
        $I->seeValidationError('Incorrect username or password.');
    }

    public function checkInactiveAccount(FunctionalTester $I)
    {
        // Create inactive user for testing
        $inactiveUser = new User([
            'username' => 'inactive',
            'email' => 'inactive@tenant1.com',
            'tenant_id' => 1,
            'role' => 'viewer',
            'status' => User::STATUS_INACTIVE,
        ]);
        $inactiveUser->setPassword('password123');
        $inactiveUser->generateAuthKey();
        $inactiveUser->save();

        $I->submitForm('#login-form', $this->formParams('inactive', 'password123'));
        $I->seeValidationError('Incorrect username or password');
    }

    public function checkValidAdminLogin(FunctionalTester $I)
    {
        $I->submitForm('#login-form', $this->formParams('admin', 'password'));
        $I->see('Logout (admin)', 'form button[type=submit]');
        $I->dontSeeLink('Login');
        $I->dontSeeLink('Signup');
        
        // Admin should see admin-specific navigation
        $I->see('User Management');
        $I->see('Content Management');
        $I->see('File Management');
        $I->see('Audit Logs');
    }

    public function checkValidEditorLogin(FunctionalTester $I)
    {
        $I->submitForm('#login-form', $this->formParams('editor', 'password'));
        $I->see('Logout (editor)', 'form button[type=submit]');
        
        // Editor should see limited navigation
        $I->see('Content Management');
        $I->see('File Management');
        $I->see('Audit Logs');
        $I->dontSee('User Management'); // Should not see user management
    }

    public function checkValidViewerLogin(FunctionalTester $I)
    {
        $I->submitForm('#login-form', $this->formParams('viewer', 'password'));
        $I->see('Logout (viewer)', 'form button[type=submit]');
        
        // Viewer should see very limited navigation
        $I->see('Content Management');
        $I->see('File Management');
        $I->dontSee('User Management'); // Should not see user management
        $I->dontSee('Audit Logs'); // Should not see audit logs
    }

    public function testTenantContextAfterLogin(FunctionalTester $I)
    {
        // Login as admin from tenant 1
        $I->submitForm('#login-form', $this->formParams('admin', 'password'));
        
        // Check that tenant context is properly set
        $I->amOnPage('/content/index');
        $I->see('Tenant One'); // Should see tenant name in interface
        
        // Should only see tenant 1 content
        $I->see('Sample Article');
        $I->dontSee('Tenant 2 Article');
    }

    public function testLogoutWorkflow(FunctionalTester $I)
    {
        // Login first
        $I->submitForm('#login-form', $this->formParams('admin', 'password'));
        $I->see('Logout (admin)');
        
        // Logout
        $I->click('Logout (admin)');
        
        // Should be redirected to login page
        $I->seeCurrentUrlEquals('/site/login');
        $I->see('Please fill out the following fields to login');
        $I->seeLink('Login');
    }

    public function testSessionTimeout(FunctionalTester $I)
    {
        // Login
        $I->submitForm('#login-form', $this->formParams('admin', 'password'));
        
        // Simulate session timeout by clearing session
        $I->resetCookie('advanced-frontend');
        
        // Try to access protected page
        $I->amOnPage('/content/index');
        
        // Should be redirected to login
        $I->seeCurrentUrlEquals('/site/login');
    }

    public function testRememberMeLogin(FunctionalTester $I)
    {
        // Login with remember me checked
        $I->checkOption('LoginForm[rememberMe]');
        $I->submitForm('#login-form', $this->formParams('admin', 'password'));
        
        // Should be logged in
        $I->see('Logout (admin)');
        
        // Check that remember me cookie is set
        $I->seeCookie('_identity-frontend');
    }

    public function testMultipleTenantLogin(FunctionalTester $I)
    {
        // Login as admin from tenant 1
        $I->submitForm('#login-form', $this->formParams('admin', 'password'));
        $I->see('Logout (admin)');
        
        // Logout
        $I->click('Logout (admin)');
        
        // Login as admin from tenant 2 (if exists)
        $tenant2Admin = User::findOne(['username' => 'admin2']);
        if ($tenant2Admin) {
            $I->submitForm('#login-form', $this->formParams('admin2', 'password'));
            $I->see('Logout (admin2)');
            
            // Should see different tenant context
            $I->amOnPage('/content/index');
            $I->see('Tenant Two');
        }
    }

    public function testLoginRedirect(FunctionalTester $I)
    {
        // Try to access protected page while not logged in
        $I->amOnPage('/content/index');
        
        // Should be redirected to login with return URL
        $I->seeCurrentUrlEquals('/site/login');
        
        // Login
        $I->submitForm('#login-form', $this->formParams('admin', 'password'));
        
        // Should be redirected back to original page
        $I->seeInCurrentUrl('/content/index');
    }

    public function testBruteForceProtection(FunctionalTester $I)
    {
        // Attempt multiple failed logins
        for ($i = 0; $i < 5; $i++) {
            $I->submitForm('#login-form', $this->formParams('admin', 'wrongpassword'));
            $I->seeValidationError('Incorrect username or password');
        }
        
        // After multiple attempts, should see additional security measures
        // This would depend on the actual implementation
        $I->submitForm('#login-form', $this->formParams('admin', 'wrongpassword'));
        // Could check for CAPTCHA, account lockout, etc.
    }
}

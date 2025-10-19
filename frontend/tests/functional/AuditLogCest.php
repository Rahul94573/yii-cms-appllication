<?php

namespace frontend\tests\functional;

use frontend\tests\FunctionalTester;
use common\models\User;
use common\models\AuditLog;

class AuditLogCest
{
    public function _before(FunctionalTester $I)
    {
        // This method runs before each test
    }

    public function testAuditLogIndexRequiresAuthentication(FunctionalTester $I)
    {
        $I->amOnPage('/audit-log/index');
        $I->seeCurrentUrlEquals('/site/login');
    }

    public function testAuditLogIndexForAdmin(FunctionalTester $I)
    {
        // Create a test user with admin role
        $user = new User([
            'username' => 'testadmin',
            'email' => 'testadmin@example.com',
            'role' => 'admin',
            'tenant_id' => 1,
            'status' => User::STATUS_ACTIVE,
        ]);
        $user->setPassword('password123');
        $user->generateAuthKey();
        $user->save();

        // Login as admin
        $I->amLoggedInAs($user);
        
        // Visit audit log page
        $I->amOnPage('/audit-log/index');
        $I->seeResponseCodeIs(200);
        $I->see('Audit Logs');
        $I->see('Monitor system activity and user actions');
        
        // Check for key elements
        $I->seeElement('.cms-stats-card');
        $I->seeElement('#audit-log-grid');
        $I->seeElement('#refresh-logs');
        $I->seeElement('#export-logs');
        $I->seeElement('[data-bs-target="#filterModal"]');
    }

    public function testAuditLogExportFunctionality(FunctionalTester $I)
    {
        // Create a test user with admin role
        $user = new User([
            'username' => 'testadmin2',
            'email' => 'testadmin2@example.com',
            'role' => 'admin',
            'tenant_id' => 1,
            'status' => User::STATUS_ACTIVE,
        ]);
        $user->setPassword('password123');
        $user->generateAuthKey();
        $user->save();

        // Create some test audit log entries
        AuditLog::log('login', 1, $user->id);
        AuditLog::log('create', 1, $user->id, 'Content', 1, ['title' => 'Test Content']);

        // Login as admin
        $I->amLoggedInAs($user);
        
        // Visit audit log page
        $I->amOnPage('/audit-log/index');
        
        // Test export functionality (this would trigger a download)
        $I->click('#export-logs');
        // Note: In a real test, you might want to check for the download response
    }

    public function testAuditLogFiltering(FunctionalTester $I)
    {
        // Create a test user with admin role
        $user = new User([
            'username' => 'testadmin3',
            'email' => 'testadmin3@example.com',
            'role' => 'admin',
            'tenant_id' => 1,
            'status' => User::STATUS_ACTIVE,
        ]);
        $user->setPassword('password123');
        $user->generateAuthKey();
        $user->save();

        // Login as admin
        $I->amLoggedInAs($user);
        
        // Visit audit log page
        $I->amOnPage('/audit-log/index');
        
        // Test quick filters
        $I->click('#filter-login');
        $I->waitForElementVisible('#audit-log-pjax');
        
        // Test advanced filter modal
        $I->click('[data-bs-target="#filterModal"]');
        $I->waitForElementVisible('#filterModal');
        $I->see('Advanced Filter');
        
        // Test date range selection
        $I->selectOption('#date-range', 'today');
        $I->click('#apply-filters');
    }

    public function testAuditLogViewDetails(FunctionalTester $I)
    {
        // Create a test user with admin role
        $user = new User([
            'username' => 'testadmin4',
            'email' => 'testadmin4@example.com',
            'role' => 'admin',
            'tenant_id' => 1,
            'status' => User::STATUS_ACTIVE,
        ]);
        $user->setPassword('password123');
        $user->generateAuthKey();
        $user->save();

        // Create a test audit log entry
        $auditLog = AuditLog::log('update', 1, $user->id, 'Content', 1, [
            'title' => ['old' => 'Old Title', 'new' => 'New Title'],
            'status' => ['old' => 'draft', 'new' => 'published']
        ]);

        // Login as admin
        $I->amLoggedInAs($user);
        
        // Visit audit log page
        $I->amOnPage('/audit-log/index');
        
        // Click on view details button (if audit log entries exist)
        if ($I->tryToSeeElement('.view-details')) {
            $I->click('.view-details');
            $I->waitForElementVisible('#logDetailsModal');
            $I->see('Log Details');
        }
    }

    public function testAuditLogAccessForEditor(FunctionalTester $I)
    {
        // Create a test user with editor role
        $user = new User([
            'username' => 'testeditor',
            'email' => 'testeditor@example.com',
            'role' => 'editor',
            'tenant_id' => 1,
            'status' => User::STATUS_ACTIVE,
        ]);
        $user->setPassword('password123');
        $user->generateAuthKey();
        $user->save();

        // Login as editor
        $I->amLoggedInAs($user);
        
        // Visit audit log page - should be accessible for editors too
        $I->amOnPage('/audit-log/index');
        $I->seeResponseCodeIs(200);
        $I->see('Audit Logs');
    }

    public function testAuditLogAccessForViewer(FunctionalTester $I)
    {
        // Create a test user with viewer role
        $user = new User([
            'username' => 'testviewer',
            'email' => 'testviewer@example.com',
            'role' => 'viewer',
            'tenant_id' => 1,
            'status' => User::STATUS_ACTIVE,
        ]);
        $user->setPassword('password123');
        $user->generateAuthKey();
        $user->save();

        // Login as viewer
        $I->amLoggedInAs($user);
        
        // Visit audit log page - should be forbidden for viewers
        $I->amOnPage('/audit-log/index');
        $I->seeResponseCodeIs(403); // Forbidden
    }
}
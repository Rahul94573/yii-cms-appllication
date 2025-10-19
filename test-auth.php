<?php

// Simple authentication test script
require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/common/config/bootstrap.php';
require __DIR__ . '/console/config/bootstrap.php';

$config = yii\helpers\ArrayHelper::merge(
    require __DIR__ . '/common/config/main.php',
    require __DIR__ . '/common/config/main-local.php',
    require __DIR__ . '/console/config/main.php',
    require __DIR__ . '/console/config/main-local.php'
);

$application = new yii\console\Application($config);

echo "Testing Authentication Functionality\n";
echo "====================================\n\n";

// Test 1: Check if sample users exist
echo "1. Checking sample users...\n";
$users = \common\models\User::find()->limit(3)->all();
foreach ($users as $user) {
    echo "   - User: {$user->username} (Role: {$user->role}, Tenant: {$user->tenant_id})\n";
}
echo "\n";

// Test 2: Test password validation
echo "2. Testing password validation...\n";
if (!empty($users)) {
    $testUser = $users[0];
    echo "   Testing user: {$testUser->username}\n";
    
    // Test correct password (sample data uses 'password123')
    $isValid = $testUser->validatePassword('password123');
    echo "   - Password 'password123': " . ($isValid ? "✓ Valid" : "✗ Invalid") . "\n";
    
    // Test wrong password
    $isValid = $testUser->validatePassword('wrongpassword');
    echo "   - Password 'wrongpassword': " . ($isValid ? "✗ Should be invalid" : "✓ Correctly invalid") . "\n";
}
echo "\n";

// Test 3: Test LoginForm
echo "3. Testing LoginForm...\n";
if (!empty($users)) {
    $testUser = $users[0];
    
    $loginForm = new \common\models\LoginForm();
    $loginForm->username = $testUser->username;
    $loginForm->password = 'password123';
    $loginForm->rememberMe = false;
    
    // Validate the form
    $isValid = $loginForm->validate();
    echo "   - LoginForm validation: " . ($isValid ? "✓ Valid" : "✗ Invalid") . "\n";
    
    if (!$isValid) {
        echo "   - Errors: " . implode(', ', $loginForm->getFirstErrors()) . "\n";
    }
    
    // Test user lookup
    $foundUser = \common\models\User::findByUsernameGlobal($testUser->username);
    echo "   - User lookup: " . ($foundUser ? "✓ Found" : "✗ Not found") . "\n";
}
echo "\n";

// Test 4: Test SignupForm
echo "4. Testing SignupForm...\n";
$signupForm = new \frontend\models\SignupForm();
$signupForm->username = 'testuser_' . time();
$signupForm->email = 'test_' . time() . '@example.com';
$signupForm->password = 'testpassword123';

$isValid = $signupForm->validate();
echo "   - SignupForm validation: " . ($isValid ? "✓ Valid" : "✗ Invalid") . "\n";

if (!$isValid) {
    echo "   - Errors: " . implode(', ', $signupForm->getFirstErrors()) . "\n";
}
echo "\n";

// Test 5: Check tenant availability
echo "5. Checking tenant availability...\n";
$tenants = \common\models\Tenant::find()->where(['status' => 1])->all();
echo "   - Active tenants: " . count($tenants) . "\n";
foreach ($tenants as $tenant) {
    echo "     * {$tenant->name} (ID: {$tenant->id}, Domain: {$tenant->domain})\n";
}
echo "\n";

// Test 6: Check RBAC roles
echo "6. Checking RBAC roles...\n";
$auth = Yii::$app->authManager;
$roles = $auth->getRoles();
echo "   - Available roles: " . implode(', ', array_keys($roles)) . "\n";

if (!empty($users)) {
    $testUser = $users[0];
    $assignments = $auth->getAssignments($testUser->id);
    echo "   - User {$testUser->username} roles: " . implode(', ', array_keys($assignments)) . "\n";
}

echo "\nAuthentication test completed!\n";
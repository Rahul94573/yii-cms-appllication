<?php

namespace backend\controllers\api;

use Yii;
use yii\rest\Controller;
use yii\web\Response;
use yii\web\BadRequestHttpException;
use yii\web\UnauthorizedHttpException;
use yii\filters\auth\HttpBearerAuth;
use yii\filters\Cors;
use common\models\User;
use common\models\Tenant;
use common\models\LoginForm;

/**
 * Authentication API Controller
 * 
 * Handles user authentication, logout, and JWT token management
 * with tenant-aware authentication support.
 */
class AuthController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        $behaviors = parent::behaviors();
        
        // Enable CORS for API access
        $behaviors['corsFilter'] = [
            'class' => Cors::class,
            'cors' => [
                'Origin' => ['*'],
                'Access-Control-Request-Method' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'],
                'Access-Control-Request-Headers' => ['*'],
                'Access-Control-Allow-Credentials' => true,
                'Access-Control-Max-Age' => 86400,
            ],
        ];

        // Set response format to JSON
        $behaviors['contentNegotiator']['formats']['application/json'] = Response::FORMAT_JSON;
        
        // Configure authentication for protected actions
        $behaviors['authenticator'] = [
            'class' => HttpBearerAuth::class,
            'except' => ['login', 'options'], // Allow login without authentication
        ];

        return $behaviors;
    }

    /**
     * {@inheritdoc}
     */
    protected function verbs()
    {
        return [
            'login' => ['POST'],
            'logout' => ['POST'],
            'refresh' => ['POST'],
        ];
    }

    /**
     * User login with tenant-aware authentication
     * 
     * @return array Login response with JWT token
     * @throws BadRequestHttpException
     * @throws UnauthorizedHttpException
     */
    public function actionLogin()
    {
        $request = Yii::$app->request;
        $username = $request->post('username');
        $password = $request->post('password');
        $tenantDomain = $request->post('tenant_domain');

        if (!$username || !$password) {
            throw new BadRequestHttpException('Username and password are required');
        }

        // Find tenant by domain if provided
        $tenant = null;
        if ($tenantDomain) {
            $tenant = Tenant::findOne(['domain' => $tenantDomain, 'status' => 1]);
            if (!$tenant) {
                throw new UnauthorizedHttpException('Invalid tenant domain');
            }
        }

        // Find user with tenant context
        $user = null;
        if ($tenant) {
            $user = User::findByUsername($username, $tenant->id);
        } else {
            // If no tenant specified, find user globally (for backward compatibility)
            $user = User::findByUsernameGlobal($username);
        }

        if (!$user || !$user->validatePassword($password)) {
            throw new UnauthorizedHttpException('Invalid username or password');
        }

        // Validate tenant access if tenant was specified
        if ($tenant && !$user->validateTenantAccess($tenant->id)) {
            throw new UnauthorizedHttpException('User does not have access to this tenant');
        }

        // Generate JWT token
        $token = $this->generateJwtToken($user);

        // Log successful authentication
        Yii::info("User {$user->username} (ID: {$user->id}) logged in successfully", __METHOD__);

        return [
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'email' => $user->email,
                    'role' => $user->role,
                    'tenant_id' => $user->tenant_id,
                    'tenant' => $user->tenant ? [
                        'id' => $user->tenant->id,
                        'name' => $user->tenant->name,
                        'domain' => $user->tenant->domain,
                    ] : null,
                ],
                'expires_at' => time() + Yii::$app->params['jwt.expiration'],
            ]
        ];
    }

    /**
     * User logout
     * 
     * @return array Logout response
     */
    public function actionLogout()
    {
        $user = Yii::$app->user->identity;
        
        if ($user) {
            // Log logout action
            Yii::info("User {$user->username} (ID: {$user->id}) logged out", __METHOD__);
        }

        // In a JWT implementation, logout is typically handled client-side
        // by removing the token. Server-side token blacklisting could be
        // implemented here if needed.
        
        return [
            'success' => true,
            'message' => 'Logout successful'
        ];
    }

    /**
     * Refresh JWT token
     * 
     * @return array New token response
     * @throws UnauthorizedHttpException
     */
    public function actionRefresh()
    {
        $user = Yii::$app->user->identity;
        
        if (!$user) {
            throw new UnauthorizedHttpException('Invalid or expired token');
        }

        // Generate new JWT token
        $token = $this->generateJwtToken($user);

        return [
            'success' => true,
            'message' => 'Token refreshed successfully',
            'data' => [
                'token' => $token,
                'expires_at' => time() + Yii::$app->params['jwt.expiration'],
            ]
        ];
    }

    /**
     * Generate JWT token for user
     * 
     * @param User $user
     * @return string JWT token
     */
    protected function generateJwtToken($user)
    {
        $key = Yii::$app->params['jwt.key'];
        $expiration = time() + Yii::$app->params['jwt.expiration'];

        $payload = [
            'iss' => Yii::$app->params['jwt.issuer'] ?? 'multi-tenant-cms',
            'aud' => Yii::$app->params['jwt.audience'] ?? 'multi-tenant-cms-api',
            'iat' => time(),
            'exp' => $expiration,
            'sub' => $user->id,
            'username' => $user->username,
            'tenant_id' => $user->tenant_id,
            'role' => $user->role,
        ];

        return \Firebase\JWT\JWT::encode($payload, $key, 'HS256');
    }

    /**
     * Handle OPTIONS requests for CORS
     * 
     * @return array Empty response for preflight requests
     */
    public function actionOptions()
    {
        return [];
    }
}
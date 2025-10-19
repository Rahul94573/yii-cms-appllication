<?php

namespace common\components;

use Yii;
use yii\filters\auth\AuthMethod;
use yii\web\UnauthorizedHttpException;
use common\models\User;

/**
 * JWT Authentication Filter
 * 
 * Handles JWT token validation and user authentication for API requests.
 */
class JwtAuth extends AuthMethod
{
    /**
     * {@inheritdoc}
     */
    public function authenticate($user, $request, $response)
    {
        $authHeader = $request->getHeaders()->get('Authorization');
        
        if ($authHeader !== null && preg_match('/^Bearer\s+(.*?)$/', $authHeader, $matches)) {
            $token = $matches[1];
            
            try {
                $identity = $this->validateJwtToken($token);
                if ($identity) {
                    return $identity;
                }
            } catch (\Exception $e) {
                Yii::error("JWT validation failed: " . $e->getMessage(), __METHOD__);
            }
        }

        return null;
    }

    /**
     * Validate JWT token and return user identity
     * 
     * @param string $token JWT token
     * @return User|null User identity or null if invalid
     * @throws UnauthorizedHttpException
     */
    protected function validateJwtToken($token)
    {
        try {
            $key = Yii::$app->params['jwt.key'];
            $decoded = \Firebase\JWT\JWT::decode($token, new \Firebase\JWT\Key($key, 'HS256'));
            
            // Validate token structure
            if (!isset($decoded->sub) || !isset($decoded->tenant_id)) {
                throw new UnauthorizedHttpException('Invalid token structure');
            }

            // Find user by ID and validate tenant
            $user = User::findOne([
                'id' => $decoded->sub,
                'tenant_id' => $decoded->tenant_id,
                'status' => User::STATUS_ACTIVE
            ]);

            if (!$user) {
                throw new UnauthorizedHttpException('User not found or inactive');
            }

            // Validate token data matches user
            if ($user->username !== $decoded->username || $user->role !== $decoded->role) {
                throw new UnauthorizedHttpException('Token data mismatch');
            }

            return $user;
            
        } catch (\Firebase\JWT\ExpiredException $e) {
            throw new UnauthorizedHttpException('Token has expired');
        } catch (\Firebase\JWT\BeforeValidException $e) {
            throw new UnauthorizedHttpException('Token not yet valid');
        } catch (\Exception $e) {
            throw new UnauthorizedHttpException('Token validation failed');
        }
    }
}
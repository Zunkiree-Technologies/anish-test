<?php
/**
 * Prime Tiles Auth Controller
 *
 * Handles admin authentication
 */

class AuthController
{
    /**
     * Admin login
     */
    public function login(array $params, array $body): void
    {
        $username = trim($body['username'] ?? '');
        $password = $body['password'] ?? '';

        // Validate input
        $errors = [];

        if (empty($username)) {
            $errors['username'] = 'Username is required';
        }

        if (empty($password)) {
            $errors['password'] = 'Password is required';
        }

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // Find user
        $user = Database::queryOne(
            "SELECT id, username, email, password_hash FROM admin_users WHERE username = ?",
            [$username]
        );

        if (!$user) {
            Response::error('Invalid credentials', 401);
        }

        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            Response::error('Invalid credentials', 401);
        }

        // Update last login
        Database::update(
            'admin_users',
            ['last_login' => date('Y-m-d H:i:s')],
            'id = ?',
            [$user['id']]
        );

        // Generate JWT
        $token = JWT::generate([
            'user_id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email']
        ]);

        Response::success([
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email']
            ]
        ], 'Login successful');
    }

    /**
     * Change password
     */
    public function changePassword(array $params, array $body): void
    {
        $authUser = JWT::authenticate();

        if (!$authUser) {
            Response::unauthorized();
        }

        $currentPassword = $body['current_password'] ?? '';
        $newPassword = $body['new_password'] ?? '';
        $confirmPassword = $body['confirm_password'] ?? '';

        // Validate
        $errors = [];

        if (empty($currentPassword)) {
            $errors['current_password'] = 'Current password is required';
        }

        if (empty($newPassword)) {
            $errors['new_password'] = 'New password is required';
        } elseif (strlen($newPassword) < 8) {
            $errors['new_password'] = 'Password must be at least 8 characters';
        }

        if ($newPassword !== $confirmPassword) {
            $errors['confirm_password'] = 'Passwords do not match';
        }

        if (!empty($errors)) {
            Response::validationError($errors);
        }

        // Get user
        $user = Database::queryOne(
            "SELECT id, password_hash FROM admin_users WHERE id = ?",
            [$authUser['user_id']]
        );

        if (!$user) {
            Response::notFound('User not found');
        }

        // Verify current password
        if (!password_verify($currentPassword, $user['password_hash'])) {
            Response::error('Current password is incorrect', 400);
        }

        // Update password
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        Database::update(
            'admin_users',
            ['password_hash' => $newHash],
            'id = ?',
            [$user['id']]
        );

        Response::success(null, 'Password changed successfully');
    }
}

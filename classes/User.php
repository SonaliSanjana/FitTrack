<?php
/**
 * FitTrack - User Model Class
 */

require_once __DIR__ . '/Model.php';

class User extends Model {
    protected static string $table = 'users';

    /**
     * Authenticate a user by username/email and password
     */
    public static function authenticate(string $usernameOrEmail, string $password): ?array {
        $input = trim($usernameOrEmail);
        $sql = "SELECT u.*, r.role_name 
                FROM `users` u
                JOIN `roles` r ON u.role_id = r.id
                WHERE (u.username = :uname OR u.email = :email) 
                  AND u.status = 'Active' 
                LIMIT 1";
        
        $user = Database::fetchOne($sql, [
            ':uname' => $input,
            ':email' => $input
        ]);

        if ($user && password_verify($password, $user['password_hash'])) {
            // Update last login timestamp
            Database::query("UPDATE `users` SET last_login = NOW() WHERE id = :id", [':id' => $user['id']]);
            return $user;
        }

        return null;
    }

    /**
     * Log user into session
     */
    public static function login(array $user): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        // Regenerate session ID to prevent session fixation if headers not sent
        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role_id'] = $user['role_id'];
        $_SESSION['role_name'] = $user['role_name'];
        $_SESSION['permissions'] = json_decode($user['permissions'] ?? '[]', true) ?? [];
        $_SESSION['avatar'] = $user['avatar'] ?? null;
    }

    /**
     * Log user out of session
     */
    public static function logout(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }
}

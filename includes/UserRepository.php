<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class UserRepository
{
    public function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => mb_strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByVerificationToken(string $token): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM users WHERE email_verification_token = :token LIMIT 1");
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = Database::connection()->prepare("
            INSERT INTO users (full_name, email, phone, password_hash, email_verification_token, status)
            VALUES (:full_name, :email, :phone, :password_hash, :token, 'active')
        ");
        $stmt->execute([
            'full_name' => $data['full_name'],
            'email' => mb_strtolower(trim($data['email'])),
            'phone' => $data['phone'] ?? null,
            'password_hash' => $data['password_hash'],
            'token' => $data['email_verification_token'] ?? null,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function updateProfile(int $userId, string $fullName, ?string $phone): void
    {
        $stmt = Database::connection()->prepare("
            UPDATE users SET full_name = :full_name, phone = :phone WHERE id = :id
        ");
        $stmt->execute([
            'full_name' => $fullName,
            'phone' => $phone,
            'id' => $userId,
        ]);
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $stmt = Database::connection()->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
        $stmt->execute(['hash' => $passwordHash, 'id' => $userId]);
    }

    public function markEmailVerified(int $userId): void
    {
        $stmt = Database::connection()->prepare("
            UPDATE users SET email_verified_at = NOW(), email_verification_token = NULL WHERE id = :id
        ");
        $stmt->execute(['id' => $userId]);
    }

    public function touchLastLogin(int $userId): void
    {
        $stmt = Database::connection()->prepare("UPDATE users SET last_login_at = NOW() WHERE id = :id");
        $stmt->execute(['id' => $userId]);
    }

    public function createPasswordReset(int $userId, string $tokenHash, string $expiresAt): void
    {
        $stmt = Database::connection()->prepare("
            INSERT INTO password_resets (user_id, token_hash, expires_at)
            VALUES (:user_id, :token_hash, :expires_at)
        ");
        $stmt->execute([
            'user_id' => $userId,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);
    }

    public function findValidPasswordReset(string $tokenHash): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT pr.*, u.email, u.full_name
            FROM password_resets pr
            INNER JOIN users u ON u.id = pr.user_id
            WHERE pr.token_hash = :token_hash
              AND pr.used_at IS NULL
              AND pr.expires_at > NOW()
            LIMIT 1
        ");
        $stmt->execute(['token_hash' => $tokenHash]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function markPasswordResetUsed(int $resetId): void
    {
        $stmt = Database::connection()->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = :id");
        $stmt->execute(['id' => $resetId]);
    }
}

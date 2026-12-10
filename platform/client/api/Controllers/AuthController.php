<?php

declare(strict_types=1);

namespace Isokoni\Api\Controllers;

use PDO;
use Exception;

use Isokoni\Api\Core\Auth;
use Isokoni\Api\Core\Response;

use Isokoni\Api\Models\User;
use Isokoni\Api\Models\PendingUser;
use Isokoni\Api\Models\SystemLog;

use Core\Services\MailConfigService;
use Core\Services\MailService;
use Core\Services\NotificationEmailService;
use Isokoni\Api\Core\Services\PasswordService;

class AuthController
{
    // -------------------
    // Dependencies
    // -------------------

    private User $users;
    private PendingUser $pendingUsers;
    private SystemLog $logs;
    private PasswordService $passwords;
    private MailService $mail;
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo          = $pdo;
        $this->users        = new User($pdo);
        $this->pendingUsers = new PendingUser($pdo);
        $this->logs         = new SystemLog($pdo);
        $this->passwords    = new PasswordService();
        $this->mail         = new MailService();
    }

    // -------------------
    // Register Start
    // -------------------

    public function registerStart(array $request): string
    {
        $body = $request['body'] ?? [];

        $firstName = trim((string)($body['first_name'] ?? ''));
        $lastName  = trim((string)($body['last_name'] ?? ''));
        $email     = trim((string)($body['email'] ?? ''));
        $phone     = trim((string)($body['phone'] ?? ''));
        $password  = (string)($body['password'] ?? '');

        if ($firstName === '' || $email === '' || $phone === '' || $password === '') {
            return Response::validationError(
                'All required fields must be filled.',
                ['first_name', 'email', 'phone', 'password']
            );
        }

        if ($this->users->findByEmail($email)) {
            return Response::badRequest('You already have an account. Please log in.');
        }

        $otp       = (string) random_int(100000, 999999);
        $expiresAt = date('Y-m-d H:i:s', time() + 900);
        $resendAt  = date('Y-m-d H:i:s', time() + 120);

        $this->pendingUsers->deleteByEmail($email);

        $this->pendingUsers->create([
            'first_name'          => $firstName,
            'last_name'           => $lastName,
            'email'               => $email,
            'phone'               => $phone,
            'password_hash'       => $this->passwords->hash($password),
            'verification_code'   => $otp,
            'expires_at'          => $expiresAt,
            'resend_available_at' => $resendAt,
            'ip_address'          => $request['ip'] ?? null,
            'user_agent'          => $request['user_agent'] ?? null,
        ]);

        MailConfigService::load($this->pdo);

        $subject = 'Verify Your Isokoni Email';
        $html = "
            Hello <strong>" . htmlspecialchars($firstName, ENT_QUOTES) . "</strong>,<br><br>
            Your verification code is:<br>
            <strong style='font-size:22px;'>" . htmlspecialchars($otp, ENT_QUOTES) . "</strong><br><br>
            This code expires in 15 minutes.
        ";

        $send = $this->mail->send($email, $subject, $html);

        if (!($send['success'] ?? false)) {
            return Response::serverError('Failed to send verification email.');
        }

        return Response::success(
            'Verification code sent.',
            [
                'email' => $email,
                'expires_in_seconds' => 900
            ]
        );
    }

    // -------------------
    // Register Verify
    // -------------------

    public function registerVerify(array $request): string
    {
        $body  = $request['body'] ?? [];
        $email = trim((string)($body['email'] ?? ''));
        $code  = trim((string)($body['code'] ?? ''));

        if ($email === '' || $code === '') {
            return Response::validationError(
                'Email and code required.',
                ['email', 'code']
            );
        }

        $pending = $this->pendingUsers->findByEmailAndCode($email, $code);

        if (!$pending) {
            return Response::badRequest('Invalid verification code.');
        }

        if ($this->pendingUsers->isExpired($pending)) {
            return Response::badRequest('Verification code has expired.');
        }

        $userId = (int) $this->users->create([
            'first_name' => (string) $pending['first_name'],
            'last_name'  => (string) $pending['last_name'],
            'email'      => (string) $pending['email'],
            'phone'      => (string) $pending['phone'],
            'password'   => (string) $pending['password_hash'],
            'role_id'    => 4,
            'is_active'  => 1,
        ]);

        $this->pendingUsers->deleteById((int)$pending['id']);

        $token = Auth::generateToken([
            'id'      => $userId,
            'email'   => $email,
            'role_id' => 4,
        ]);

        $this->logs->create(
            $userId,
            'Account created successfully.',
            $request['ip'] ?? null,
            $request['user_agent'] ?? null
        );

        return Response::success(
            'Account created successfully.',
            ['token' => $token]
        );
    }

    // -------------------
    // Login
    // -------------------

    public function login(array $request): string
    {
        $body = $request['body'] ?? [];

        $email    = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if ($email === '' || $password === '') {
            return Response::validationError(
                'Email and password required.',
                ['email', 'password']
            );
        }

        $user = $this->users->findByEmail($email);

        if (!$user || !$this->passwords->verify($password, (string)$user['password'])) {

            $this->logs->create(
                null,
                "Failed login attempt using email: {$email}",
                $request['ip'] ?? null,
                $request['user_agent'] ?? null
            );

            return Response::unauthorized('Invalid email or password.');
        }

        if (!$this->users->isActive($user)) {
            return Response::forbidden('Your account is not active.');
        }

        // ── 2FA: credentials verified, now send a login code before issuing a token ──

        $code      = (string) random_int(100000, 999999);
        $expiresAt = date('Y-m-d H:i:s', time() + 600); // 10 minutes

        $this->users->setTwoFactorCode((int)$user['id'], $code, $expiresAt);

        MailConfigService::load($this->pdo);
        (new NotificationEmailService())->twoFactorCode($user, $code);

        $this->logs->create(
            (int)$user['id'],
            'Login verification code sent.',
            $request['ip'] ?? null,
            $request['user_agent'] ?? null
        );

        return Response::success(
            'Verification code sent.',
            [
                'requires_2fa' => true,
                'email'        => (string)$user['email'],
            ]
        );
    }

    // -------------------
    // Verify Login Two-Factor Code
    // -------------------

    public function verifyLoginTwoFactor(array $request): string
    {
        $body = $request['body'] ?? [];

        $email = trim((string)($body['email'] ?? ''));
        $code  = trim((string)($body['code'] ?? ''));

        if ($email === '' || $code === '') {
            return Response::validationError(
                'Email and code required.',
                ['email', 'code']
            );
        }

        $user = $this->users->findByEmail($email);

        if (!$user) {
            return Response::badRequest('Invalid verification request.');
        }

        if (!$this->users->validateTwoFactorCode((int)$user['id'], $code)) {
            return Response::badRequest('Invalid or expired verification code.');
        }

        $this->users->clearTwoFactorCode((int)$user['id']);

        $token = Auth::generateToken([
            'id'      => (int)$user['id'],
            'email'   => (string)$user['email'],
            'role_id' => (int)$user['role_id'],
        ]);

        $this->logs->create(
            (int)$user['id'],
            'User logged in successfully.',
            $request['ip'] ?? null,
            $request['user_agent'] ?? null
        );

        return Response::success(
            'Login successful.',
            ['token' => $token]
        );
    }

    // -------------------
    // Logout
    // -------------------

    public function logout(array $request): string
    {
        return Response::success('Logged out successfully.');
    }

    // -------------------
    // Me
    // -------------------

    public function me(array $request): string
        {
            $auth = $request['auth'] ?? null;

            if (!$auth || !isset($auth['id'])) {
                return Response::unauthorized();
            }

            $user = $this->users->findById((int)$auth['id']);

            if (!$user) {
                return Response::notFound('User not found.');
            }

            $user = array_merge($user, $this->users->getVendorStatusFlags((int)$auth['id']));

            return Response::success(
                'Profile fetched.',
                $user
            );
        }
    // -------------------
// Forgot Password
// -------------------

public function forgotPassword(array $request): string
{
    $body = $request['body'] ?? [];
    $email = trim((string)($body['email'] ?? ''));

    if ($email === '') {
        return Response::validationError(
            'Email is required.',
            ['email']
        );
    }

    $user = $this->users->findByEmail($email);

    if (!$user || !$this->users->isActive($user)) {
        return Response::badRequest('No active account found with that email.');
    }

    // Generate reset code
    $resetCode = (string) random_int(100000, 999999);
    $expiry = date('Y-m-d H:i:s', time() + 900); // 15 minutes

    // Save reset code in database
    $this->users->setPasswordResetCode(
        (int)$user['id'],
        $resetCode,
        $expiry
    );

    // Load Brevo email configuration
    MailConfigService::load($this->pdo);

    $subject = 'Isokoni Password Reset Code';

    $html = "
        Hello <strong>" . htmlspecialchars($user['first_name'], ENT_QUOTES) . "</strong>,<br><br>
        Your password reset code is:<br>
        <strong style='font-size:22px;'>$resetCode</strong><br><br>
        This code expires in 15 minutes.<br><br>
        Regards,<br>
        Isokoni Marketplace
    ";

    $send = $this->mail->send($email, $subject, $html);

    if (!($send['success'] ?? false)) {
        return Response::serverError('Failed to send reset email.');
    }

    return Response::success(
        'Password reset code sent.',
        ['email' => $email]
    );
}
// -------------------
// Reset Password
// -------------------

public function resetPassword(array $request): string
{
    $body = $request['body'] ?? [];

    $email = trim((string)($body['email'] ?? ''));
    $code = trim((string)($body['code'] ?? ''));
    $newPassword = (string)($body['new_password'] ?? '');

    if ($email === '' || $code === '' || $newPassword === '') {
        return Response::validationError(
            'Email, reset code and new password required.',
            ['email', 'code', 'new_password']
        );
    }

    $user = $this->users->findByEmail($email);

    if (!$user) {
        return Response::badRequest('Invalid reset request.');
    }

    // Validate reset code
    if (!$this->users->validatePasswordResetCode((int)$user['id'], $code)) {
        return Response::badRequest('Invalid or expired reset code.');
    }

    // Update password
    $this->users->updatePassword(
        (int)$user['id'],
        $this->passwords->hash($newPassword)
    );

    // Clear reset fields
    $this->users->clearPasswordResetCode((int)$user['id']);

    return Response::success('Password reset successfully.');
}
}
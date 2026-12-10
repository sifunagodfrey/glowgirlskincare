<?php

/*
 * System-facing transactional emails: admin password reset, login 2FA,
 * and system user account lifecycle notifications.
 */

namespace App\Services;

use App\Services\Concerns\SendsPlatformEmail;
use App\Http\Controllers\Frontend\StaffAccountSetupController;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class AdminEmailService
{
    use SendsPlatformEmail;

    // ---------------
    // Admin forgot password: send OTP reset code to the admin user
    // ---------------
    public function sendPasswordResetOtp(object $user, int $otp): void
    {
        $settings = $this->emailSettings();

        if (! $settings?->mail_host) {
            Log::warning('AdminEmailService: no email settings found in su_email_settings.');
            throw new \RuntimeException('Email service is not configured. Please add SMTP credentials in Settings.');
        }

        $this->send(
            $settings,
            $user->email,
            $user->first_name,
            'Glowgirl Skincare Kenya Admin Panel - Password Reset Code',
            'emails.system.admin_forgot_password',
            ['user' => $user, 'otp' => $otp]
        );
    }

    // ---------------
    // Admin login 2FA: send verification code to the admin user
    // ---------------
    public function sendLoginOtp(object $user, int $otp): void
    {
        $settings = $this->emailSettings();

        if (! $settings?->mail_host) {
            Log::warning('AdminEmailService: no email settings found in su_email_settings.');
            throw new \RuntimeException('Email service is not configured. Please add SMTP credentials in Settings.');
        }

        $this->send(
            $settings,
            $user->email,
            $user->first_name,
            'Glowgirl Skincare Kenya Admin Verification Code',
            'emails.system.admin_login_2fa',
            ['user' => $user, 'otp' => $otp]
        );
    }

    // ---------------
    // Send a single-use password setup link when a staff account is created.
    // ---------------
    public function sendUserCreatedEmail(User $user): bool
    {
        $settings = $this->emailSettings();

        if (! $settings?->mail_host || $settings->mail_driver === 'log') {
            Log::warning('AdminEmailService: configure outgoing email to send staff setup invitations.');
            return false;
        }

        $this->send(
            $settings,
            $user->email,
            $user->first_name,
            'Set up your Glowgirl Skincare Kenya account',
            'emails.system.user_created',
            ['user' => $user, 'setupUrl' => StaffAccountSetupController::inviteUrl($user)]
        );

        return true;
    }

    // ---------------
    // Send email to system user when account is updated, includes list of changes
    // ---------------
    public function sendUserUpdatedEmail(object $user, array $changes): void
    {
        $settings = $this->emailSettings();

        if (! $settings?->mail_host) {
            Log::warning('AdminEmailService: no email settings, cannot send user update email.');
            return;
        }

        $this->send(
            $settings,
            $user->email,
            $user->first_name,
            'Your Glowgirl Skincare Kenya Account Has Been Updated',
            'emails.system.user_updated',
            ['user' => $user, 'changes' => $changes]
        );
    }

    // ---------------
    // Send email to system user when account is deleted (soft delete)
    // ---------------
    public function sendUserDeletedEmail(object $user): void
    {
        $settings = $this->emailSettings();

        if (! $settings?->mail_host) {
            Log::warning('AdminEmailService: no email settings, cannot send user deletion email.');
            return;
        }

        $this->send(
            $settings,
            $user->email,
            $user->first_name,
            'Your Glowgirl Skincare Kenya Admin Account Has Been Deleted',
            'emails.system.user_deleted',
            ['user' => $user]
        );
    }
}

<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Password;

final class StaffAccountSetupController extends Controller
{
    public static function inviteUrl(User $user): string
    {
        return URL::temporarySignedRoute('frontend.staff.setup', now()->addDays(2), [
            'user' => $user->getKey(),
            'version' => self::passwordVersion($user),
        ]);
    }

    public function __invoke(Request $request, User $user)
    {
        if ($request->isMethod('get')) {
            $this->verifyVersion($request, $user);

            return response()->view('manage.auth.password-setup')
                ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
        }

        $data = $request->validate([
            'password' => ['required', 'string', Password::min(12), 'max:72', 'confirmed'],
        ]);

        DB::transaction(function () use ($request, $user, $data) {
            $account = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $this->verifyVersion($request, $account);
            $account->forceFill([
                'password' => Hash::make($data['password']),
                'remember_token' => null,
                'password_reset_code' => null,
                'password_reset_expires_at' => null,
            ])->save();
        });

        return response()->view('manage.auth.password-setup', ['completed' => true])
            ->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'no-store');
    }

    private function verifyVersion(Request $request, User $user): void
    {
        $version = $request->query('version');
        abort_unless(
            $user->status !== 'suspended' && is_string($version) && hash_equals(self::passwordVersion($user), $version),
            410,
            'This setup link is no longer available.'
        );
    }

    private static function passwordVersion(User $user): string
    {
        return hash_hmac('sha256', (string) $user->getAuthPassword(), (string) config('app.key'));
    }
}

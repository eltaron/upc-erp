<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Client-portal password reset (tenant-scoped tokens, hashed at rest). */
class ClientPasswordResetController extends Controller
{
    public function requestForm(): View
    {
        return view('auth.portal-forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => 'required|email']);
        $tenantId = app(\App\Saas\TenantContext::class)->id();
        $client = Client::withoutTenantScope()
            ->where('email', $request->input('email'))
            ->where('portal_access', true)->where('status', 'active')
            ->when($tenantId, fn ($q) => $q->where(fn ($w) => $w->where('tenant_id', $tenantId)->orWhereNull('tenant_id')))
            ->first();
        if ($client) {
            $token = Str::random(64);
            DB::table('client_password_reset_tokens')->where('client_id', $client->id)->delete();
            DB::table('client_password_reset_tokens')->insert([
                'tenant_id' => $client->tenant_id, 'client_id' => $client->id,
                'email' => $client->email, 'token' => Hash::make($token), 'created_at' => now(),
            ]);
            $url = route('portal.password.reset', ['token' => $token, 'email' => $client->email]);
            Mail::raw(tr('لإعادة تعيين كلمة مرور بوابة العملاء افتح الرابط التالي (صالح لمدة ساعة): ',
                'To reset your client-portal password open this link (valid for one hour): ').$url,
                fn ($m) => $m->to($client->email)->subject(tr('إعادة تعيين كلمة المرور', 'Password reset')));
        }

        // Always the same response — no account enumeration.
        return back()->with('status', tr('إذا كان البريد مسجلاً، ستصلك رسالة إعادة التعيين.',
            'If that email is registered, a reset message is on its way.'));
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.portal-reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => 'required|string', 'email' => 'required|email',
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()],
        ]);
        $row = DB::table('client_password_reset_tokens')
            ->where('email', $request->input('email'))->latest('id')->first();
        if (! $row || ! Hash::check((string) $request->input('token'), $row->token)
            || now()->diffInMinutes($row->created_at) > 60) {
            return back()->withErrors(['email' => tr('رابط إعادة التعيين غير صالح أو منتهي', 'Reset link is invalid or expired')]);
        }
        $client = Client::withoutTenantScope()->findOrFail($row->client_id);
        $client->forceFill(['password' => $request->input('password'),
            'session_version' => (int) ($client->session_version ?? 1) + 1])->save();
        DB::table('client_password_reset_tokens')->where('client_id', $client->id)->delete();
        ActivityLog::create(['client_id' => $client->id, 'tenant_id' => $client->tenant_id,
            'action' => 'portal-password-reset', 'subject_type' => 'clients', 'subject_id' => $client->id,
            'label' => $client->displayName(), 'ip' => $request->ip()]);

        return redirect()->route('portal.login')->with('status',
            tr('تم تغيير كلمة المرور، سجل الدخول الآن.', 'Password changed — sign in now.'));
    }
}

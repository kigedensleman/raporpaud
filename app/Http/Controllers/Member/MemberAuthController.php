<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MemberVerificationService;
use App\Support\IndonesianPhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MemberAuthController extends Controller
{
    public function register(Request $request): View|RedirectResponse
    {
        if ($request->user() instanceof User) {
            abort_unless($request->user()->role === 'tenant_admin', 403);

            return redirect()->route('member.schools.create');
        }

        return view('member.auth.register');
    }

    public function store(Request $request, MemberVerificationService $verification): RedirectResponse
    {
        if ($request->user() instanceof User) {
            abort_unless($request->user()->role === 'tenant_admin', 403);

            return redirect()->route('member.schools.create');
        }

        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'channel' => ['required', Rule::in(['email', 'whatsapp'])],
            'whatsapp_phone' => ['nullable', 'string', 'max:32', 'required_if:channel,whatsapp'],
        ], [
            'password.min' => 'Kata sandi minimal 12 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'email.unique' => 'Email sudah digunakan. Silakan masuk atau gunakan email lain.',
        ]);

        $email = Str::lower(trim($validated['email']));
        $phone = null;
        if ($validated['channel'] === 'whatsapp') {
            $phone = IndonesianPhoneNumber::normalize($validated['whatsapp_phone'] ?? null);
            if ($phone === null) {
                return back()->withErrors(['whatsapp_phone' => 'Masukkan nomor WhatsApp Indonesia yang valid.'])
                    ->withInput($request->except(['password', 'password_confirmation']));
            }
        }

        $member = User::query()->create([
            'name' => trim($validated['name']),
            'email' => $email,
            'password' => $validated['password'],
            'role' => 'tenant_admin',
            'is_active' => true,
            'whatsapp_phone' => $phone,
        ]);

        Auth::login($member);
        $request->session()->regenerate();

        if (! $verification->requestCode($member, $validated['channel'])) {
            return redirect()->route('member.schools.create')->withErrors([
                'verification' => 'Akun berhasil dibuat, tetapi kode belum dapat dikirim. Periksa kanal kontak atau ketersediaan provider, lalu minta kode dari halaman verifikasi.',
            ]);
        }

        return redirect()->route('member.schools.create')->with(
            'status',
            'Akun Member berhasil dibuat. Kode verifikasi dikirim melalui kanal pilihan Anda dan berlaku 5 menit.',
        );
    }

    public function login(Request $request): View|RedirectResponse
    {
        if ($request->user() instanceof User) {
            abort_unless($request->user()->role === 'tenant_admin', 403);

            return redirect()->route('member.schools.create');
        }

        return view('member.auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $credentials = [
            'email' => Str::lower(trim($validated['email'])),
            'password' => $validated['password'],
            'is_active' => true,
        ];

        if (! Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai, atau akun belum aktif.'])
                ->onlyInput('email');
        }

        $member = $request->user();
        if (! $member instanceof User || $member->role !== 'tenant_admin') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Akun ini tidak dapat masuk ke Area Member.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('member.schools.create'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Anda sudah keluar dari Area Member.');
    }
}

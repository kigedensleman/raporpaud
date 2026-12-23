<?php

namespace App\Services;

use App\Models\Core\Tenant;
use App\Models\Core\TenantMembership;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class MemberSchoolOnboardingService
{
    private const RESERVED_SLUGS = [
        'www', 'admin', 'member', 'api', 'mail', 'app', 'login', 'register',
        'support', 'help', 'billing', 'auth', 'storage', 'assets', 'cdn',
        'ftp', 'smtp', 'imap', 'pop', 'webmail', 'root', 'test', 'staging',
    ];

    public function suggestSlug(string $schoolName): string
    {
        return Str::slug(trim($schoolName));
    }

    /**
     * Create an inactive school tenant and its owner membership.
     * No subscription, trial, or legacy tenant_id backfill is performed.
     *
     * @param array{name: mixed, slug: mixed, npsn: mixed, institution_type?: mixed} $input
     */
    public function createSchool(User $member, array $input): Tenant
    {
        $memberId = $member->getKey();
        $this->assertVerifiedMember($member->fresh() ?? $member);

        $normalized = $input;
        foreach (['name', 'slug', 'npsn'] as $field) {
            if (isset($normalized[$field]) && is_string($normalized[$field])) {
                $normalized[$field] = trim($normalized[$field]);
            }
        }
        if (isset($normalized['slug']) && is_string($normalized['slug'])) {
            $normalized['slug'] = Str::lower($normalized['slug']);
        }

        $validated = Validator::make($normalized, [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:63',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(self::RESERVED_SLUGS),
                Rule::unique('tenants', 'slug'),
            ],
            'npsn' => [
                'required',
                'string',
                'regex:/^[0-9]{8}$/',
                Rule::unique('tenants', 'npsn'),
            ],
            'institution_type' => [
                'nullable',
                'string',
                Rule::in(['paud', 'pesantren', 'school', 'campus']),
            ],
        ], [
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung di tengah.',
            'slug.not_in' => 'Slug tersebut dicadangkan oleh sistem.',
            'slug.unique' => 'Slug sudah digunakan. Pilih slug lain.',
            'npsn.required' => 'NPSN wajib diisi.',
            'npsn.regex' => 'NPSN harus terdiri dari tepat 8 digit angka.',
            'npsn.unique' => 'NPSN sudah terdaftar.',
        ])->validate();

        $institutionType = $validated['institution_type'] ?? 'paud';

        try {
            return DB::transaction(function () use ($memberId, $validated, $institutionType): Tenant {
                $lockedMember = User::query()->lockForUpdate()->find($memberId);
                $this->assertVerifiedMember($lockedMember);

                $tenant = Tenant::query()->create([
                    'name' => $validated['name'],
                    'slug' => $validated['slug'],
                    'institution_type' => $institutionType,
                    'npsn' => $validated['npsn'],
                    // Stay inactive until a separately approved activation stage creates an entitlement.
                    'is_active' => false,
                ]);

                TenantMembership::query()->create([
                    'user_id' => $lockedMember->getKey(),
                    'tenant_id' => $tenant->getKey(),
                    'role' => 'tenant_admin',
                    'is_active' => true,
                ]);

                return $tenant;
            });
        } catch (QueryException $exception) {
            // Re-check unique fields after a concurrent insert wins the race.
            if (Tenant::query()->where('npsn', $validated['npsn'])->exists()) {
                throw ValidationException::withMessages(['npsn' => 'NPSN sudah terdaftar.']);
            }
            if (Tenant::query()->where('slug', $validated['slug'])->exists()) {
                throw ValidationException::withMessages(['slug' => 'Slug sudah digunakan. Pilih slug lain.']);
            }

            throw $exception;
        }
    }

    private function assertVerifiedMember(?User $member): void
    {
        if (! $member || ! $member->exists || ! $member->is_active || $member->role !== 'tenant_admin'
            || ! $member->member_verified_at
            || ! in_array($member->member_verification_channel, ['email', 'whatsapp'], true)) {
            throw ValidationException::withMessages([
                'member' => 'Akun Member aktif dengan kontak terverifikasi diperlukan untuk mendaftarkan sekolah.',
            ]);
        }
    }
}

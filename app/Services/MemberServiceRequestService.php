<?php

namespace App\Services;

use App\Models\Catalog\Product;
use App\Models\Catalog\TenantProductSubscription;
use App\Models\Core\ServiceActivationRequest;
use App\Models\Core\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MemberServiceRequestService
{
    public function __construct(private readonly TenantMembershipAuthorizer $authorizer) {}

    public function create(User $member, int $tenantId, int $productId): ServiceActivationRequest
    {
        $member = $member->fresh();
        if (! $member || ! $member->is_active || $member->role !== 'tenant_admin' || ! $member->member_verified_at) {
            throw ValidationException::withMessages([
                'member' => 'Akun Member aktif dengan kontak terverifikasi diperlukan untuk mengajukan layanan.',
            ]);
        }

        return DB::transaction(function () use ($member, $tenantId, $productId): ServiceActivationRequest {
            $tenant = Tenant::query()->lockForUpdate()->find($tenantId);
            if (! $tenant || ! $this->authorizer->allows($member, $tenant, ['tenant_admin'])) {
                throw ValidationException::withMessages([
                    'tenant_id' => 'Sekolah tersebut tidak terhubung dengan akun Member Anda.',
                ]);
            }

            $product = Product::query()
                ->whereKey($productId)
                ->where('status', 'active')
                ->where('is_active', true)
                ->where('is_public', true)
                ->first();

            if (! $product) {
                throw ValidationException::withMessages([
                    'product_id' => 'Layanan tersebut tidak tersedia untuk pengajuan.',
                ]);
            }

            if (TenantProductSubscription::query()
                ->where('tenant_id', $tenant->getKey())
                ->where('product_id', $product->getKey())
                ->exists()) {
                throw ValidationException::withMessages([
                    'product_id' => 'Sekolah ini sudah memiliki catatan akses untuk layanan tersebut. Hubungi operator jika perlu perubahan.',
                ]);
            }

            $pending = ServiceActivationRequest::query()
                ->where('tenant_id', $tenant->getKey())
                ->where('product_id', $product->getKey())
                ->where('status', ServiceActivationRequest::STATUS_PENDING_REVIEW)
                ->exists();

            if ($pending) {
                throw ValidationException::withMessages([
                    'product_id' => 'Permintaan layanan ini sudah menunggu peninjauan operator.',
                ]);
            }

            return ServiceActivationRequest::query()->create([
                'requested_by_user_id' => $member->getKey(),
                'tenant_id' => $tenant->getKey(),
                'product_id' => $product->getKey(),
                'status' => ServiceActivationRequest::STATUS_PENDING_REVIEW,
            ]);
        });
    }
}

<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Catalog\Product;
use App\Models\Catalog\TenantProductSubscription;
use App\Models\Core\ServiceActivationRequest;
use App\Models\Core\Tenant;
use App\Models\Core\TenantMembership;
use App\Models\User;
use App\Services\MemberServiceRequestService;
use App\Services\TenantMembershipAuthorizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberServiceRequestController extends Controller
{
    public function index(Request $request, TenantMembershipAuthorizer $authorizer): View|RedirectResponse
    {
        $member = $request->user();
        abort_unless($member instanceof User && $member->is_active && $member->role === 'tenant_admin', 403);

        if (! $member->member_verified_at) {
            return redirect()->route('member.schools.create')
                ->withErrors(['member' => 'Verifikasi kontak Member terlebih dahulu untuk mengajukan layanan.']);
        }

        $tenantIds = TenantMembership::query()
            ->where('user_id', $member->getKey())
            ->where('role', 'tenant_admin')
            ->where('is_active', true)
            ->pluck('tenant_id');

        if ($member->role === 'tenant_admin' && $member->tenant_id !== null) {
            $hasExplicitMembership = TenantMembership::query()
                ->where('user_id', $member->getKey())
                ->where('tenant_id', $member->tenant_id)
                ->exists();

            if (! $hasExplicitMembership) {
                $tenantIds->push($member->tenant_id);
            }
        }

        $schools = Tenant::query()
            ->whereIn('id', $tenantIds->unique()->values())
            ->orderBy('name')
            ->get()
            ->filter(fn (Tenant $tenant): bool => $authorizer->allows($member, $tenant, ['tenant_admin']))
            ->values();

        $schoolIds = $schools->modelKeys();
        $products = Product::query()
            ->where('status', 'active')
            ->where('is_active', true)
            ->where('is_public', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $requests = ServiceActivationRequest::query()
            ->with('product')
            ->whereIn('tenant_id', $schoolIds)
            ->get()
            ->keyBy(fn (ServiceActivationRequest $serviceRequest): string => $serviceRequest->tenant_id . ':' . $serviceRequest->product_id);

        $subscriptions = TenantProductSubscription::query()
            ->whereIn('tenant_id', $schoolIds)
            ->get()
            ->keyBy(fn (TenantProductSubscription $subscription): string => $subscription->tenant_id . ':' . $subscription->product_id);

        return view('member.services.index', compact('member', 'schools', 'products', 'requests', 'subscriptions'));
    }

    public function store(Request $request, MemberServiceRequestService $service): RedirectResponse
    {
        $member = $request->user();
        abort_unless($member instanceof User && $member->is_active && $member->role === 'tenant_admin', 403);
        if (! $member->member_verified_at) {
            return redirect()->route('member.schools.create')
                ->withErrors(['member' => 'Verifikasi kontak Member terlebih dahulu untuk mengajukan layanan.']);
        }

        $validated = $request->validate([
            'tenant_id' => ['required', 'integer'],
            'product_id' => ['required', 'integer'],
        ]);

        $service->create(
            $member,
            (int) $validated['tenant_id'],
            (int) $validated['product_id'],
        );

        return redirect()->route('member.services.index')->with(
            'status',
            'Permintaan layanan tercatat dan menunggu peninjauan operator. Ini belum mengaktifkan sekolah, trial, langganan, atau pembayaran.',
        );
    }
}

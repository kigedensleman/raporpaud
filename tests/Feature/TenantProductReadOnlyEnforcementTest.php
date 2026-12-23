<?php

namespace Tests\Feature;

use App\Models\Catalog\Product;
use App\Models\Academic\AcademicPeriod;
use App\Models\Academic\DapodikImportSession;
use App\Models\Academic\Student;
use App\Models\Catalog\TenantProductSubscription;
use App\Models\Paud\PaudReport;
use App\Models\Core\Tenant;
use App\Models\User;
use App\Filament\App\Resources\Academic\Students\StudentResource;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class TenantProductReadOnlyEnforcementTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $operator;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'PAUD Read Only',
            'slug' => 'paud-read-only',
            'institution_type' => 'paud',
            'npsn' => '12345678',
            'is_active' => true,
            'subscription_ends_at' => Carbon::yesterday(),
        ]);

        $this->operator = User::create([
            'name' => 'Operator Read Only',
            'email' => 'operator-read-only@example.test',
            'password' => 'password',
            'tenant_id' => $this->tenant->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'slug' => 'raporpaud',
            'name' => 'RaporPAUD',
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 1,
        ]);

        Storage::fake('local');
        $this->actingAs($this->operator);
    }

    public function test_filament_create_and_delete_authorization_is_denied_for_expired_tenant(): void
    {
        Filament::setTenant($this->tenant);
        Filament::setCurrentPanel('app');
        Filament::bootCurrentPanel();

        $this->assertFalse(StudentResource::canCreate());
        $this->assertFalse(StudentResource::canDeleteAny());
    }

    public function test_expired_tenant_can_view_parent_login_but_import_and_download_endpoints_are_blocked(): void
    {
        $this->get(route('parent.login', ['tenant' => $this->tenant->slug]))
            ->assertOk();

        $this->get(route('app.dapodik-import', ['tenant' => $this->tenant->slug]))
            ->assertForbidden();

        $this->get(route('app.dapodik-helper.download', ['tenant' => $this->tenant->slug]))
            ->assertForbidden();

        $this->get(route('app.dapodik-helper.installer-download', ['tenant' => $this->tenant->slug]))
            ->assertForbidden();

        $period = AcademicPeriod::create([
            'tenant_id' => $this->tenant->id,
            'academic_year' => '2026/2027',
            'name' => 'Semester 1',
            'is_active' => true,
        ]);
        $student = Student::create([
            'tenant_id' => $this->tenant->id,
            'full_name' => 'Murid Read Only',
            'gender' => 'L',
            'status' => 'active',
        ]);
        $report = PaudReport::create([
            'tenant_id' => $this->tenant->id,
            'academic_period_id' => $period->id,
            'student_id' => $student->id,
        ]);

        $this->get(route('paud.report.print', ['report' => $report->id]))
            ->assertForbidden();
    }

    public function test_expired_parent_portal_can_view_final_report_text_and_inline_photo(): void
    {
        $period = AcademicPeriod::create([
            'tenant_id' => $this->tenant->id,
            'academic_year' => '2026/2027',
            'name' => 'Semester 1',
            'is_active' => true,
        ]);
        $student = Student::create([
            'tenant_id' => $this->tenant->id,
            'full_name' => 'Murid Portofolio',
            'gender' => 'L',
            'status' => 'active',
            'parent_phone_normalized' => '628123456789',
        ]);
        $path = 'tenants/' . $this->tenant->id . '/rapor/parent-inline.png';
        Storage::disk('local')->put($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p7sAAAAASUVORK5CYII='));
        $report = PaudReport::create([
            'tenant_id' => $this->tenant->id,
            'academic_period_id' => $period->id,
            'student_id' => $student->id,
            'status' => 'published',
            'religion_moral_narrative' => 'Narasi yang sudah final untuk dibaca.',
            'religion_moral_photos' => [$path],
        ]);
        $this->withSession([
            'parent_portal' => [
                'tenant_id' => $this->tenant->id,
                'phone' => '628123456789',
                'authenticated_at' => now()->timestamp,
            ],
        ])->get(route('parent.portfolio', ['tenant' => $this->tenant->slug]))
            ->assertOk()
            ->assertSee('Narasi yang sudah final untuk dibaca.');

        $response = $this->withSession([
            'parent_portal' => [
                'tenant_id' => $this->tenant->id,
                'phone' => '628123456789',
                'authenticated_at' => now()->timestamp,
            ],
        ])->get(route('parent.photo', [
            'tenant' => $this->tenant->slug,
            'report' => $report->id,
            'aspect' => 'religion_moral',
            'index' => 0,
        ]));

        $response->assertOk();
        $this->assertStringNotContainsString('attachment', strtolower($response->headers->get('Content-Disposition', '')));
    }

    public function test_staff_can_view_published_report_photo_inline_after_expiry(): void
    {
        $period = AcademicPeriod::create([
            'tenant_id' => $this->tenant->id,
            'academic_year' => '2026/2027',
            'name' => 'Semester 1',
            'is_active' => true,
        ]);
        $student = Student::create([
            'tenant_id' => $this->tenant->id,
            'full_name' => 'Murid Read Only',
            'gender' => 'L',
            'status' => 'active',
        ]);
        $path = 'tenants/' . $this->tenant->id . '/rapor/inline.png';
        Storage::disk('local')->put($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p7sAAAAASUVORK5CYII='));
        $report = PaudReport::create([
            'tenant_id' => $this->tenant->id,
            'academic_period_id' => $period->id,
            'student_id' => $student->id,
            'status' => 'published',
            'religion_moral_photos' => [$path],
        ]);

        $response = $this->get(route('paud.report.photo', [
            'report' => $report->id,
            'aspect' => 'religion_moral',
            'index' => 0,
        ]));

        $response->assertOk();
        $this->assertStringNotContainsString('attachment', strtolower($response->headers->get('Content-Disposition', '')));
    }

    public function test_explicit_active_product_record_overrides_legacy_expiry_for_mutation_routes(): void
    {
        TenantProductSubscription::create([
            'tenant_id' => $this->tenant->id,
            'product_id' => $this->product->id,
            'status' => TenantProductSubscription::STATUS_ACTIVE,
            'current_period_starts_at' => now()->subDay(),
            'current_period_ends_at' => now()->addDays(7),
        ]);

        $this->get(route('app.dapodik-import', ['tenant' => $this->tenant->slug]))
            ->assertOk();
    }

    public function test_expired_helper_ticket_cannot_upload_files_after_entitlement_expires(): void
    {
        $secret = str_repeat('a', 64);
        $session = DapodikImportSession::create([
            'id' => (string) Str::uuid(),
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->operator->id,
            'npsn' => $this->tenant->npsn,
            'datasets' => ['classes'],
            'secret_hash' => hash('sha256', $secret),
            'status' => 'awaiting_helper',
            'expires_at' => now()->addMinutes(5),
        ]);

        $this->post(route('dapodik-helper.upload', ['sessionId' => $session->id]), [
            'class_csv' => UploadedFile::fake()->createWithContent('classes.csv', 'sample'),
        ], ['Authorization' => 'Bearer ' . $secret])->assertForbidden();

        $this->assertSame([], Storage::disk('local')->allFiles('dapodik-imports/' . $this->tenant->id));
        $this->assertSame('awaiting_helper', $session->fresh()->status);
    }

    public function test_products_without_a_school_product_record_do_not_inherit_legacy_access(): void
    {
        $otherProduct = Product::create([
            'slug' => 'other-product',
            'name' => 'Other product',
            'is_active' => true,
            'is_public' => true,
            'sort_order' => 2,
        ]);

        $decision = app(\App\Services\TenantProductEntitlementResolver::class)
            ->resolve($this->tenant, $otherProduct);

        $this->assertSame(\App\Services\TenantProductEntitlementResolver::LEVEL_NONE, $decision['level']);
        $this->assertFalse($decision['can_view']);
    }
}

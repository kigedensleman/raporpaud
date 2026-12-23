<?php

namespace Tests\Feature;

use App\Filament\App\Resources\Academic\AcademicPeriods\AcademicPeriodResource;
use App\Filament\App\Resources\Academic\ClassGroups\ClassGroupResource;
use App\Filament\App\Resources\Academic\Students\StudentResource;
use App\Filament\App\Resources\Paud\PaudLearningObjectives\PaudLearningObjectiveResource;
use App\Filament\App\Resources\Paud\PaudReports\PaudReportResource;
use App\Filament\App\Resources\Teachers\TeacherResource;
use App\Models\Academic\AcademicPeriod;
use App\Models\Academic\ClassGroup;
use App\Models\Academic\Student;
use App\Models\Core\Tenant;
use App\Models\Core\TenantMembership;
use App\Models\Paud\PaudLearningObjective;
use App\Models\Paud\PaudReport;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentTenantResourceScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_owned_resources_only_query_the_selected_tenant(): void
    {
        $tenantA = $this->makeTenant('scope-school-a');
        $tenantB = $this->makeTenant('scope-school-b');
        $operator = User::factory()->create([
            'tenant_id' => $tenantA->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);
        TenantMembership::query()->create([
            'user_id' => $operator->id,
            'tenant_id' => $tenantB->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);
        $teacherA = $this->makeTeacher($tenantA);
        $teacherB = $this->makeTeacher($tenantB);
        $periodA = $this->makePeriod($tenantA);
        $periodB = $this->makePeriod($tenantB);
        $classA = $this->makeClassGroup($tenantA, $periodA, $teacherA);
        $classB = $this->makeClassGroup($tenantB, $periodB, $teacherB);
        $studentA = $this->makeStudent($tenantA, $classA, 'Siswa A');
        $studentB = $this->makeStudent($tenantB, $classB, 'Siswa B');
        $reportA = $this->makeReport($tenantA, $periodA, $studentA);
        $reportB = $this->makeReport($tenantB, $periodB, $studentB);
        $objectiveA = $this->makeObjective($tenantA, 'Indikator A');
        $objectiveB = $this->makeObjective($tenantB, 'Indikator B');

        $this->actingAs($operator);
        $this->bootPanelFor($tenantB);

        $this->assertSame([$periodB->id], AcademicPeriodResource::getEloquentQuery()->get()->modelKeys());
        $this->assertSame([$classB->id], ClassGroupResource::getEloquentQuery()->get()->modelKeys());
        $this->assertSame([$studentB->id], StudentResource::getEloquentQuery()->get()->modelKeys());
        $this->assertSame([$reportB->id], PaudReportResource::getEloquentQuery()->get()->modelKeys());
        $this->assertSame([$objectiveB->id], PaudLearningObjectiveResource::getEloquentQuery()->get()->modelKeys());
        $this->assertSame([$teacherB->id], TeacherResource::getEloquentQuery()->get()->modelKeys());

        $this->assertNotSame($periodA->id, $periodB->id);
        $this->assertNotSame($classA->id, $classB->id);
        $this->assertNotSame($studentA->id, $studentB->id);
        $this->assertNotSame($reportA->id, $reportB->id);
        $this->assertNotSame($objectiveA->id, $objectiveB->id);
    }

    public function test_student_and_report_resource_queries_use_the_selected_tenant_role_for_teacher_scope(): void
    {
        $tenant = $this->makeTenant('teacher-scope-school');
        $teacher = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'tenant_admin', // membership in this selected tenant overrides the legacy role
            'is_active' => true,
        ]);
        TenantMembership::query()->create([
            'user_id' => $teacher->id,
            'tenant_id' => $tenant->id,
            'role' => 'teacher',
            'is_active' => true,
        ]);
        $otherTeacher = $this->makeTeacher($tenant);
        $period = $this->makePeriod($tenant);
        $ownClass = $this->makeClassGroup($tenant, $period, $teacher);
        $otherClass = $this->makeClassGroup($tenant, $period, $otherTeacher, 'Other Class');
        $ownStudent = $this->makeStudent($tenant, $ownClass, 'Murid Wali Kelas');
        $otherStudent = $this->makeStudent($tenant, $otherClass, 'Murid Kelas Lain');
        $ownReport = $this->makeReport($tenant, $period, $ownStudent);
        $otherReport = $this->makeReport($tenant, $period, $otherStudent);

        $this->actingAs($teacher);
        $this->bootPanelFor($tenant);

        $this->assertSame([$ownStudent->id], StudentResource::getEloquentQuery()->get()->modelKeys());
        $this->assertSame([$ownReport->id], PaudReportResource::getEloquentQuery()->get()->modelKeys());
    }

    public function test_active_secondary_membership_is_listed_and_authorized(): void
    {
        $primaryTenant = $this->makeTenant('primary-school');
        $secondaryTenant = $this->makeTenant('secondary-school');
        $user = User::factory()->create([
            'tenant_id' => $primaryTenant->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);
        TenantMembership::query()->create([
            'user_id' => $user->id,
            'tenant_id' => $secondaryTenant->id,
            'role' => 'teacher',
            'is_active' => true,
        ]);

        Filament::setCurrentPanel('app');
        $panel = Filament::getCurrentPanel();
        $tenantIds = $user->getTenants($panel)->pluck('id')->all();

        $this->assertSame([$primaryTenant->id, $secondaryTenant->id], $tenantIds);
        $this->assertTrue($user->canAccessPanel($panel));
        $this->assertTrue($user->canAccessTenant($primaryTenant));
        $this->assertTrue($user->canAccessTenant($secondaryTenant));
    }

    public function test_active_membership_allows_app_panel_without_legacy_primary_tenant(): void
    {
        $tenant = $this->makeTenant('membership-only-school');
        $user = User::factory()->create([
            'tenant_id' => null,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);
        TenantMembership::query()->create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);

        Filament::setCurrentPanel('app');
        $panel = Filament::getCurrentPanel();

        $this->assertTrue($user->canAccessPanel($panel));
        $this->assertSame([$tenant->id], $user->getTenants($panel)->pluck('id')->all());
    }

    public function test_inactive_user_or_tenant_cannot_access_membership_tenant(): void
    {
        $activeTenant = $this->makeTenant('active-membership-school');
        $inactiveTenant = $this->makeTenant('inactive-membership-school');
        $inactiveTenant->forceFill(['is_active' => false])->save();

        $inactiveUser = User::factory()->create([
            'tenant_id' => null,
            'role' => 'tenant_admin',
            'is_active' => false,
        ]);
        TenantMembership::query()->create([
            'user_id' => $inactiveUser->id,
            'tenant_id' => $activeTenant->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);

        $activeUser = User::factory()->create([
            'tenant_id' => null,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);
        TenantMembership::query()->create([
            'user_id' => $activeUser->id,
            'tenant_id' => $inactiveTenant->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);

        Filament::setCurrentPanel('app');
        $panel = Filament::getCurrentPanel();

        $this->assertFalse($inactiveUser->canAccessPanel($panel));
        $this->assertFalse($inactiveUser->canAccessTenant($activeTenant));
        $this->assertFalse($activeUser->canAccessPanel($panel));
        $this->assertFalse($activeUser->canAccessTenant($inactiveTenant));
    }

    public function test_app_panel_rejects_user_without_primary_tenant_or_membership(): void
    {
        $user = User::factory()->create([
            'tenant_id' => null,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);

        Filament::setCurrentPanel('app');
        $panel = Filament::getCurrentPanel();

        $this->assertSame([], $user->getTenants($panel)->pluck('id')->all());
        $this->assertFalse($user->canAccessPanel($panel));
    }

    public function test_inactive_primary_membership_suppresses_legacy_tenant_fallback(): void
    {
        $tenant = $this->makeTenant('inactive-primary-membership-school');
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);
        TenantMembership::query()->create([
            'user_id' => $user->id,
            'tenant_id' => $tenant->id,
            'role' => 'tenant_admin',
            'is_active' => false,
        ]);

        Filament::setCurrentPanel('app');
        $panel = Filament::getCurrentPanel();

        $this->assertSame([], $user->getTenants($panel)->pluck('id')->all());
        $this->assertFalse($user->canAccessPanel($panel));
        $this->assertFalse($user->canAccessTenant($tenant));
    }

    public function test_inactive_secondary_membership_does_not_grant_tenant_access(): void
    {
        $primaryTenant = $this->makeTenant('primary-active-school');
        $secondaryTenant = $this->makeTenant('secondary-inactive-membership-school');
        $user = User::factory()->create([
            'tenant_id' => $primaryTenant->id,
            'role' => 'tenant_admin',
            'is_active' => true,
        ]);
        TenantMembership::query()->create([
            'user_id' => $user->id,
            'tenant_id' => $secondaryTenant->id,
            'role' => 'tenant_admin',
            'is_active' => false,
        ]);

        Filament::setCurrentPanel('app');
        $panel = Filament::getCurrentPanel();

        $this->assertSame([$primaryTenant->id], $user->getTenants($panel)->pluck('id')->all());
        $this->assertFalse($user->canAccessTenant($secondaryTenant));
    }

    private function bootPanelFor(Tenant $tenant): void
    {
        Filament::setTenant($tenant);
        Filament::setCurrentPanel('app');
        Filament::bootCurrentPanel();
    }

    private function makeTenant(string $slug): Tenant
    {
        return Tenant::query()->create([
            'name' => $slug,
            'slug' => $slug,
            'institution_type' => 'paud',
            'is_active' => true,
        ]);
    }

    private function makeTeacher(Tenant $tenant): User
    {
        return User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'teacher',
            'is_active' => true,
        ]);
    }

    private function makePeriod(Tenant $tenant): AcademicPeriod
    {
        return AcademicPeriod::query()->create([
            'tenant_id' => $tenant->id,
            'academic_year' => '2026/2027',
            'name' => 'Semester 1',
            'is_active' => true,
        ]);
    }

    private function makeClassGroup(Tenant $tenant, AcademicPeriod $period, User $teacher, string $name = 'Class'): ClassGroup
    {
        return ClassGroup::query()->create([
            'tenant_id' => $tenant->id,
            'academic_period_id' => $period->id,
            'homeroom_teacher_id' => $teacher->id,
            'name' => $name,
        ]);
    }

    private function makeStudent(Tenant $tenant, ClassGroup $class, string $name): Student
    {
        return Student::query()->create([
            'tenant_id' => $tenant->id,
            'class_group_id' => $class->id,
            'full_name' => $name,
            'gender' => 'P',
            'status' => 'active',
        ]);
    }

    private function makeReport(Tenant $tenant, AcademicPeriod $period, Student $student): PaudReport
    {
        return PaudReport::query()->create([
            'tenant_id' => $tenant->id,
            'academic_period_id' => $period->id,
            'student_id' => $student->id,
            'status' => 'draft',
        ]);
    }

    private function makeObjective(Tenant $tenant, string $phrase): PaudLearningObjective
    {
        return PaudLearningObjective::query()->create([
            'tenant_id' => $tenant->id,
            'aspect' => 'identity',
            'phrase' => $phrase,
            'is_active' => true,
        ]);
    }
}

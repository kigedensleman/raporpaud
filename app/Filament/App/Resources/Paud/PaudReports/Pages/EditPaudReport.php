<?php

namespace App\Filament\App\Resources\Paud\PaudReports\Pages;

use App\Filament\App\Resources\Concerns\GuardsTenantProductEdits;
use App\Filament\App\Resources\Paud\PaudReports\PaudReportResource;
use App\Filament\App\Resources\Paud\PaudReports\Pages\Concerns\GuardsPaudReportDuplicates;
use App\Models\Paud\PaudReport;
use App\Services\FilamentSelectedTenantAccess;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditPaudReport extends EditRecord
{
    use GuardsTenantProductEdits;

    use GuardsPaudReportDuplicates;

    protected static string $resource = PaudReportResource::class;

    protected function beforeSave(): void
    {
        $this->abortUnlessTenantProductEditable();
        if (in_array($this->getRecord()->status, ['submitted', 'published'], true)) {
            Notification::make()
                ->title('Rapor sedang terkunci.')
                ->body('Rapor yang menunggu tinjauan atau sudah final tidak dapat disunting. Minta kepala sekolah membuka kembali rapor jika perlu perubahan.')
                ->warning()
                ->persistent()
                ->send();

            $this->halt();

            return;
        }

        $this->haltIfDuplicatePaudReport((int) $this->getRecord()->getKey());
    }

    protected function getHeaderActions(): array
    {
        $record = $this->getRecord();
        $user = auth()->user();
        $tenantAccess = app(FilamentSelectedTenantAccess::class);
        $isTeacher = $user && $tenantAccess->role() === 'teacher';
        $isTenantAdmin = $user && $tenantAccess->role() === 'tenant_admin';
        $actions = [];

        if (! app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant()) {
            return [];
        }

        if ($isTeacher && in_array($record->status, ['draft', 'changes_requested'], true)) {
            $actions[] = Action::make('submit_for_review')
                ->label('Kirim untuk Ditinjau')
                ->icon('heroicon-o-paper-airplane')
                ->color('info')
                ->requiresConfirmation()
                ->modalHeading('Kirim rapor ke kepala sekolah?')
                ->modalDescription('Setelah dikirim, rapor terkunci sampai kepala sekolah menyetujui atau meminta revisi.')
                ->action(function (): void {
                    abort_unless(app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant(), 403);
                    abort_unless(app(FilamentSelectedTenantAccess::class)->allows('teacher'), 403);

                    $record = $this->getRecord();
                    abort_unless(in_array($record->status, ['draft', 'changes_requested'], true), 403);

                    $missing = $this->missingNarrativeSections($record);
                    if ($missing !== []) {
                        Notification::make()
                            ->title('Lengkapi narasi sebelum mengirim.')
                            ->body('Narasi belum diisi pada: ' . implode(', ', $missing) . '.')
                            ->warning()
                            ->persistent()
                            ->send();

                        return;
                    }

                    $record->forceFill([
                        'status' => 'submitted',
                        'submitted_at' => now(),
                        'review_note' => null,
                        'reviewed_at' => null,
                        'reviewed_by' => null,
                    ])->save();

                    Notification::make()
                        ->title('Rapor berhasil dikirim untuk ditinjau.')
                        ->success()
                        ->send();

                    $this->redirect(PaudReportResource::getUrl('index'));
                });
        }

        if ($isTenantAdmin && $record->status === 'submitted') {
            $actions[] = Action::make('request_revisions')
                ->label('Minta Revisi')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('warning')
                ->modalHeading('Kirim rapor kembali kepada guru')
                ->modalDescription('Tuliskan catatan yang jelas agar guru tahu bagian yang perlu diperbaiki.')
                ->modalSubmitActionLabel('Kirim Catatan Revisi')
                ->form([
                    Textarea::make('review_note')
                        ->label('Catatan revisi')
                        ->required()
                        ->maxLength(1000)
                        ->rows(4),
                ])
                ->action(function (array $data): void {
                    abort_unless(app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant(), 403);
                    abort_unless(app(FilamentSelectedTenantAccess::class)->allows('tenant_admin'), 403);
                    $record = $this->getRecord();
                    abort_unless($record->status === 'submitted', 403);

                    $record->forceFill([
                        'status' => 'changes_requested',
                        'review_note' => trim($data['review_note']),
                        'reviewed_at' => now(),
                        'reviewed_by' => auth()->id(),
                    ])->save();

                    Notification::make()
                        ->title('Catatan revisi dikirim kepada guru.')
                        ->success()
                        ->send();

                    $this->redirect(PaudReportResource::getUrl('index'));
                });

            $actions[] = Action::make('finalize_report')
                ->label('Setujui & Finalkan')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Finalkan rapor ini?')
                ->modalDescription('Rapor akan dikunci dan siap dicetak. Kepala sekolah dapat membukanya kembali jika koreksi diperlukan.')
                ->action(function (): void {
                    abort_unless(app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant(), 403);
                    abort_unless(app(FilamentSelectedTenantAccess::class)->allows('tenant_admin'), 403);
                    $record = $this->getRecord();
                    abort_unless($record->status === 'submitted', 403);

                    $missing = $this->missingNarrativeSections($record);
                    if ($missing !== []) {
                        Notification::make()
                            ->title('Rapor belum lengkap untuk difinalkan.')
                            ->body('Narasi belum diisi pada: ' . implode(', ', $missing) . '.')
                            ->warning()
                            ->persistent()
                            ->send();

                        return;
                    }

                    $record->forceFill([
                        'status' => 'published',
                        'reviewed_at' => now(),
                        'reviewed_by' => auth()->id(),
                        'review_note' => null,
                    ])->save();

                    Notification::make()
                        ->title('Rapor berhasil difinalkan dan dikunci.')
                        ->success()
                        ->send();

                    $this->redirect(PaudReportResource::getUrl('index'));
                });
        }

        if ($isTenantAdmin && $record->status === 'published') {
            $actions[] = Action::make('reopen_report')
                ->label('Buka Kembali')
                ->icon('heroicon-o-lock-open')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Buka kembali rapor final?')
                ->modalDescription('Rapor akan berubah menjadi Perlu Revisi dan guru dapat menyuntingnya kembali.')
                ->action(function (): void {
                    abort_unless(app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant(), 403);
                    abort_unless(app(FilamentSelectedTenantAccess::class)->allows('tenant_admin'), 403);
                    $record = $this->getRecord();
                    abort_unless($record->status === 'published', 403);

                    $record->forceFill([
                        'status' => 'changes_requested',
                        'review_note' => 'Rapor dibuka kembali oleh kepala sekolah untuk diperbaiki.',
                        'reviewed_at' => now(),
                        'reviewed_by' => auth()->id(),
                    ])->save();

                    Notification::make()
                        ->title('Rapor dibuka kembali untuk revisi.')
                        ->success()
                        ->send();

                    $this->redirect(PaudReportResource::getUrl('index'));
                });
        }

        $actions[] = DeleteAction::make()
            ->visible(fn (): bool => $isTenantAdmin
                && app(FilamentSelectedTenantAccess::class)->isSelectedTenantNonDemo()
                && in_array($record->status, ['draft', 'changes_requested'], true));

        return $actions;
    }

    /** @return array<int, string> */
    private function missingNarrativeSections(PaudReport $record): array
    {
        $tenant = Filament::getTenant();
        $sections = [
            'enable_religion_moral' => ['religion_moral_narrative', 'Agama & Budi Pekerti'],
            'enable_identity' => ['identity_narrative', 'Jati Diri'],
            'enable_literacy_steam' => ['literacy_steam_narrative', 'Literasi & STEAM'],
            'enable_7_habits' => ['habits_narrative', '7 Kebiasaan Hebat'],
            'enable_p5' => ['p5_narrative', 'Projek P5'],
        ];

        $missing = [];
        foreach ($sections as $setting => [$field, $label]) {
            if ($tenant?->isReportSectionEnabled($setting, $setting !== 'enable_p5') && blank($record->{$field})) {
                $missing[] = $label;
            }
        }

        return $missing;
    }
}

<x-filament-widgets::widget>
    <section class="paud-setup-card">
        <div class="paud-setup-heading">
            <div>
                <span class="paud-setup-kicker">MULAI DI SINI</span>
                <h2>Siapkan lembaga untuk mulai membuat rapor</h2>
                <p>Ikuti langkah-langkah ini. Data dapat dilengkapi bertahap dan bisa diubah kembali.</p>
            </div>
            <div class="paud-setup-progress" aria-label="{{ $progress }} persen selesai">
                <strong>{{ $progress }}%</strong>
                <span>{{ $completedCount }} dari {{ count($steps) }} langkah</span>
            </div>
        </div>

        <div class="paud-setup-progress-track" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100">
            <span style="width: {{ $progress }}%"></span>
        </div>

        <ol class="paud-setup-list">
            @foreach ($steps as $index => $step)
                <li class="paud-setup-item {{ $step['done'] ? 'is-done' : '' }}">
                    <span class="paud-setup-number">{{ $step['done'] ? '✓' : $index + 1 }}</span>
                    <div class="paud-setup-copy">
                        <strong>{{ $step['title'] }}</strong>
                        <span>{{ $step['description'] }}</span>
                    </div>
                    @if ($canEdit)
                        <a href="{{ $step['url'] }}" class="paud-setup-link">
                            {{ $step['done'] ? 'Lihat' : 'Mulai' }} <span aria-hidden="true">→</span>
                        </a>
                    @else
                        <span class="paud-setup-link" aria-disabled="true">Hanya lihat</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>
</x-filament-widgets::widget>

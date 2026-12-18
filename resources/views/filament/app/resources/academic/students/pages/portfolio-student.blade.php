<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-950 dark:border-primary-800 dark:bg-primary-950 dark:text-primary-100">
            Portofolio ini merangkum narasi dan foto dari rapor yang sudah difinalkan. Draf dan rapor yang perlu revisi tidak ditampilkan.
            <span class="mt-1 block text-xs opacity-80">{{ $className }}</span>
        </div>

        @forelse ($portfolio as $entry)
            <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3 dark:border-gray-800">
                    <h2 class="text-lg font-semibold text-gray-950 dark:text-white">{{ $entry['period'] }}</h2>
                    <span class="rounded-full bg-success-50 px-3 py-1 text-xs font-medium text-success-700 dark:bg-success-400/10 dark:text-success-400">
                        Final
                        @if ($entry['report_date'])
                            · {{ $entry['report_date'] }}
                        @endif
                    </span>
                </div>

                @forelse ($entry['sections'] as $section)
                    <div class="mb-5 last:mb-0">
                        <h3 class="mb-2 text-sm font-semibold text-gray-800 dark:text-gray-200">{{ $section['label'] }}</h3>
                        @if ($section['narrative'])
                            <p class="whitespace-pre-line text-sm leading-6 text-gray-700 dark:text-gray-300">{{ $section['narrative'] }}</p>
                        @endif
                        @if ($section['photos'])
                            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                                @foreach ($section['photos'] as $photo)
                                    <img src="{{ $photo['url'] }}" alt="{{ $photo['alt'] }}" loading="lazy" class="aspect-square w-full rounded-lg border border-gray-200 object-cover dark:border-gray-700">
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Belum ada narasi atau foto portofolio pada rapor final periode ini.</p>
                @endforelse
            </section>
        @empty
            <div class="rounded-xl border border-dashed border-gray-300 p-10 text-center dark:border-gray-700">
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Belum ada portofolio final</h2>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Portofolio akan muncul setelah rapor anak difinalkan oleh kepala sekolah.</p>
            </div>
        @endforelse
    </div>
</x-filament-panels::page>

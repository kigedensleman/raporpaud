<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <x-filament::button type="submit" icon="heroicon-o-check">
                Simpan Pengaturan
            </x-filament::button>
            <a href="{{ route('home') }}" target="_blank" rel="noopener noreferrer" class="text-sm font-semibold text-primary-600 hover:underline">
                Lihat halaman depan
            </a>
        </div>
    </form>
</x-filament-panels::page>

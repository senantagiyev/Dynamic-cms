<x-filament-panels::page.simple>
    <x-slot name="heading">
        <div class="flex items-center gap-3">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                Admin Panelə Giriş
            </h1>
        </div>
    </x-slot>

    <x-filament-panels::form wire:submit.prevent="authenticate">
        {{ $this->form }}
        <x-filament-panels::form.actions :actions="$this->getCachedFormActions()" :full-width="$this->hasFullWidthFormActions()" />
    </x-filament-panels::form>

    {{-- reCAPTCHA --}}
    <script src="https://www.google.com/recaptcha/api.js?render={{ config('services.recaptcha.site_key') }}"></script>
    <script>
        grecaptcha.ready(function () {
            grecaptcha.execute('{{ config('services.recaptcha.site_key') }}', { action: 'login' })
                .then(function (token) {
                    @this.set('data.recaptcha_token', token);
                })
                .catch(function () {
                    alert('reCAPTCHA token alınarkən xəta baş verdi. Zəhmət olmasa yenidən cəhd edin.');
                });
        });

        // 🔹 bunu ayrıca yaz
        document.addEventListener("livewire:init", () => {
            Livewire.on("reloadPage", () => {
                window.location.reload();
            });
        });
    </script>
</x-filament-panels::page.simple>

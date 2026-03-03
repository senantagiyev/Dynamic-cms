<x-filament::widget>
    <x-filament::card>
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="p-2 bg-primary-100 dark:bg-primary-900 rounded-lg">
                    <x-heroicon-o-currency-dollar class="w-6 h-6 text-primary-600 dark:text-primary-400" />
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-800 dark:text-gray-100">Token Balansı</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Cari balansınız</p>
                </div>
            </div>
            <div class="text-right">
                <h3 class="text-3xl font-extrabold text-primary-600 dark:text-primary-400">{{ number_format($tokens) }}
                </h3>
                <span class="text-xs font-medium text-gray-400">Token</span>
            </div>
        </div>
    </x-filament::card>
</x-filament::widget>
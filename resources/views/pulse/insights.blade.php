<x-pulse::card :cols="$cols" :rows="$rows" :class="$class">
    <x-pulse::card-header
        name="Visitors"
        details="past {{ $days }} {{ $days === 1 ? 'day' : 'days' }}, by Laravel Device"
    >
        <x-slot:icon>
            <x-pulse::icons.cursor-arrow-rays />
        </x-slot:icon>
    </x-pulse::card-header>

    <x-pulse::scroll :expand="$expand" wire:poll.60s="">
        @if ($report->total() === 0)
            <x-pulse::no-results />
            @unless ($enabled)
                <p class="mt-2 text-xs text-center text-gray-500 dark:text-gray-400">Insights are off: set DEVICE_INSIGHTS=true.</p>
            @endunless
        @else
            <div class="grid grid-cols-3 gap-3 mb-6 text-center">
                @foreach (['Humans' => $report->humans(), 'Bots' => $report->bots(), 'AI bots' => $report->aiBots()] as $label => $value)
                    <div class="flex flex-col justify-center">
                        <span class="text-xl font-bold text-gray-700 dark:text-gray-300 tabular-nums">{{ number_format($value) }}</span>
                        <span class="text-xs uppercase font-bold text-gray-500 dark:text-gray-400">{{ $label }}</span>
                    </div>
                @endforeach
            </div>

            <x-pulse::table>
                <colgroup>
                    <col width="100%" />
                    <col width="0%" />
                    <col width="0%" />
                </colgroup>
                <x-pulse::thead>
                    <tr>
                        <x-pulse::th>Visitor</x-pulse::th>
                        <x-pulse::th class="text-right">Requests</x-pulse::th>
                        <x-pulse::th class="text-right">Share</x-pulse::th>
                    </tr>
                </x-pulse::thead>
                <tbody>
                    @foreach ($report->totals() as $bucket => $hits)
                        <tr wire:key="{{ $bucket }}" class="h-2 first:h-0"></tr>
                        <tr wire:key="{{ $bucket }}-row">
                            <x-pulse::td class="truncate">{{ $labels[$bucket] }}</x-pulse::td>
                            <x-pulse::td numeric class="text-gray-700 dark:text-gray-300 font-bold">{{ number_format($hits) }}</x-pulse::td>
                            <x-pulse::td numeric class="text-gray-500 dark:text-gray-400">{{ round($hits / $report->total() * 100, 1) }}%</x-pulse::td>
                        </tr>
                    @endforeach
                </tbody>
            </x-pulse::table>
        @endif
    </x-pulse::scroll>
</x-pulse::card>

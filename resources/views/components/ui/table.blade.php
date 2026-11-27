@props(['columns' => []])

<div class="flex flex-col gap-2">
    <p class="text-xs text-wulita-text-secondary md:hidden">Geser ke samping untuk melihat semua kolom.</p>
    <div class="overflow-x-auto rounded-xl border border-wulita-border bg-wulita-surface">
        <table {{ $attributes->class('w-full text-left text-sm text-wulita-dark') }}>
            <thead class="bg-wulita-surface-warm">
                <tr>
                    @foreach ($columns as $column)
                        @php($column = is_string($column) ? ['label' => $column] : $column)
                        <th
                            scope="col"
                            @class([
                                'whitespace-nowrap px-4 py-3 text-xs font-medium uppercase tracking-wide',
                                'text-wulita-text-secondary',
                                'text-right' => ($column['align'] ?? 'left') === 'right',
                            ])
                        >{{ $column['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-wulita-border">
                {{ $slot }}
            </tbody>
        </table>
    </div>
</div>

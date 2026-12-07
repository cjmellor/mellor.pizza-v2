@props([
    'status',
])

<span
    {{
        $attributes->class([
            'font-roboto-mono inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs/none font-medium tracking-[0.04em] whitespace-nowrap uppercase inset-ring',
            'bg-green-50 text-green-800 inset-ring-green-700/25 dark:bg-green-400/10 dark:text-green-200 dark:inset-ring-green-300/25' => $status === App\Eol\Status::Active,
            'bg-amber-50 text-amber-900 inset-ring-amber-700/25 dark:bg-amber-400/10 dark:text-amber-200 dark:inset-ring-amber-300/25' => $status === App\Eol\Status::SecurityOnly,
            'bg-red-50 text-red-800 inset-ring-red-700/25 dark:bg-red-400/10 dark:text-red-200 dark:inset-ring-red-300/25' => $status === App\Eol\Status::EndOfLife,
        ])
    }}
>
    <flux:icon
        class="size-3.5"
        :icon="match ($status) {
            App\Eol\Status::Active => 'check-circle',
            App\Eol\Status::SecurityOnly => 'shield-exclamation',
            App\Eol\Status::EndOfLife => 'x-circle',
        }"
        variant="micro"
    />
    {{ $status->label() }}
</span>

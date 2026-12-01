@props([
    'maker' => null,
    'checker' => null,
    'makerLabel' => __('components.confirm.maker'),
    'checkerLabel' => __('components.confirm.checker'),
    'makerAt' => null,
    'checkerAt' => null,
    'locked' => false,
])

@php
    $nameOf = static function ($person): ?string {
        if ($person === null) {
            return null;
        }

        if (is_string($person)) {
            return $person;
        }

        return (string) ($person->name ?? $person->email ?? '');
    };

    $idOf = static function ($person): ?string {
        if ($person === null) {
            return null;
        }

        return is_string($person) ? $person : (string) ($person->getKey() ?? $person->name ?? '');
    };

    $makerName = $nameOf($maker);
    $checkerName = $nameOf($checker);
    $violation = $maker !== null && $checker !== null && $idOf($maker) === $idOf($checker);

    $initials = static function (?string $name): string {
        if ($name === null || trim($name) === '') {
            return '—';
        }

        $parts = preg_split('/\s+/', trim($name)) ?: [];

        return mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1).(count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
    };
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white p-5 shadow-sm']) }}>
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm font-semibold text-slate-900">{{ __('components.confirm.title') }}</p>
        @if ($locked)
            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                <x-icon name="clock" class="size-3.5" />
                {{ __('components.confirm.locked') }}
            </span>
        @endif
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-2">
        @foreach ([
            ['label' => $makerLabel, 'name' => $makerName, 'at' => $makerAt, 'tone' => 'bg-slate-100 text-slate-600'],
            ['label' => $checkerLabel, 'name' => $checkerName, 'at' => $checkerAt, 'tone' => 'bg-emerald-50 text-emerald-700'],
        ] as $party)
            <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-3">
                <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">{{ $party['label'] }}</p>
                <div class="mt-2 flex items-center gap-2.5">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold {{ $party['tone'] }}">
                        {{ $initials($party['name']) }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-slate-800">{{ $party['name'] ?? __('components.confirm.unassigned') }}</p>
                        @if ($party['at'] !== null)
                            <p class="text-[11px] text-slate-500">
                                {{ $party['at'] instanceof \DateTimeInterface ? \Carbon\CarbonImmutable::instance($party['at'])->translatedFormat('j M Y H:i') : $party['at'] }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($violation)
        <p class="mt-3 flex items-start gap-2 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700">
            <x-icon name="alert" class="mt-0.5 size-4 shrink-0 text-red-500" />
            <span>{{ __('components.confirm.violation') }}</span>
        </p>
    @endif

    @if (! $slot->isEmpty())
        <div class="mt-4 flex flex-wrap justify-end gap-2">{{ $slot }}</div>
    @endif
</div>

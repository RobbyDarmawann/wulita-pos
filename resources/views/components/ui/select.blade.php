@props([
    'label',
    'name',
    'id' => null,
    'options' => [],
    'placeholder' => 'Pilih…',
    'help' => null,
    'value' => '',
])

@php
    $id = $id ?? $name;
    $error = $errors->first($name);
    $describedBy = trim(($help ? $id . '-help ' : '') . ($error ? $id . '-error' : ''));
    $wireModel = $attributes->wire('model');
    $wireProp = $wireModel->value() ?: null;
    $isLive = $wireModel->hasModifier('live');
    $items = [['value' => '', 'label' => $placeholder]];
    foreach ($options as $optionValue => $optionLabel) {
        $items[] = ['value' => (string) $optionValue, 'label' => (string) $optionLabel];
    }
    $selectConfig = json_encode([
        'items' => $items,
        'placeholder' => $placeholder,
        'wireProp' => $wireProp,
        'isLive' => $isLive,
        'initial' => (string) ($value ?? ''),
    ], JSON_UNESCAPED_UNICODE);
@endphp

<div
    x-data="wulitaSelect($el)"
    data-select-config="{{ $selectConfig }}"
    x-on:click.outside="close(false)"
    class="relative flex flex-col gap-1"
>
    <label id="{{ $id }}-label" for="{{ $id }}" class="text-sm font-medium text-wulita-dark">
        {{ $label }}
    </label>

    <input x-ref="hiddenInput" type="hidden" name="{{ $name }}" x-bind:value="value">

    <button
        x-ref="trigger"
        id="{{ $id }}"
        type="button"
        role="combobox"
        aria-haspopup="listbox"
        aria-labelledby="{{ $id }}-label"
        x-bind:aria-expanded="open ? 'true' : 'false'"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        x-on:click="toggle()"
        x-on:keydown="onTriggerKey($event)"
        {{ $attributes->whereDoesntStartWith('wire:model')->class([
            'flex h-11 w-full items-center justify-between gap-2 rounded-lg border',
            'bg-wulita-surface-field px-3 text-left text-sm',
            'border-wulita-border-strong hover:border-wulita-primary' => ! $error,
            'border-wulita-danger' => $error,
        ]) }}
    >
        <span
            class="min-w-0 truncate"
            x-bind:class="hasValue() ? 'text-wulita-dark' : 'text-wulita-text-secondary'"
            x-text="selectedLabel()"
        >{{ $placeholder }}</span>
        <x-ui.icons.chevron-down
            class="size-4.5 shrink-0 text-wulita-text-secondary transition-transform duration-150"
            x-bind:class="open && 'rotate-180'"
        />
    </button>

    <ul
        x-ref="listbox"
        x-show="open"
        x-cloak
        tabindex="-1"
        role="listbox"
        aria-labelledby="{{ $id }}-label"
        x-on:keydown="onListKey($event)"
        class="absolute top-full right-0 left-0 z-(--wulita-z-dropdown) mt-1 max-h-60 overflow-y-auto
            rounded-xl border border-wulita-border-strong bg-wulita-surface p-1 shadow-wulita"
    >
        <template x-for="(item, idx) in items" :key="String(idx) + '-' + item.value">
            <li
                role="option"
                :data-option-idx="idx"
                :aria-selected="isSelected(item.value) ? 'true' : 'false'"
                x-on:mouseenter="activeIndex = idx"
                x-on:click="choose(item.value)"
                x-bind:class="optionClass(item.value, idx)"
                class="flex min-h-10 cursor-pointer items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm"
            >
                <span class="min-w-0 break-words" x-text="item.label"></span>
                <span x-show="isSelected(item.value)" class="shrink-0">
                    <x-ui.icons.check class="size-4 text-wulita-primary-active" />
                </span>
            </li>
        </template>
    </ul>

    @if ($help)
        <p id="{{ $id }}-help" class="text-xs text-wulita-text-secondary">{{ $help }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="text-sm text-wulita-danger">{{ $error }}</p>
    @endif
</div>

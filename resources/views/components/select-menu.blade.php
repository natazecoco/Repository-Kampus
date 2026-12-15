@props([
    'name',
    'label',
    'options',
    'selected' => '',
    'id',
    'autoSubmit' => false,
    'fullWidth' => false,
    'labelledby' => null,
])

@php
    $optionItems = collect($options);
    $selectedValue = (string) $selected;

    if (! $optionItems->has($selectedValue) && $optionItems->isNotEmpty()) {
        $selectedValue = (string) $optionItems->keys()->first();
    }

    $selectedLabel = (string) $optionItems->get($selectedValue, $optionItems->first() ?? 'Pilih opsi');
    $selectedIndex = $optionItems->keys()->map(fn ($key) => (string) $key)->search($selectedValue);
    $widthClass = $fullWidth ? 'w-full' : 'w-40 max-w-[48vw] sm:w-auto sm:max-w-none';
@endphp

<div
    x-data="{
        open: false,
        value: @js($selectedValue),
        label: @js($selectedLabel),
        selectedIndex: @js($selectedIndex === false ? 0 : $selectedIndex),
        activeIndex: @js($selectedIndex === false ? 0 : $selectedIndex),
        autoSubmit: @js((bool) $autoSubmit),
        openMenu() {
            this.open = true;
            this.activeIndex = this.selectedIndex;
        },
        choose(value, label, index) {
            this.value = value;
            this.label = label;
            this.selectedIndex = index;
            this.activeIndex = index;
            this.open = false;
            this.$nextTick(() => {
                this.$refs.trigger.focus();
                if (this.autoSubmit) this.$refs.value.form.requestSubmit();
            });
        }
    }"
    @click.outside="open = false"
    @keydown.escape.prevent.stop="open = false; $refs.trigger.focus()"
    class="relative {{ $widthClass }}"
>
    <input x-ref="value" type="hidden" name="{{ $name }}" value="{{ $selectedValue }}" x-model="value">

    <button
        x-ref="trigger"
        id="{{ $id }}"
        type="button"
        role="combobox"
        aria-haspopup="listbox"
        aria-expanded="false"
        aria-controls="{{ $id }}-options"
        aria-autocomplete="none"
        @click="open ? open = false : openMenu()"
        @keydown.arrow-down.prevent="if (open) activeIndex = Math.min(activeIndex + 1, {{ max(0, $optionItems->count() - 1) }}); else openMenu()"
        @keydown.arrow-up.prevent="if (open) activeIndex = Math.max(activeIndex - 1, 0); else openMenu()"
        @keydown.home.prevent="if (open) activeIndex = 0"
        @keydown.end.prevent="if (open) activeIndex = {{ max(0, $optionItems->count() - 1) }}"
        @keydown.enter.prevent="if (open) document.getElementById(@js($id . '-option-') + activeIndex).click(); else openMenu()"
        @keydown.space.prevent="if (open) document.getElementById(@js($id . '-option-') + activeIndex).click(); else openMenu()"
        @keydown.escape.prevent.stop="open = false"
        class="flex w-full items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-left text-xs font-semibold text-slate-700 shadow-sm outline-none transition hover:border-gundar-primary/40 focus:border-gundar-primary focus:ring-4 focus:ring-gundar-primary/10 sm:text-sm {{ $fullWidth ? 'bg-slate-50' : '' }}"
        @if($labelledby)
            aria-labelledby="{{ $labelledby }}"
        @else
            aria-label="{{ $label }}"
        @endif
        :aria-expanded="open.toString()"
        :aria-activedescendant="open ? @js($id . '-option-') + activeIndex : null"
        :class="open ? 'border-gundar-primary ring-4 ring-gundar-primary/10' : ''"
    >
        <span x-text="label" class="min-w-0 truncate"></span>
        <svg class="h-4 w-4 shrink-0 text-gundar-primary transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 9-7 7-7-7" />
        </svg>
    </button>

    <div
        x-cloak
        x-show="open"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-1 scale-[0.98]"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-1 scale-[0.98]"
        @keydown.tab="open = false"
        class="absolute left-0 top-full z-[70] mt-2 w-full overflow-hidden rounded-2xl border border-slate-200/90 bg-white p-1.5 shadow-[0_16px_40px_rgb(43,37,45,0.16)]"
    >
        <ul id="{{ $id }}-options" role="listbox" aria-label="{{ $label }}" class="max-h-60 overflow-y-auto">
            @foreach($optionItems as $optionValue => $optionLabel)
                @php
                    $optionValueString = (string) $optionValue;
                    $optionLabelString = (string) $optionLabel;
                @endphp
                <li role="presentation">
                    <button
                        id="{{ $id }}-option-{{ $loop->index }}"
                        type="button"
                        role="option"
                        tabindex="-1"
                        aria-selected="{{ $selectedValue === $optionValueString ? 'true' : 'false' }}"
                        :aria-selected="value === @js($optionValueString) ? 'true' : 'false'"
                        @mousedown.prevent
                        @click="choose(@js($optionValueString), @js($optionLabelString), {{ $loop->index }})"
                        class="flex w-full items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-left text-xs font-semibold transition sm:text-sm"
                        :class="activeIndex === {{ $loop->index }} ? 'bg-gundar-primary/10 text-gundar-primary' : 'text-slate-700 hover:bg-gundar-primary/5 hover:text-gundar-primary'"
                    >
                        <span class="truncate">{{ $optionLabel }}</span>
                        <svg x-show="value === @js($optionValueString)" class="h-4 w-4 shrink-0 text-gundar-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                        </svg>
                    </button>
                </li>
            @endforeach
        </ul>
    </div>
</div>

// Modul dropdown kustom bertema Wulita untuk x-ui.select menggunakan Alpine bawaan Livewire (Bagian 6).

function parseSelectConfig(rootEl) {
    try {
        return JSON.parse(rootEl.dataset.selectConfig || '{}');
    } catch {
        return {};
    }
}

function buildSelectCore(cfg) {
    return {
        items: Array.isArray(cfg.items) ? cfg.items : [],
        placeholder: cfg.placeholder || 'Pilih…',
        wireProp: cfg.wireProp || null,
        isLive: Boolean(cfg.isLive),
        value: String(cfg.initial ?? ''),
        open: false,
        activeIndex: 0,
    };
}

const selectViewMethods = {
    init() {
        if (this.wireProp && this.$wire) {
            this.value = String(this.$wire.get(this.wireProp) ?? '');
            this.$watch(() => this.$wire.get(this.wireProp), (next) => {
                this.value = String(next ?? '');
            });
        }
        this.syncActiveToSelected();
    },

    selectedLabel() {
        return this.items.find((item) => item.value === this.value)?.label ?? this.placeholder;
    },

    hasValue() {
        return this.value !== '';
    },

    isSelected(itemValue) {
        return this.value === itemValue;
    },

    optionClass(itemValue, idx) {
        if (this.isSelected(itemValue)) {
            return 'bg-wulita-primary-soft font-semibold text-wulita-primary-active';
        }

        return this.activeIndex === idx
            ? 'bg-wulita-primary-softer text-wulita-dark'
            : 'text-wulita-dark';
    },

    syncActiveToSelected() {
        const idx = this.items.findIndex((item) => item.value === this.value);
        this.activeIndex = idx >= 0 ? idx : 0;
    },
};

const selectActionMethods = {
    toggle() {
        this.open ? this.close(false) : this.openMenu();
    },

    openMenu() {
        this.syncActiveToSelected();
        this.open = true;
        this.$nextTick(() => this.$refs.listbox?.focus());
    },

    close(restoreFocus = true) {
        if (!this.open) {
            return;
        }
        this.open = false;
        if (restoreFocus) {
            this.$nextTick(() => this.$refs.trigger?.focus());
        }
    },

    choose(itemValue) {
        this.value = String(itemValue ?? '');
        this.close(true);
        if (this.wireProp && this.$wire) {
            this.$wire.set(this.wireProp, this.value, this.isLive);
        }
        this.$refs.hiddenInput?.dispatchEvent(new Event('change', { bubbles: true }));
    },

    moveActive(delta) {
        if (this.items.length === 0) {
            return;
        }
        const next = (this.activeIndex + delta + this.items.length) % this.items.length;
        this.activeIndex = next;
        this.$nextTick(() => {
            const el = this.$refs.listbox?.querySelector(`[data-option-idx="${next}"]`);
            el?.scrollIntoView({ block: 'nearest' });
        });
    },
};

const selectKeyboardMethods = {
    onTriggerKey(event) {
        if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(event.key)) {
            event.preventDefault();
            this.openMenu();
        } else if (event.key === 'Escape') {
            this.close(false);
        }
    },

    onListKey(event) {
        const actions = {
            ArrowDown: () => this.moveActive(1),
            ArrowUp: () => this.moveActive(-1),
            Home: () => { this.activeIndex = 0; },
            End: () => { this.activeIndex = Math.max(0, this.items.length - 1); },
            Enter: () => this.choose(this.items[this.activeIndex]?.value ?? ''),
            ' ': () => this.choose(this.items[this.activeIndex]?.value ?? ''),
            Escape: () => this.close(true),
        };
        if (actions[event.key]) {
            event.preventDefault();
            actions[event.key]();
        } else if (event.key === 'Tab') {
            this.close(false);
        }
    },
};

function createSelectState(rootEl) {
    return Object.assign(
        buildSelectCore(parseSelectConfig(rootEl)),
        selectViewMethods,
        selectActionMethods,
        selectKeyboardMethods,
    );
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('wulitaSelect', createSelectState);
});

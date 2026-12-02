// Modul galeri geser detail produk Wulita memakai Alpine bawaan Livewire (Bagian 6, 5B-5).

function parseGalleryConfig(rootEl) {
    try {
        return JSON.parse(rootEl.dataset.galleryConfig || '{}');
    } catch {
        return {};
    }
}

function prefersReducedMotion() {
    return Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
}

function buildGalleryCore(cfg) {
    return {
        activeIndex: Number(cfg.initialSlide || 0),
        selectedVariantId: cfg.initialVariantId ?? null,
        slideCount: Number(cfg.slideCount || 1),
        variantSlides: cfg.variantSlides || {},
    };
}

const galleryMethods = {
    init() {
        if (this.$wire) {
            this.$watch(() => this.$wire.get('selectedVariantId'), (next) => {
                this.selectedVariantId = next ?? null;
                const target = next ? Number(this.variantSlides[next] ?? 0) : 0;
                this.$nextTick(() => this.goToSlide(target));
            });
        }
        this.$nextTick(() => this.goToSlide(this.activeIndex, true));
    },

    goToSlide(index, instant = false) {
        const maxIdx = Math.max(0, this.slideCount - 1);
        this.activeIndex = Math.max(0, Math.min(Number(index) || 0, maxIdx));
        const track = this.$refs.track;
        if (!track || track.clientWidth <= 0) {
            return;
        }
        track.scrollTo({
            left: this.activeIndex * track.clientWidth,
            behavior: instant || prefersReducedMotion() ? 'auto' : 'smooth',
        });
    },

    stepSlide(delta) {
        this.goToSlide(this.activeIndex + delta);
    },

    chooseVariant(variantId) {
        const nextId = this.selectedVariantId === variantId ? null : variantId;
        this.selectedVariantId = nextId;
        this.goToSlide(nextId ? Number(this.variantSlides[nextId] ?? 0) : 0);
    },

    syncFromScroll() {
        const track = this.$refs.track;
        if (!track || track.clientWidth <= 0) {
            return;
        }
        const maxIdx = Math.max(0, this.slideCount - 1);
        this.activeIndex = Math.max(0, Math.min(Math.round(track.scrollLeft / track.clientWidth), maxIdx));
    },
};

function createGalleryState(rootEl) {
    return Object.assign(buildGalleryCore(parseGalleryConfig(rootEl)), galleryMethods);
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('wulitaProductGallery', createGalleryState);
});

import Alpine from 'alpinejs';

window.Alpine = Alpine;

document.addEventListener('alpine:init', () => {
    Alpine.data('liveCatalogSearch', (searchUrl, catalogUrl) => ({
        query: new URLSearchParams(window.location.search).get('q') || '',
        results: [],
        open: false,
        loading: false,
        debounceTimer: null,

        search() {
            clearTimeout(this.debounceTimer);
            const trimmed = this.query.trim();

            if (trimmed.length < 2) {
                this.results = [];
                this.open = false;
                return;
            }

            this.loading = true;
            this.debounceTimer = setTimeout(async () => {
                try {
                    const response = await fetch(`${searchUrl}?q=${encodeURIComponent(trimmed)}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    if (response.ok) {
                        const data = await response.json();
                        this.results = data.products || [];
                        this.open = true;
                    }
                } catch (e) {
                    console.error('Search error:', e);
                } finally {
                    this.loading = false;
                }
            }, 220);
        },

        submitSearch() {
            const url = new URL(catalogUrl, window.location.origin);
            if (this.query.trim()) {
                url.searchParams.set('q', this.query.trim());
            }
            window.location.href = url.toString();
        },
    }));
});

Alpine.start();

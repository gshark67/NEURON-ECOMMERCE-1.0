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

    Alpine.data('neuronAiChat', (config) => ({
        open: Boolean(config.startOpen),
        loading: false,
        input: '',
        messages: Array.isArray(config.initialMessages) ? config.initialMessages : [],
        errorMessage: '',
        cartFeedbackId: null,
        loadedHistory: !config.autoLoad,

        init() {
            if (this.open && config.autoLoad && !this.loadedHistory) {
                this.loadHistory();
            }

            window.addEventListener('open-neuron-ai', () => {
                this.toggleOpen(true);
            });
        },

        toggleOpen(forceState = null) {
            this.open = forceState !== null ? forceState : !this.open;
            if (this.open) {
                if (config.autoLoad && !this.loadedHistory) {
                    this.loadHistory();
                }
                this.$nextTick(() => this.scrollToBottom());
            }
        },

        async loadHistory() {
            try {
                const res = await fetch(config.historyUrl, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (res.ok) {
                    const data = await res.json();
                    this.messages = Array.isArray(data.messages) ? data.messages : [];
                    this.loadedHistory = true;
                    this.$nextTick(() => this.scrollToBottom());
                }
            } catch (e) {
                console.error('AI history load error:', e);
            }
        },

        async send(presetText = null) {
            const text = (presetText !== null ? presetText : this.input).trim();
            if (!text || this.loading) {
                return;
            }

            this.errorMessage = '';
            if (presetText === null) {
                this.input = '';
            }

            const tempId = `tmp-${Date.now()}`;
            this.messages.push({
                id: tempId,
                role: 'user',
                content: text,
                products: [],
                created_at: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }),
            });

            this.loading = true;
            this.$nextTick(() => this.scrollToBottom());

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(config.messageUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ message: text }),
                });

                const data = await res.json();
                if (!res.ok) {
                    this.errorMessage = data.message || 'Gagal mengirim pesan ke NEURON AI.';
                    return;
                }

                const idx = this.messages.findIndex((m) => m.id === tempId);
                if (idx !== -1 && data.user_message) {
                    this.messages[idx] = data.user_message;
                }
                if (data.assistant_message) {
                    this.messages.push(data.assistant_message);
                }
            } catch (e) {
                console.error('AI send error:', e);
                this.errorMessage = 'Koneksi ke server terputus. Coba lagi sebentar.';
            } finally {
                this.loading = false;
                this.$nextTick(() => this.scrollToBottom());
            }
        },

        async resetChat() {
            if (this.loading) {
                return;
            }
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(config.resetUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (res.ok) {
                    this.messages = [];
                    this.errorMessage = '';
                }
            } catch (e) {
                console.error('AI reset error:', e);
            }
        },

        async addToCart(product) {
            if (!product || product.stock < 1) {
                return;
            }
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(config.cartUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ product_id: product.id, quantity: 1 }),
                });
                if (res.ok) {
                    const data = await res.json();
                    this.cartFeedbackId = product.id;
                    document.querySelectorAll('[data-cart-count]').forEach((el) => {
                        el.textContent = data.cart_count;
                    });
                    setTimeout(() => {
                        if (this.cartFeedbackId === product.id) {
                            this.cartFeedbackId = null;
                        }
                    }, 1800);
                }
            } catch (e) {
                console.error('Add to cart error:', e);
            }
        },

        formatMessageText(text) {
            const escaped = String(text || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            return escaped
                .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                .replace(/\n/g, '<br>');
        },

        scrollToBottom() {
            const container = this.$refs.messagesContainer;
            if (container) {
                container.scrollTop = container.scrollHeight;
            }
        },
    }));
});

Alpine.start();

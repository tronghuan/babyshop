import Alpine from 'alpinejs';

window.Alpine = Alpine;

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

// Ô tìm kiếm với gợi ý autocomplete
Alpine.data('searchBox', () => ({
    q: '',
    results: [],
    open: false,
    loading: false,
    async search() {
        if (this.q.trim().length < 2) {
            this.results = [];
            this.open = false;
            return;
        }
        this.loading = true;
        this.open = true;
        try {
            const res = await fetch(`/tim-kiem/goi-y?q=${encodeURIComponent(this.q)}`, {
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            this.results = data.products || [];
        } catch (e) {
            this.results = [];
        }
        this.loading = false;
    },
}));

// Mini-cart trên header
Alpine.data('miniCart', (initialCount = 0) => ({
    open: false,
    count: initialCount,
    subtotal: '0 ₫',
    items: [],
    toggle() {
        this.open = !this.open;
        if (this.open) this.refresh();
    },
    async refresh() {
        try {
            const res = await fetch('/gio-hang/mini', { headers: { Accept: 'application/json' } });
            const data = await res.json();
            this.count = data.count;
            this.subtotal = data.subtotal_formatted;
            this.items = data.items;
        } catch (e) {}
    },
}));

// Thêm vào giỏ (dùng chung cho trang sản phẩm / danh sách)
window.addToCart = async function (productId, variantId, quantity = 1) {
    const res = await fetch('/gio-hang/them', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrf(),
        },
        body: JSON.stringify({ product_id: productId, variant_id: variantId, quantity }),
    });
    if (!res.ok) {
        const err = await res.json().catch(() => ({}));
        alert(err.message || 'Không thể thêm vào giỏ. Vui lòng thử lại.');
        return false;
    }
    window.dispatchEvent(new CustomEvent('cart-updated'));
    return true;
};

// Nút yêu thích (tim) — bật/tắt sản phẩm trong danh sách yêu thích
Alpine.data('wishlistHeart', (productId, variantId = null, initialActive = false) => ({
    active: initialActive,
    busy: false,
    async toggle() {
        if (this.busy) return;
        this.busy = true;
        try {
            const res = await fetch('/yeu-thich/toggle', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf(),
                },
                body: JSON.stringify({ product_id: productId, variant_id: variantId }),
            });
            if (res.status === 401 || res.redirected) {
                window.location.href = '/login';
                return;
            }
            const data = await res.json();
            this.active = data.active;
            window.dispatchEvent(new CustomEvent('wishlist-updated', { detail: data }));
        } catch (e) {
            // ignore
        }
        this.busy = false;
    },
}));

// Chatbot AI của Babyshop
Alpine.data('chatWidget', () => ({
    open: false,
    input: '',
    sending: false,
    messages: [
        { role: 'assistant', text: 'Xin chào 👋 Mình là trợ lý Babyshop. Bạn cần tư vấn sản phẩm, chọn size hay tra cứu đơn hàng?', sources: [] },
    ],
    async send() {
        const text = this.input.trim();
        if (!text || this.sending) return;
        this.messages.push({ role: 'user', text, sources: [] });
        this.input = '';
        this.sending = true;
        this.$nextTick(() => this.scroll());
        try {
            const res = await fetch('/chatbot/hoi', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                body: JSON.stringify({ message: text }),
            });
            const data = await res.json();
            this.messages.push({ role: 'assistant', text: data.text, sources: data.sources || [] });
        } catch (e) {
            this.messages.push({ role: 'assistant', text: 'Xin lỗi, có lỗi kết nối. Bạn thử lại sau nhé.', sources: [] });
        }
        this.sending = false;
        this.$nextTick(() => this.scroll());
    },
    scroll() {
        const el = this.$refs.body;
        if (el) el.scrollTop = el.scrollHeight;
    },
}));

Alpine.start();

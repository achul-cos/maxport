import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// Konfigurasi dibaca saat runtime dari <meta>, jadi tidak perlu build ulang per server.
function createEcho() {
    const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.content || '';
    const key = meta('reverb-key');
    if (!key) return null;

    const scheme = meta('reverb-scheme') || window.location.protocol.replace(':', '');
    const port = Number(meta('reverb-port') || window.location.port || (scheme === 'https' ? 443 : 80));

    window.Pusher = Pusher;

    return new Echo({
        broadcaster: 'reverb',
        key,
        wsHost: meta('reverb-host') || window.location.hostname,
        wsPort: port,
        wssPort: port,
        forceTLS: scheme === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}

const pad = (n) => String(n).padStart(2, '0');
const sameDay = (a, b) => a.toDateString() === b.toDateString();

export default function registerChat(Alpine) {
    // "10:24" untuk hari ini, "20 Dec" untuk hari lain, dalam zona waktu browser.
    Alpine.magic('shortTime', () => (iso) => {
        const date = new Date(iso);
        return sameDay(date, new Date())
            ? `${pad(date.getHours())}:${pad(date.getMinutes())}`
            : date.toLocaleDateString([], { day: '2-digit', month: 'short' });
    });

    const userId = Number(document.querySelector('meta[name="user-id"]')?.content);
    if (!userId) return;

    const echo = createEcho();

    Alpine.data('conversationList', ({ items, activeId, listUrl }) => ({
        items,
        activeId,
        query: '',

        get filtered() {
            const q = this.query.trim().toLowerCase();
            if (!q) return this.items;
            return this.items.filter((i) => [i.name, i.product, i.preview].some((t) => (t || '').toLowerCase().includes(q)));
        },

        // Pesan baru: perbarui cuplikan, jam, badge, lalu naikkan ke paling atas.
        onActivity({ message, own }) {
            const item = this.items.find((i) => i.id === message.conversation_id);
            if (!item) return this.reload();

            item.preview = message.body;
            item.time = message.created_at;
            item.unread = own || item.id === this.activeId ? 0 : item.unread + 1;
            this.items = [item, ...this.items.filter((i) => i !== item)];
        },

        async reload() {
            try {
                const response = await fetch(listUrl, { headers: { Accept: 'application/json' } });
                if (response.ok) this.items = (await response.json()).items;
            } catch {
                // Daftar diperbarui lagi pada pesan berikutnya.
            }
        },
    }));

    Alpine.data('chatRoom', ({ conversationId, messages, sendUrl, updatesUrl }) => ({
        messages,
        userId,
        body: '',
        sending: false,
        error: '',
        online: false,

        init() {
            this.scroll();

            if (echo) {
                echo.private(`conversations.${conversationId}`)
                    .listen('.message.sent', (message) => {
                        this.add(message);
                        this.sync(); // tandai dibaca
                    })
                    .subscribed(() => {
                        this.online = true;
                        this.sync();
                    });

                echo.connector.pusher.connection.bind('state_change', ({ current }) => {
                    if (current !== 'connected') this.online = false;
                });
            }

            // Cadangan kalau WebSocket tidak tersambung.
            setInterval(() => this.online || this.sync(), 5000);
        },

        add(message) {
            if (this.messages.some((m) => m.id === message.id)) return;
            this.messages.push(message);
            this.messages.sort((a, b) => a.id - b.id);
            this.scroll();
        },

        async sync() {
            const after = this.messages.at(-1)?.id ?? 0;
            try {
                const response = await fetch(`${updatesUrl}?after=${after}`, { headers: { Accept: 'application/json' } });
                if (response.ok) (await response.json()).messages.forEach((m) => this.add(m));
            } catch {
                // Dicoba lagi pada putaran berikutnya.
            }
        },

        async send() {
            const body = this.body.trim();
            if (!body || this.sending) return;

            this.sending = true;
            this.error = '';
            try {
                const headers = {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                };
                if (echo?.socketId()) headers['X-Socket-ID'] = echo.socketId();

                const response = await fetch(sendUrl, { method: 'POST', headers, body: JSON.stringify({ body }) });
                if (!response.ok) throw new Error();

                const { message } = await response.json();
                // Jangan lewati pesan lawan bicara yang id-nya lebih kecil.
                await this.sync();
                this.add(message);
                this.body = '';
                window.dispatchEvent(new CustomEvent('conversation-activity', { detail: { message, own: true } }));
            } catch {
                this.error = 'Message was not sent. Please try again.';
            } finally {
                this.sending = false;
            }
        },

        time(iso) {
            const date = new Date(iso);
            return `${pad(date.getHours())}:${pad(date.getMinutes())}`;
        },

        // Pemisah tanggal ("Today") muncul saat hari berbeda dari pesan sebelumnya.
        dayLabel(index) {
            const date = new Date(this.messages[index].created_at);
            const previous = index > 0 ? new Date(this.messages[index - 1].created_at) : null;
            if (previous && sameDay(date, previous)) return '';

            const now = new Date();
            const yesterday = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1);
            if (sameDay(date, now)) return 'Today';
            if (sameDay(date, yesterday)) return 'Yesterday';
            return date.toLocaleDateString([], { day: 'numeric', month: 'long', year: 'numeric' });
        },

        scroll() {
            this.$nextTick(() => this.$refs.list?.scrollTo({ top: this.$refs.list.scrollHeight }));
        },
    }));

    // Pesan masuk di halaman mana pun: segarkan daftar percakapan dan badge menu.
    echo?.private(`users.${userId}`).listen('.message.sent', (message) => {
        window.dispatchEvent(new CustomEvent('conversation-activity', { detail: { message, own: false } }));

        if (document.querySelector(`[data-conversation="${message.conversation_id}"]`)) return;

        document.querySelectorAll('[data-unread-badge]').forEach((badge) => {
            badge.textContent = Number(badge.textContent || 0) + 1;
            badge.classList.remove('hidden');
        });
    });
}

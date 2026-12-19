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

export default function registerChat(Alpine) {
    const userId = Number(document.querySelector('meta[name="user-id"]')?.content);
    if (!userId) return;

    const echo = createEcho();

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
            } catch {
                this.error = 'Message was not sent. Please try again.';
            } finally {
                this.sending = false;
            }
        },

        time(iso) {
            return new Date(iso).toLocaleString([], { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
        },

        scroll() {
            this.$nextTick(() => this.$refs.list?.scrollTo({ top: this.$refs.list.scrollHeight }));
        },
    }));

    // Notifikasi pesan baru di halaman mana pun.
    echo?.private(`users.${userId}`).listen('.message.sent', (message) => {
        if (document.querySelector(`[data-conversation="${message.conversation_id}"]`)) return;

        if (document.querySelector('[data-inbox]')) {
            window.location.reload();
            return;
        }

        document.querySelectorAll('[data-unread-badge]').forEach((badge) => {
            badge.textContent = Number(badge.textContent || 0) + 1;
            badge.classList.remove('hidden');
        });
    });
}

@extends('layouts.app')

@section('title', 'Simulasi Chat')

@section('content')
    <h1 class="text-2xl font-bold mb-1">Simulasi Chat WhatsApp</h1>
    <p class="text-gray-500 mb-6">Coba jadi pembeli. Agen AI menjawab, dan keputusanmu di Beranda langsung sampai ke pembeli.</p>

    <div class="grid md:grid-cols-3 gap-6">
        {{-- Tampilan HP --}}
        <div class="md:col-span-2 flex justify-center">
            <div class="w-full max-w-md rounded-3xl border-8 border-gray-800 overflow-hidden shadow-xl bg-[#efeae2] flex flex-col" style="height: 640px;">
                <div class="bg-[#075e54] text-white px-4 py-3 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center font-bold">{{ mb_substr(config('wagent.store_name'), 0, 1) }}</div>
                    <div>
                        <p class="font-semibold leading-tight">{{ config('wagent.store_name') }}</p>
                        <p id="status" class="text-xs text-green-100">online</p>
                    </div>
                </div>

                <div id="chat" class="flex-1 overflow-y-auto px-3 py-4 space-y-2 text-sm"></div>

                <form id="form" class="bg-[#f0f0f0] px-3 py-2 flex items-center gap-2">
                    <label title="Kirim foto bukti transfer"
                           class="w-10 h-10 rounded-full flex items-center justify-center text-gray-500 hover:bg-gray-200 cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                        </svg>
                        <input id="image" type="file" accept="image/*" class="hidden">
                    </label>
                    <input id="message" type="text" autocomplete="off" placeholder="Ketik pesan..."
                           class="flex-1 rounded-full px-4 py-2 border border-gray-300 focus:outline-none">
                    <button id="send" class="w-10 h-10 rounded-full bg-[#00a884] text-white font-bold">➤</button>
                </form>
            </div>
        </div>

        {{-- Panel pengaturan --}}
        <div class="space-y-4">
            <div class="bg-white rounded-xl border p-4">
                <label class="block text-sm font-semibold mb-1">Nomor WhatsApp pembeli</label>
                <input id="phone" type="text" value="6281200000003"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                <p class="text-xs text-gray-500 mt-1">Ganti nomor untuk berperan sebagai pembeli lain.</p>
                <div class="flex gap-2 mt-3">
                    <button id="load" class="flex-1 rounded-lg border px-3 py-2 text-sm hover:bg-gray-50">Muat chat</button>
                    <button id="reset" class="flex-1 rounded-lg border border-red-300 text-red-600 px-3 py-2 text-sm hover:bg-red-50">Reset ingatan agen</button>
                </div>
            </div>

            <div class="bg-white rounded-xl border p-4 text-sm">
                <p class="font-semibold mb-2">Contoh pesan</p>
                <div class="space-y-2">
                    <button class="example w-full text-left rounded-lg bg-gray-50 hover:bg-green-50 px-3 py-2">Kak, ada menu apa aja?</button>
                    <button class="example w-full text-left rounded-lg bg-gray-50 hover:bg-green-50 px-3 py-2">Mau pesan bolu pandan 3 loyang untuk hari Sabtu</button>
                    <button class="example w-full text-left rounded-lg bg-gray-50 hover:bg-green-50 px-3 py-2">Kak, pesanan saya gimana ya?</button>
                </div>
                <p class="text-xs text-gray-500 mt-3">Untuk mengirim bukti transfer, klik ikon klip di sebelah kiri kolom pesan lalu pilih foto.</p>
            </div>

            <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4 text-sm text-yellow-900">
                <p class="font-semibold mb-1">Tips demo</p>
                <p>Buka <a href="{{ route('dashboard') }}" target="_blank" class="underline">Beranda</a> di tab lain.
                    Setelah agen membuat draf pesanan, klik Setujui di sana. Notifikasinya muncul otomatis di chat ini.</p>
            </div>
        </div>
    </div>

    <script>
        const routes = {
            messages: "{{ route('simulator.messages') }}",
            send: "{{ route('simulator.send') }}",
            reset: "{{ route('simulator.reset') }}",
        };
        const csrf = document.querySelector('meta[name="csrf-token"]').content;

        const chat = document.getElementById('chat');
        const form = document.getElementById('form');
        const input = document.getElementById('message');
        const phoneInput = document.getElementById('phone');
        const statusText = document.getElementById('status');
        const imageInput = document.getElementById('image');

        let sending = false;
        let lastSignature = '';

        const phone = () => phoneInput.value.trim();

        // Amankan teks, lalu ubah format WhatsApp (*tebal*, _miring_) jadi HTML
        function format(text) {
            const safe = (text || '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            return safe
                .replace(/\*([^*\n]+)\*/g, '<b>$1</b>')
                .replace(/_([^_\n]+)_/g, '<i>$1</i>')
                .replace(/\n/g, '<br>');
        }

        function bubble(from, text, time, type, image) {
            const mine = from === 'buyer';
            const notif = type === 'notifikasi';
            const wrap = document.createElement('div');
            wrap.className = 'flex ' + (mine ? 'justify-end' : 'justify-start');
            wrap.innerHTML =
                '<div class="max-w-[80%] rounded-lg px-3 py-2 shadow-sm ' +
                (mine ? 'bg-[#d9fdd3]' : notif ? 'bg-yellow-50 border border-yellow-300' : 'bg-white') + '">' +
                (notif ? '<p class="text-xs font-semibold text-yellow-700 mb-1">Dari pemilik toko</p>' : '') +
                (image ? '<a href="' + image + '" target="_blank"><img src="' + image + '" class="rounded-md mb-1 max-h-48"></a>' : '') +
                '<p>' + format(text) + '</p>' +
                '<p class="text-[10px] text-gray-400 text-right mt-1">' + (time || '') + '</p>' +
                '</div>';
            chat.appendChild(wrap);
        }

        function render(messages) {
            const signature = messages.map(m => m.id).join(',');
            if (signature === lastSignature) return;
            lastSignature = signature;

            chat.innerHTML = '';
            if (messages.length === 0) {
                chat.innerHTML = '<p class="text-center text-gray-500 text-xs mt-8">Belum ada chat. Kirim pesan pertama.</p>';
            }
            messages.forEach(m => bubble(m.from, m.text, m.time, m.type, m.image));
            chat.scrollTop = chat.scrollHeight;
        }

        async function load() {
            if (sending || !phone()) return;
            const res = await fetch(routes.messages + '?phone=' + encodeURIComponent(phone()), {
                headers: { 'Accept': 'application/json' },
            });
            if (res.ok) render((await res.json()).messages);
        }

        async function post(url, body) {
            return fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify(body),
            });
        }

        async function send(text) {
            if (!text || sending) return;
            sending = true;
            input.value = '';
            bubble('buyer', text, 'mengirim...', 'pesan_masuk');
            statusText.textContent = 'sedang mengetik...';
            chat.scrollTop = chat.scrollHeight;

            try {
                const res = await post(routes.send, { phone: phone(), message: text });
                const data = await res.json();
                if (!data.ok) {
                    bubble('agent', 'Gagal: ' + (data.error || data.message || 'Terjadi kesalahan.'), '', 'balasan');
                }
            } catch (e) {
                bubble('agent', 'Koneksi ke server gagal.', '', 'balasan');
            }

            sending = false;
            statusText.textContent = 'online';
            lastSignature = '';
            await load();
        }

        // Kirim foto sebagai bukti transfer
        imageInput.addEventListener('change', async () => {
            const file = imageInput.files[0];
            if (!file || sending) return;
            sending = true;

            bubble('buyer', '[Foto bukti transfer]', 'mengirim...', 'pesan_masuk', URL.createObjectURL(file));
            statusText.textContent = 'memeriksa bukti transfer...';
            chat.scrollTop = chat.scrollHeight;

            const body = new FormData();
            body.append('phone', phone());
            body.append('image', file);
            if (input.value.trim()) body.append('message', input.value.trim());
            input.value = '';
            imageInput.value = '';

            try {
                const res = await fetch(routes.send, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body,
                });
                const data = await res.json();
                if (!data.ok) {
                    bubble('agent', 'Gagal: ' + (data.error || data.message || 'Terjadi kesalahan.'), '', 'balasan');
                }
            } catch (e) {
                bubble('agent', 'Koneksi ke server gagal.', '', 'balasan');
            }

            sending = false;
            statusText.textContent = 'online';
            lastSignature = '';
            await load();
        });

        form.addEventListener('submit', e => {
            e.preventDefault();
            send(input.value.trim());
        });

        document.querySelectorAll('.example').forEach(btn =>
            btn.addEventListener('click', () => send(btn.textContent.trim()))
        );

        document.getElementById('load').addEventListener('click', () => {
            lastSignature = '';
            load();
        });

        document.getElementById('reset').addEventListener('click', async () => {
            await post(routes.reset, { phone: phone() });
            alert('Ingatan agen untuk nomor ini sudah dihapus. Riwayat chat tetap tersimpan di log.');
        });

        // Muat chat sekarang, lalu cek pesan baru setiap 3 detik (misalnya notifikasi dari pemilik)
        load();
        setInterval(load, 3000);
    </script>
@endsection
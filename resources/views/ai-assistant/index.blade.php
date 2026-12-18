@extends('layouts.app')
@section('title', 'Asisten AI Apotek')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-4">
        <h2 class="text-2xl font-bold text-slate-800">Asisten AI Apotek</h2>
        <p class="text-sm text-slate-500">Tanyakan seputar obat, dosis, stok, atau operasional apotek.</p>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm flex flex-col" style="height: 70vh;">
        <div id="chat-log" class="flex-1 overflow-y-auto p-4 space-y-3">
            <div class="text-center text-slate-400 text-sm py-8" id="chat-empty">
                Mulai percakapan dengan mengetik pertanyaan di bawah.
            </div>
        </div>

        <form id="chat-form" class="border-t border-slate-200 p-3 flex gap-2">
            <input type="text" id="chat-input" required placeholder="Tulis pertanyaan..." autocomplete="off"
                   class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" id="chat-send" class="btn-primary px-5 py-2 rounded-lg text-sm font-bold">Kirim</button>
        </form>
    </div>
</div>

<script>
(function () {
    const form = document.getElementById('chat-form');
    const input = document.getElementById('chat-input');
    const log = document.getElementById('chat-log');
    const sendBtn = document.getElementById('chat-send');
    const empty = document.getElementById('chat-empty');

    function appendBubble(text, isUser) {
        if (empty) empty.remove();
        const wrap = document.createElement('div');
        wrap.className = isUser ? 'flex justify-end' : 'flex justify-start';
        const bubble = document.createElement('div');
        bubble.className = isUser
            ? 'max-w-[80%] bg-primary text-white rounded-2xl rounded-br-sm px-4 py-2 text-sm whitespace-pre-wrap'
            : 'max-w-[80%] bg-slate-100 text-slate-800 rounded-2xl rounded-bl-sm px-4 py-2 text-sm whitespace-pre-wrap';
        bubble.textContent = text;
        wrap.appendChild(bubble);
        log.appendChild(wrap);
        log.scrollTop = log.scrollHeight;
        return bubble;
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const prompt = input.value.trim();
        if (!prompt) return;

        appendBubble(prompt, true);
        input.value = '';
        sendBtn.disabled = true;
        sendBtn.textContent = '...';

        const loading = appendBubble('Sedang berpikir...', false);

        try {
            const res = await fetch('{{ route('ai-assistant.ask') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ prompt }),
            });
            const data = await res.json();
            loading.textContent = data.answer || 'Tidak ada jawaban.';
        } catch (err) {
            loading.textContent = 'Gagal menghubungi asisten AI.';
        } finally {
            sendBtn.disabled = false;
            sendBtn.textContent = 'Kirim';
            log.scrollTop = log.scrollHeight;
        }
    });
})();
</script>
@endsection

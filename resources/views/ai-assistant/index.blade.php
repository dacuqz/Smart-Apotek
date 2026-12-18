@extends('layouts.app')
@section('title', 'MIRA - Maranatha Information & Retail Assistant')

@section('content')
<style>
    @keyframes mira-float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-6px); }
    }
    @keyframes mira-blink {
        0%, 92%, 100% { transform: scaleY(1); }
        95% { transform: scaleY(0.1); }
    }
    @keyframes mira-talk {
        0%, 100% { transform: scaleY(1); }
        50% { transform: scaleY(0.55); }
    }
    @keyframes mira-think {
        0%, 100% { transform: rotate(0deg); }
        25% { transform: rotate(-8deg); }
        75% { transform: rotate(8deg); }
    }
    @keyframes mira-pulse-ring {
        0% { transform: scale(0.9); opacity: 0.7; }
        100% { transform: scale(1.6); opacity: 0; }
    }
    .mira-mascot { animation: mira-float 3s ease-in-out infinite; }
    .mira-eye { animation: mira-blink 4s infinite; transform-origin: center; }
    .mira-mascot.is-thinking { animation: mira-think 0.6s ease-in-out infinite; }
    .mira-mascot.is-thinking .mira-mouth { animation: mira-talk 0.5s ease-in-out infinite; }
    .mira-mascot.is-talking .mira-mouth { animation: mira-talk 0.35s ease-in-out infinite; }
    .mira-ring {
        position: absolute; inset: 0; border-radius: 9999px;
        border: 2px solid #10b981; opacity: 0;
    }
    .mira-mascot.is-thinking .mira-ring { animation: mira-pulse-ring 1.2s ease-out infinite; }
</style>

<div class="max-w-3xl mx-auto">
    <div class="flex items-center gap-4 mb-4">
        <!-- Mascot -->
        <div class="relative w-20 h-20 shrink-0">
            <div class="mira-ring"></div>
            <svg id="mira-mascot" class="mira-mascot w-20 h-20" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                <!-- Body -->
                <circle cx="50" cy="52" r="34" fill="#10b981"/>
                <circle cx="50" cy="52" r="34" fill="url(#miraGrad)"/>
                <defs>
                    <radialGradient id="miraGrad" cx="35%" cy="30%" r="75%">
                        <stop offset="0%" stop-color="#6ee7b7"/>
                        <stop offset="100%" stop-color="#059669"/>
                    </radialGradient>
                </defs>
                <!-- Antenna -->
                <line x1="50" y1="18" x2="50" y2="8" stroke="#065f46" stroke-width="3" stroke-linecap="round"/>
                <circle cx="50" cy="6" r="4" fill="#fbbf24"/>
                <!-- Eyes -->
                <ellipse class="mira-eye" cx="38" cy="48" rx="6" ry="8" fill="#ffffff"/>
                <ellipse class="mira-eye" cx="62" cy="48" rx="6" ry="8" fill="#ffffff"/>
                <circle cx="39" cy="49" r="3" fill="#064e3b"/>
                <circle cx="63" cy="49" r="3" fill="#064e3b"/>
                <!-- Cheeks -->
                <circle cx="30" cy="60" r="4" fill="#fca5a5" opacity="0.7"/>
                <circle cx="70" cy="60" r="4" fill="#fca5a5" opacity="0.7"/>
                <!-- Mouth -->
                <path class="mira-mouth" d="M40 64 Q50 74 60 64" stroke="#064e3b" stroke-width="3" fill="none" stroke-linecap="round" style="transform-origin: 50px 68px;"/>
            </svg>
        </div>
        <div>
            <h2 class="text-2xl font-bold text-slate-800">MIRA</h2>
            <p class="text-sm text-slate-500">Maranatha Information &amp; Retail Assistant &mdash; tanyakan seputar obat, dosis, stok, atau operasional apotek.</p>
        </div>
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
    const mascot = document.getElementById('mira-mascot');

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

        if (mascot) mascot.classList.add('is-thinking');

        const loading = appendBubble('MIRA sedang berpikir...', false);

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
            loading.textContent = 'Gagal menghubungi MIRA.';
        } finally {
            if (mascot) {
                mascot.classList.remove('is-thinking');
                mascot.classList.add('is-talking');
                setTimeout(() => mascot.classList.remove('is-talking'), 1500);
            }
            sendBtn.disabled = false;
            sendBtn.textContent = 'Kirim';
            log.scrollTop = log.scrollHeight;
        }
    });
})();
</script>
@endsection

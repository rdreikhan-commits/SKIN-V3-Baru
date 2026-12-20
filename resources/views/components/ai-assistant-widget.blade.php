@php
    $aiProviderLabel = app(\App\Services\SkinAiService::class)->activeProviderLabel();
    $userRole = Auth::user()?->roles->first()?->name ?? 'ormawa';
    $quickChips = match ($userRole) {
        'satgas_ppks' => ['Cek antrean telaah Satgas', 'Jelaskan bedanya R1, R2, R3, R4, R5', 'Agenda kegiatan mendatang'],
        'prodi', 'dekanat' => ['Cek antrean HIMA saya', 'Jelaskan alur HIMA & Sarpras Prodi', 'Agenda kegiatan mendatang'],
        'ormawa' => ['Cek sisa saldo & status pengajuan saya', 'Jelaskan alur HIMA vs UKM', 'Apa bedanya R1, R2, dan R3?'],
        default => ['Cek antrean verifikasi saya', 'Ringkasan saldo kas ormawa', 'Agenda kegiatan mendatang'],
    };
@endphp

<div x-data="{
        open: false,
        loading: false,
        input: '',
        messages: [
            {
                role: 'assistant',
                text: 'Halo! Saya **SKIN AI**. Tanyakan antrean tugas, agenda mendatang, saldo kas, aturan HIMA/UKM, atau klasifikasi Satgas PPKPT R1–R5.',
                links: []
            }
        ],
        chips: @js($quickChips),
        async send(customText = null) {
            const q = (customText !== null ? customText : this.input).trim();
            if (!q || this.loading) return;
            if (customText === null) this.input = '';

            this.messages.push({ role: 'user', text: q, links: [] });
            this.loading = true;
            this.$nextTick(() => {
                if (this.$refs.chatBody) this.$refs.chatBody.scrollTop = this.$refs.chatBody.scrollHeight;
            });

            try {
                const res = await fetch('{{ route('ai.chat') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ question: q })
                });

                if (res.ok) {
                    const data = await res.json();
                    this.messages.push({
                        role: 'assistant',
                        text: data.reply || 'Tidak ada respons.',
                        links: data.links || []
                    });
                    if (Array.isArray(data.suggestions) && data.suggestions.length) {
                        this.chips = data.suggestions;
                    }
                } else {
                    this.messages.push({ role: 'assistant', text: 'Maaf, gagal memproses permintaan AI saat ini.', links: [] });
                }
            } catch (e) {
                this.messages.push({ role: 'assistant', text: 'Koneksi terputus saat menghubungi asisten AI.', links: [] });
            } finally {
                this.loading = false;
                this.$nextTick(() => {
                    if (this.$refs.chatBody) this.$refs.chatBody.scrollTop = this.$refs.chatBody.scrollHeight;
                });
            }
        },
        formatText(text) {
            const escaped = String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
            return escaped
                .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
                .replace(/`([^`]+)`/g, '<code class=&quot;px-1 py-0.5 rounded bg-slate-200/70 text-[11px]&quot;>$1</code>')
                .replace(/\n/g, '<br>');
        }
    }"
    class="fixed bottom-5 right-5 z-40">

    {{-- Panel Chat AI --}}
    <div x-show="open"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-3 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-3 scale-95"
         x-cloak
         class="mb-3 w-[calc(100vw-2.5rem)] sm:w-96 bg-white border border-slate-200 rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[75vh]">

        <div class="bg-[#0B1528] text-white px-4 py-3 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span class="font-extrabold text-sm tracking-tight">Asisten SKIN AI</span>
                </div>
                <p class="text-[10px] text-slate-300 truncate mt-0.5">{{ $aiProviderLabel }}</p>
            </div>
            <button type="button" @click="open = false"
                    class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-slate-200 cursor-pointer"
                    aria-label="Tutup asisten AI">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div x-ref="chatBody" class="p-3.5 space-y-3 overflow-y-auto flex-1 bg-slate-50/70 text-xs">
            <template x-for="(m, idx) in messages" :key="idx">
                <div :class="m.role === 'user' ? 'flex justify-end' : 'flex justify-start'">
                    <div :class="m.role === 'user'
                            ? 'bg-indigo-600 text-white rounded-2xl rounded-br-xs px-3.5 py-2.5 max-w-[85%] shadow-xs'
                            : 'bg-white border border-slate-200 text-slate-800 rounded-2xl rounded-bl-xs px-3.5 py-2.5 max-w-[90%] shadow-xs'">
                        <div class="leading-relaxed" x-html="formatText(m.text)"></div>
                        <div x-show="m.links && m.links.length" class="flex flex-wrap gap-1.5 mt-2 pt-2 border-t border-slate-100">
                            <template x-for="(lnk, lidx) in (m.links || [])" :key="lidx">
                                <a :href="lnk.url"
                                   class="px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-[10px] border border-indigo-200/70 transition">
                                    <span x-text="lnk.label"></span> &rarr;
                                </a>
                            </template>
                        </div>
                    </div>
                </div>
            </template>

            <div x-show="loading" class="flex justify-start">
                <div class="bg-white border border-slate-200 text-slate-500 rounded-2xl px-3.5 py-2 text-[11px] italic">
                    Sedang membaca data SKIN ITG...
                </div>
            </div>
        </div>

        {{-- Quick Chips --}}
        <div class="px-3 py-2 bg-white border-t border-slate-100 flex flex-wrap gap-1.5">
            <template x-for="(chip, cidx) in chips" :key="cidx">
                <button type="button" @click="send(chip)"
                        class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 text-[11px] font-semibold transition cursor-pointer">
                    <span x-text="chip"></span>
                </button>
            </template>
        </div>

        <form @submit.prevent="send()" class="p-2.5 bg-white border-t border-slate-200 flex items-center gap-2">
            <input type="text" x-model="input" placeholder="Tulis pertanyaan Anda..."
                   class="flex-1 text-xs rounded-xl border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 px-3 py-2">
            <button type="submit" :disabled="loading || !input.trim()"
                    class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white text-xs font-bold transition cursor-pointer">
                Kirim
            </button>
        </form>
    </div>

    {{-- Floating Trigger Button --}}
    <button type="button" @click="open = !open"
            class="ml-auto flex items-center gap-2 px-4 py-2.5 rounded-full bg-[#0B1528] hover:bg-indigo-700 text-white shadow-xl border border-indigo-400/30 text-xs font-bold transition active:scale-95 cursor-pointer">
        <svg class="w-4 h-4 text-amber-300 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z"/>
        </svg>
        <span>Tanya AI SKIN</span>
    </button>
</div>

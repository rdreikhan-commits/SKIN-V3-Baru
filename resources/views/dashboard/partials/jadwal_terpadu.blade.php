<div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-slate-100 pb-3">
        <div>
            <h3 class="font-bold text-slate-900 text-sm sm:text-base">Jadwal Terpadu Fasilitas &amp; Barang</h3>
            <p class="text-xs text-slate-500 mt-0.5">Tampilan ringkas pemakaian ruangan dan barang oleh seluruh organisasi mahasiswa</p>
        </div>
        <div class="flex flex-wrap items-center gap-4 text-xs mt-2 sm:mt-0">
            <span class="inline-flex items-center gap-1.5 font-medium text-slate-600">
                <span class="w-2.5 h-2.5 rounded-full bg-indigo-500 ring-2 ring-indigo-100"></span>
                Fasilitas ({{ $calendarTempat->count() }})
            </span>
            <span class="inline-flex items-center gap-1.5 font-medium text-slate-600">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 ring-2 ring-amber-100"></span>
                Barang ({{ $calendarBarang->count() }})
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
        <div class="lg:col-span-7">
            <x-calendar-style />
            <div class="skin-calendar-wrapper skin-calendar-compact">
                <div id="calendar"></div>
            </div>
        </div>

        <div class="lg:col-span-5 bg-slate-50/70 border border-slate-200/80 rounded-xl p-4 space-y-3 text-xs">
            <div class="flex items-center justify-between border-b border-slate-200/70 pb-2">
                <span class="font-bold text-slate-800">Pemakaian Terjadwal Terdekat</span>
                <span class="text-[11px] text-slate-500">{{ $calendarTempat->count() + $calendarBarang->count() }} Total</span>
            </div>
            <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                @foreach($calendarTempat->take(4) as $c)
                    <div class="p-2.5 rounded-lg bg-white border border-slate-200/80 flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-800 truncate">{{ $c->ruangan->nama_ruangan ?? $c->nama_kegiatan }}</div>
                            <div class="text-[11px] text-slate-500 truncate">{{ $c->nama_kegiatan }}</div>
                        </div>
                        <span class="shrink-0 px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold text-[10px] whitespace-nowrap">
                            {{ \Carbon\Carbon::parse($c->tgl_mulai)->format('d/m') }}
                        </span>
                    </div>
                @endforeach
                @foreach($calendarBarang->take(4) as $c)
                    <div class="p-2.5 rounded-lg bg-white border border-slate-200/80 flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-800 truncate">{{ $c->nama_kegiatan }}</div>
                            <div class="text-[11px] text-slate-500">Peminjaman Barang/Alat</div>
                        </div>
                        <span class="shrink-0 px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-semibold text-[10px] whitespace-nowrap">
                            {{ \Carbon\Carbon::parse($c->tgl_mulai)->format('d/m') }}
                        </span>
                    </div>
                @endforeach
                @if($calendarTempat->isEmpty() && $calendarBarang->isEmpty())
                    <div class="py-6 text-center text-slate-500">Belum ada jadwal peminjaman fasilitas atau barang aktif.</div>
                @endif
            </div>
        </div>
    </div>
</div>

@once
    <script defer src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
@endonce
<script>
document.addEventListener('DOMContentLoaded', function () {
    const el = document.getElementById('calendar');
    if (!el || typeof FullCalendar === 'undefined') return;
    const cal = new FullCalendar.Calendar(el, {
        locale: 'id',
        initialView: 'dayGridMonth',
        height: 'auto',
        contentHeight: 310,
        fixedWeekCount: false,
        dayMaxEvents: 2,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek'
        },
        events: [
            @foreach($calendarTempat as $c)
            {
                title: @js('Tempat: ' . ($c->ruangan->nama_ruangan ?? $c->nama_kegiatan)),
                start: '{{ $c->tgl_mulai }}',
                end: '{{ \Carbon\Carbon::parse($c->tgl_selesai)->addDay()->format('Y-m-d') }}',
                color: '#4f46e5'
            },
            @endforeach
            @foreach($calendarBarang as $c)
            {
                title: @js('Barang: ' . $c->nama_kegiatan),
                start: '{{ $c->tgl_mulai }}',
                end: '{{ \Carbon\Carbon::parse($c->tgl_selesai)->addDay()->format('Y-m-d') }}',
                color: '#f59e0b'
            },
            @endforeach
        ]
    });
    cal.render();
});
</script>

@props([
    'notifikasi' => null,
    'notifPenting' => null,
])

@php
    $notifDb = auth()->check()
        ? \App\Models\NotifikasiSistem::where('user_id', auth()->id())
            ->latest('id')
            ->limit(15)
            ->get()
        : collect();

    $notifDbBelumDibaca = $notifDb->whereNull('dibaca_pada')->count();

    $daftarDb = $notifDb->map(fn($item) => [
        'db_id'  => $item->id,
        'dibaca' => (bool) $item->dibaca_pada,
        'judul'  => $item->judul,
        'ket'    => $item->ket,
        'level'  => $item->level,
        'ikon'   => $item->ikon,
        'url'    => $item->url,
        'waktu'  => $item->created_at?->locale('id')->diffForHumans(),
    ]);

    $daftarNotif = $daftarDb->concat(collect($notifikasi ?? []))->values();
    $jumlahPenting = (int) ($notifPenting ?? 0) + $notifDbBelumDibaca;
@endphp

<div class="notif" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button type="button" class="bell" @click="open = !open" :aria-expanded="open" aria-haspopup="dialog"
        aria-label="Notifikasi">
        <svg>
            <use href="#i-bell" />
        </svg>
        @if ($jumlahPenting > 0)
            <span class="bell-dot" id="notifBellDot"></span>
        @endif
    </button>

    <div class="notif-pop" x-show="open" x-transition.opacity.duration.150ms x-cloak role="dialog"
        aria-label="Notifikasi">
        <div class="notif-head">
            <strong>Notifikasi</strong>
            <div style="display:flex;align-items:center;gap:8px">
                @if ($notifDbBelumDibaca > 0)
                    <button type="button" class="notif-read-all" id="notifBacaSemua">Tandai dibaca</button>
                @endif
                @if ($jumlahPenting > 0)
                    <span id="notifCountBadge">{{ $jumlahPenting }} perlu perhatian</span>
                @endif
            </div>
        </div>

        <ul class="notif-list">
            @forelse ($daftarNotif as $n)
                @php
                    $tag = !empty($n['url']) ? 'a' : 'div';
                    $isDb = !empty($n['db_id']);
                    $unread = $isDb && empty($n['dibaca']);
                @endphp
                <li>
                    <{{ $tag }}
                        @if (!empty($n['url'])) href="{{ $n['url'] }}" @endif
                        @if ($isDb) data-notif-id="{{ $n['db_id'] }}" @endif
                        class="notif-item {{ $n['level'] ?? '' }} {{ $unread ? 'is-unread' : '' }}">
                        <span class="n-ic">
                            @if (($n['ikon'] ?? '') === 'tugas')
                                <svg>
                                    <use href="#i-list" />
                                </svg>
                            @else
                                <svg viewBox="0 0 24 24">
                                    <path d="M12 3l10 18H2L12 3zM12 10v4M12 17.5v.01" />
                                </svg>
                            @endif
                        </span>
                        <span class="n-teks">
                            <strong>{{ $n['judul'] }}</strong>
                            <small>{{ $n['ket'] ?? '' }}</small>
                            @if (!empty($n['waktu']))
                                <em>{{ $n['waktu'] }}</em>
                            @endif
                        </span>
                    </{{ $tag }}>
                </li>
            @empty
                <li class="notif-kosong">Belum ada notifikasi.</li>
            @endforelse
        </ul>
    </div>
</div>

@once
    @push('scripts')
        <script>
            (function() {
                const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '{{ csrf_token() }}';

                document.addEventListener('click', e => {
                    const item = e.target.closest('.notif-item[data-notif-id]');
                    if (item) {
                        const id = item.dataset.notifId;
                        const url = item.getAttribute('href');
                        if (item.classList.contains('is-unread')) {
                            item.classList.remove('is-unread');
                            fetch('/notifikasi/' + id + '/baca', {
                                method: 'POST',
                                keepalive: true,
                                headers: {
                                    'X-CSRF-TOKEN': token,
                                    'Accept': 'application/json'
                                }
                            }).catch(() => {});
                        }
                        if (url) {
                            e.preventDefault();
                            window.location.href = url;
                        }
                        return;
                    }

                    if (e.target.closest('#notifBacaSemua')) {
                        fetch('{{ route('notifikasi.baca-semua') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json'
                            }
                        }).then(() => {
                            document.querySelectorAll('.notif-item.is-unread').forEach(el => el.classList.remove('is-unread'));
                            document.getElementById('notifBellDot')?.remove();
                            document.getElementById('notifBacaSemua')?.remove();
                            document.getElementById('notifCountBadge')?.remove();
                        }).catch(() => {});
                    }
                });
            })();
        </script>
    @endpush
@endonce

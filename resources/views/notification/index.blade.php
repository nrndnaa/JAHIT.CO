@extends('layouts.app')
@section('title','Notifikasi')
@section('heading','Notifikasi')
@section('content')

<style>
.nt { width:100%; max-width:none; }
.nt-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 22px; }
.nt-head h2 { margin: 2px 0 4px; }
.nt-head p { margin: 0; }
.nt-day { margin: 26px 0 10px; font-size: 12px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #8a857c; }
.nt-list { background: #fff; border: 1px solid #e7e4de; border-radius: 18px; overflow: hidden; }
.nt-item { display: flex; gap: 16px; align-items: flex-start; padding: 16px 22px; text-decoration: none; color: inherit; border-bottom: 1px solid #f1eee8; position: relative; transition: background .15s; }
.nt-item:last-child { border-bottom: 0; }
.nt-item:hover { background: #faf8f4; }
.nt-item.unread { background: #fffaf0; }
.nt-item.unread:hover { background: #fff5e0; }
.nt-ico { flex: 0 0 42px; width: 42px; height: 42px; border-radius: 50%; display: grid; place-items: center; font-size: 18px; font-weight: 700; background: #f1eee8; color: #5b574f; }
.nt-ico.ok   { background: #e4f3e7; color: #1f6b34; }
.nt-ico.bad  { background: #fbe3e1; color: #a12b22; }
.nt-ico.warn { background: #fff1d6; color: #8a5a00; }
.nt-ico.info { background: #e6eefb; color: #25508f; }
.nt-body { flex: 1; min-width: 0; }
.nt-title { display: flex; align-items: center; gap: 8px; font-weight: 500; }
.nt-item.unread .nt-title { font-weight: 700; }
.nt-dot { width: 8px; height: 8px; border-radius: 50%; background: #d64545; flex: 0 0 8px; }
.nt-msg { margin: 3px 0 6px; color: #5b574f; line-height: 1.5; }
.nt-meta { display: flex; gap: 10px; align-items: center; font-size: 12px; color: #8a857c; }
.nt-go { margin-left: auto; align-self: center; color: #b3aea4; font-size: 18px; transition: transform .15s, color .15s; }
.nt-item:hover .nt-go { transform: translateX(3px); color: #1c1c1c; }
.nt-empty { background: #fff; border: 1px dashed #d9d5cc; border-radius: 18px; padding: 56px 24px; text-align: center; color: #8a857c; }
.nt-empty .ring { width: 64px; height: 64px; margin: 0 auto 12px; border-radius: 50%; display: grid; place-items: center; background: #f4f2ee; }
.nt-empty svg { width: 28px; height: 28px; color: #b3aea4; }
.nt-empty h3 { margin: 6px 0 4px; color: #1c1c1c; }
@media (max-width: 640px) {
    .nt-head { flex-direction: column; align-items: flex-start; }
    .nt-item { padding: 14px 16px; gap: 12px; }
    .nt-go { display: none; }
}
</style>

@php
use Illuminate\Support\Carbon;

/** [icon, tone] from the notification title */
$kind = function (string $t) {
    $t = mb_strtolower($t);
    return match (true) {
        str_contains($t, 'ditolak') || str_contains($t, 'dibatal') => ['✕', 'bad'],
        str_contains($t, 'diluluskan') || str_contains($t, 'diterima') || str_contains($t, 'siap')
            || str_contains($t, 'disahkan') || str_contains($t, 'direkodkan') => ['✓', 'ok'],
        str_contains($t, 'bayar') || str_contains($t, 'pos') => ['RM', 'warn'],
        str_contains($t, 'lewat') || str_contains($t, 'jangkaan') => ['⏱', 'warn'],
        str_contains($t, 'tempahan') || str_contains($t, 'permintaan') || str_contains($t, 'kain') || str_contains($t, 'ambil') => ['✦', 'info'],
        default => ['•', ''],
    };
};

$dayLabel = function (Carbon $d) {
    if ($d->isToday()) return 'Hari ini';
    if ($d->isYesterday()) return 'Semalam';
    return $d->locale('ms')->translatedFormat('l, j F Y');
};

$groups = $items->getCollection()->groupBy(fn ($n) => Carbon::parse($n->n_createdAt)->toDateString());
@endphp

<div class="nt">
    <div class="nt-head">
        <div>
            <span class="eyebrow">PEMBERITAHUAN</span>
            <h2>Notifikasi anda</h2>
            <p class="muted">Kemas kini tentang tempahan dan pesanan anda.</p>
        </div>
        @if($items->total() > 0)
            <form method="POST" action="{{ route('notifications.readAll') }}">
                @csrf
                <button class="btn btn-outline btn-sm">✓ Tandakan semua dibaca</button>
            </form>
        @endif
    </div>

    @forelse($groups as $date => $rows)
        <div class="nt-day">{{ $dayLabel(Carbon::parse($date)) }}</div>
        <div class="nt-list">
            @foreach($rows as $n)
                @php [$icon, $tone] = $kind($n->n_title); @endphp
                <a class="nt-item {{ $n->n_isRead ? '' : 'unread' }}" href="{{ route('notifications.open', $n->notification_id) }}">
                    <span class="nt-ico {{ $tone }}">{{ $icon }}</span>
                    <div class="nt-body">
                        <div class="nt-title">
                            {{ $n->n_title }}
                            @unless($n->n_isRead)<span class="nt-dot" title="Belum dibaca"></span>@endunless
                        </div>
                        @if($n->n_message)<p class="nt-msg">{{ $n->n_message }}</p>@endif
                        <div class="nt-meta">
                            <span>{{ Carbon::parse($n->n_createdAt)->format('g:i A') }}</span>
                            <span>·</span>
                            <span>{{ Carbon::parse($n->n_createdAt)->locale('ms')->diffForHumans() }}</span>
                        </div>
                    </div>
                    <span class="nt-go">›</span>
                </a>
            @endforeach
        </div>
    @empty
        <div class="nt-empty">
            <div class="ring">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
            </div>
            <h3>Tiada notifikasi lagi</h3>
            <p>Apabila ada kemas kini tentang tempahan atau pesanan anda, ia akan muncul di sini.</p>
        </div>
    @endforelse

    <div style="margin-top:20px">{{ $items->links() }}</div>
</div>
@endsection

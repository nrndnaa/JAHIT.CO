@extends('layouts.app')
@section('title', 'Butiran pelanggan')
@section('heading', 'Butiran pelanggan')
@section('content')
<div class="cust-page">

@php
$total      = (int) ($bookingCounts->total ?? 0);
$phoneDigits = preg_replace('/[^0-9]/', '', (string) $customer->u_phone);
$waNumber    = $phoneDigits ? (str_starts_with($phoneDigits, '0') ? '60'.substr($phoneDigits, 1) : $phoneDigits) : null;
$latest      = $bookings->first();
$addresses   = $customer->addresses ?? collect();
$smallStats  = [
    ['Jumlah tempahan',  $bookingCounts->total ?? 0,     ''],
    ['Diluluskan',       $bookingCounts->approved ?? 0,  'tone-good'],
    ['Ditolak',          $bookingCounts->rejected ?? 0,  'tone-bad'],
    ['Pesanan berjalan', $orderCounts->ongoing ?? 0,     'tone-info'],
    ['Pesanan selesai',  $orderCounts->completed ?? 0,   'tone-good'],
];
@endphp

<p><a class="back-link" href="{{ route('tailor.customers.index') }}">Kembali ke senarai pelanggan</a></p>

{{-- ============ PROFILE HEADER ============ --}}
<section class="cust-hero">
    <span class="cust-avatar" aria-hidden="true">{{ strtoupper(mb_substr($customer->u_name, 0, 1)) }}</span>

    <div class="cust-id">
        <span class="eyebrow">PROFIL PELANGGAN</span>
        <h2>{{ $customer->u_name }}
            <span class="status {{ $customer->u_isActive ? 'status-completed' : 'status-cancelled' }}">{{ $customer->u_isActive ? 'Aktif' : 'Tidak aktif' }}</span>
        </h2>
        <div class="cust-chips">
            <a href="mailto:{{ $customer->u_email }}">✉ {{ $customer->u_email }}</a>
            @if($customer->u_phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $customer->u_phone) }}">☎ {{ $customer->u_phone }}</a>@endif
            @if($waNumber)<a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener">WhatsApp</a>@endif
        </div>
        <p class="muted">
            Berdaftar {{ \Illuminate\Support\Carbon::parse($customer->u_createdAt)->locale('ms')->translatedFormat('j F Y') }}
            · {{ \Illuminate\Support\Carbon::parse($customer->u_createdAt)->locale('ms')->diffForHumans() }}
        </p>
    </div>

    <div class="cust-actions">
        @if($latest)
            <a class="btn btn-msg" href="{{ route('bookings.messages', $latest->booking_id) }}">Mesej pelanggan</a>
        @endif
        <a class="btn btn-outline" href="{{ route('tailor.customers.edit', $customer->user_id) }}">Kemaskini maklumat</a>
        <form method="POST" action="{{ route('tailor.customers.status', $customer->user_id) }}"
              data-confirm="Anda pasti mahu {{ $customer->u_isActive ? 'menyahaktifkan' : 'mengaktifkan semula' }} akaun ini?">
            @csrf
            <button class="btn {{ $customer->u_isActive ? 'cust-danger' : 'btn-dark' }}" type="submit">
                {{ $customer->u_isActive ? 'Nyahaktifkan akaun' : 'Aktifkan akaun' }}
            </button>
        </form>
    </div>
</section>

@unless($customer->u_isActive)
    <div class="notice">
        <span class="pin"></span>
        <div><b>Akaun ini tidak aktif.</b> Pelanggan tidak boleh log masuk sehingga akaun diaktifkan semula.</div>
    </div>
@endunless

{{-- ============ ACTIVITY SUMMARY ============ --}}
<div class="cust-stats">
    @foreach($smallStats as [$label, $value, $tone])
        <div class="cust-stat {{ $tone }} {{ (int) $value === 0 ? 'is-zero' : '' }}">
            <small>{{ $label }}</small>
            <strong>{{ $value }}</strong>
        </div>
    @endforeach
    <div class="cust-stat cust-money">
        <small>Jumlah dibayar</small>
        <strong>RM{{ number_format((float) $totalSpending, 2) }}</strong>
    </div>
</div>

<div class="cust-grid">

    {{-- ============ HISTORY ============ --}}
    <section class="cust-main">
        <div class="sec-head">
            <div>
                <span class="eyebrow">SEJARAH PELANGGAN</span>
                <h2>Tempahan dan pesanan</h2>
            </div>
            <span class="stitch-line"></span>
        </div>

        @if($bookings->isEmpty())
            <div class="all-clear muted-clear">Pelanggan belum membuat tempahan.</div>
        @else
            <div class="hist-list">
                @foreach($bookings as $b)
                    @php
                    $code = $b->o_orderNumber ?: 'B-'.str_pad((string) $b->booking_id, 4, '0', STR_PAD_LEFT);
                    $hasPrice = $b->o_totalPrice !== null;
                    $pct = ($hasPrice && (float) $b->o_totalPrice > 0)
                        ? min(100, (int) round(((float) $b->o_amountPaid / (float) $b->o_totalPrice) * 100))
                        : 0;
                    @endphp
                    <a class="hist-row" href="{{ route('tailor.bookings.show', $b->booking_id) }}">
                        <div class="hist-main">
                            <span class="ticket-code">{{ $code }}</span>
                            <strong>{{ $b->sr_serviceName }}</strong>
                            <small>{{ \Illuminate\Support\Carbon::parse($b->b_createdAt)->format('d M Y') }}</small>
                        </div>

                        <div class="hist-status">@include('partials.status', ['s' => $b->o_status ?: $b->b_status])</div>

                        <div class="hist-pay">
                            @if($hasPrice)
                                <div class="paybar" title="{{ $pct }}% dibayar"><i style="width: {{ $pct }}%"></i></div>
                                <small>RM{{ number_format((float) $b->o_amountPaid, 2) }} / RM{{ number_format((float) $b->o_totalPrice, 2) }}</small>
                            @else
                                <small class="muted">Belum ada sebut harga</small>
                            @endif
                        </div>

                        <span class="hist-go">Buka →</span>
                    </a>
                @endforeach
            </div>

            @if($bookings->hasPages())
                <div class="cust-pager">
                    @if($bookings->previousPageUrl())<a class="btn btn-outline btn-sm" href="{{ $bookings->previousPageUrl() }}">‹ Sebelum</a>@endif
                    <span class="muted">Halaman {{ $bookings->currentPage() }} / {{ $bookings->lastPage() }}</span>
                    @if($bookings->nextPageUrl())<a class="btn btn-outline btn-sm" href="{{ $bookings->nextPageUrl() }}">Seterusnya ›</a>@endif
                </div>
            @endif
        @endif
    </section>

    {{-- ============ SIDE: ACCOUNT + ADDRESSES ============ --}}
    <aside class="cust-side">
        <div class="cust-card">
            <h3>Maklumat akaun</h3>
            <dl class="cust-dl">
                <div><dt>Nama</dt><dd>{{ $customer->u_name }}</dd></div>
                <div><dt>E-mel</dt><dd>{{ $customer->u_email }}</dd></div>
                <div><dt>Telefon</dt><dd>{{ $customer->u_phone ?: '—' }}</dd></div>
                <div><dt>Status</dt><dd>{{ $customer->u_isActive ? 'Aktif' : 'Tidak aktif' }}</dd></div>
            </dl>
        </div>

        <div class="cust-card">
            <h3>Alamat tersimpan <span class="cust-count">{{ $addresses->count() }}</span></h3>

            @forelse ($addresses as $address)
                <article class="addr {{ $address->ad_isDefault ? 'is-default' : '' }}">
                    <div class="addr-top">
                        <strong>{{ $address->ad_label ?: 'Alamat' }}</strong>
                        @if($address->ad_isDefault)<span class="tag tag-default">Alamat utama</span>@endif
                    </div>
                    <p>{{ $address->ad_recipientName }} · {{ $address->ad_phone }}</p>
                    <p>
                        {{ $address->ad_line1 }}@if($address->ad_line2), {{ $address->ad_line2 }}@endif<br>
                        {{ $address->ad_postcode }} {{ $address->ad_city }}, {{ $address->ad_state }}
                    </p>
                </article>
            @empty
                <p class="muted">Pelanggan belum menyimpan alamat.</p>
            @endforelse
        </div>
    </aside>

</div>
</div>
@endsection

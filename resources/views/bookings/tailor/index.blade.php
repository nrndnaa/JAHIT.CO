@extends('layouts.app')
@section('title','Permintaan pesanan')
@section('heading','Permintaan pesanan')
@section('content')
<div class="page-medium">

<div class="page-head">
    <div>
        <span class="eyebrow">TEMPAHAN</span>
        <h2>Permintaan pesanan</h2>
        <p class="muted">Setiap borang tempahan yang dihantar pelanggan muncul di sini. Semak, mesej pelanggan, kemudian luluskan atau tolak.</p>
    </div>
</div>

<div class="tabs">
    @foreach(['pending' => 'Menunggu', 'approved' => 'Diluluskan', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'all' => 'Semua'] as $key => $label)
        <a href="{{ route('tailor.bookings.index', ['status' => $key]) }}" class="{{ $status === $key ? 'active' : '' }}">
            {{ $label }}<span class="tab-count">{{ $counts[$key] ?? 0 }}</span>
        </a>
    @endforeach
</div>

@if($bookings->isEmpty())
    <div class="empty-state">
        <span>✳</span>
        <h3>Tiada permintaan</h3>
        <p>{{ $status === 'pending' ? 'Tiada permintaan baharu. Semua sudah disemak ✓' : 'Tiada tempahan dalam kategori ini.' }}</p>
    </div>
@else
    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>KOD</th>
                    <th>PELANGGAN</th>
                    <th>SERVIS</th>
                    <th>KUANTITI</th>
                    <th>DIHANTAR</th>
                    <th>STATUS</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @foreach($bookings as $b)
                @php $new = $unread[$b->booking_id] ?? 0; @endphp
                <tr>
                    <td data-label="Kod"><b>B-{{ str_pad($b->booking_id, 4, '0', STR_PAD_LEFT) }}</b></td>
                    <td data-label="Pelanggan">{{ $b->u_name }}</td>
                    <td data-label="Servis">{{ $b->sr_serviceName }}</td>
                    <td data-label="Kuantiti">{{ $b->b_quantity }}</td>
                    <td data-label="Dihantar">{{ \Illuminate\Support\Carbon::parse($b->b_createdAt)->diffForHumans() }}</td>
                    <td data-label="Status">@include('partials.status', ['s' => $b->b_status])</td>
                    <td class="mobile-table-actions">
                        <div class="row-actions">
                            <a class="btn btn-msg btn-sm" href="{{ route('bookings.messages', $b->booking_id) }}">
                                Mesej @if($new)<span class="msg-badge">{{ $new }}</span>@endif
                            </a>
                            <a class="btn btn-dark btn-sm" href="{{ route('tailor.bookings.show', $b->booking_id) }}">
                                {{ $b->b_status === 'pending' ? 'Semak' : 'Buka' }}
                            </a>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    @if($bookings->hasPages())
        <div class="pager">
            @if($bookings->previousPageUrl())<a class="btn btn-outline btn-sm" href="{{ $bookings->previousPageUrl() }}">‹ Sebelum</a>@endif
            <span class="muted">Halaman {{ $bookings->currentPage() }} / {{ $bookings->lastPage() }}</span>
            @if($bookings->nextPageUrl())<a class="btn btn-outline btn-sm" href="{{ $bookings->nextPageUrl() }}">Seterusnya ›</a>@endif
        </div>
    @endif
@endif

</div>
@endsection

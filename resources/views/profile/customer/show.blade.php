@extends('layouts.app')
@section('title','Profil')
@section('heading','Profil')
@section('content')
<div class="page-medium customer-profile-page">


{{-- ============ HEADER ============ --}}
<div class="shop-hero">
    <span class="avatar large">{{ strtoupper(substr($user->u_name, 0, 1)) }}</span>
    <div>
        <span class="eyebrow">PELANGGAN</span>
        <h2>{{ $user->u_name }}</h2>
        <p class="muted">Ahli sejak {{ $since->locale('ms')->translatedFormat('j F Y') }}</p>
    </div>
    <a class="btn btn-dark" href="{{ route('profile.edit') }}" style="margin-left:auto">Kemaskini <span>→</span></a>
</div>

{{-- ============ STATS ============ --}}
<div class="stat-grid">
    <div class="stat-card"><span>Jumlah tempahan</span><strong>{{ $stats['bookings'] }}</strong><small>Semua permintaan</small></div>
    <div class="stat-card"><span>Pesanan aktif</span><strong>{{ $stats['active'] }}</strong><small>Sedang berjalan</small></div>
    <div class="stat-card"><span>Pesanan selesai</span><strong>{{ $stats['completed'] }}</strong><small>Telah diterima</small></div>
</div>

{{-- ============ DETAILS ============ --}}
<div class="detail-card account-details-card">
    <div class="account-details-heading">
        <span class="eyebrow">PROFIL PERIBADI</span>
        <h4>Maklumat akaun</h4>
    </div>
    <dl>
        <div><dt>Nama</dt><dd>{{ $user->u_name }}</dd></div>
        <div><dt>E-mel</dt><dd>{{ $user->u_email }}</dd></div>
        <div><dt>Telefon</dt><dd>{{ $user->u_phone }}</dd></div>
    </dl>
</div>

{{-- ============ ADDRESSES ============ --}}
<div class="section-head">
    <div>
        <span class="eyebrow">ALAMAT</span>
        <h2>Alamat tersimpan</h2>
    </div>
    <a class="text-link" href="{{ route('profile.edit') }}">Urus alamat →</a>
</div>

@if($addresses->isEmpty())
    <div class="empty-state compact">Belum ada alamat. Tambah alamat untuk pilihan penghantaran pesanan siap.</div>
@else
    <div class="address-list">
        @foreach($addresses as $a)
            @include('profile.customer.address-card', ['a' => $a, 'actions' => false])
        @endforeach
    </div>
@endif

</div>
@endsection

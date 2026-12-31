@extends('layouts.app')
@section('title', 'Urus pelanggan')
@section('heading', 'Urus pelanggan')
@section('content')
<div class="finance-wrap">
    <div class="finance-intro">
        <div>
            <span class="eyebrow">PENGURUSAN ATELIER</span>
            <h2>Senarai pelanggan</h2>
            <p class="muted">Lihat maklumat akaun dan aktiviti tempahan pelanggan berdaftar.</p>
        </div>
        <span class="pill"><span class="dot"></span>{{ number_format($customers->total()) }} pelanggan</span>
    </div>

    <form method="GET" action="{{ route('tailor.customers.index') }}" class="customer-search">
        <label for="customer-search">Cari pelanggan</label>
        <div>
            <input id="customer-search" type="search" name="q" value="{{ $search }}" placeholder="Nama, e-mel atau nombor telefon">
            <button class="btn btn-dark" type="submit">Cari</button>
            @if ($search !== '')<a class="btn btn-quiet" href="{{ route('tailor.customers.index') }}">Kosongkan</a>@endif
        </div>
    </form>

    <div class="finance-table-wrap customer-list">
        <table class="finance-table">
            <thead><tr><th>Nama pelanggan</th><th>E-mel</th><th>Nombor telefon</th><th>Tempahan</th><th>Status akaun</th><th>Tarikh daftar</th><th></th></tr></thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr>
                        <td class="customer-list-name"><a class="customer-name" href="{{ route('tailor.customers.show', $customer->user_id) }}"><strong>{{ $customer->u_name }}</strong></a></td>
                        <td data-label="E-mel">{{ $customer->u_email }}</td>
                        <td data-label="Telefon">{{ $customer->u_phone ?: '—' }}</td>
                        <td data-label="Tempahan">{{ $customer->bookings_count }}</td>
                        <td data-label="Status akaun"><span class="finance-status {{ $customer->u_isActive ? 'confirmed' : 'rejected' }}">{{ $customer->u_isActive ? 'Aktif' : 'Tidak aktif' }}</span></td>
                        <td data-label="Tarikh daftar">{{ $customer->u_createdAt ? \Illuminate\Support\Carbon::parse($customer->u_createdAt)->format('d M Y') : '—' }}</td>
                        <td class="customer-list-action"><a class="text-link" href="{{ route('tailor.customers.show', $customer->user_id) }}" aria-label="Lihat profil {{ $customer->u_name }}">Lihat profil →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="finance-empty">{{ $search !== '' ? 'Tiada pelanggan sepadan dengan carian ini.' : 'Belum ada pelanggan berdaftar.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $customers->links() }}
</div>
<style>
    .customer-search { display: grid; gap: 8px; margin: 22px 0; }
    .customer-search label { font-size: 13px; font-weight: 600; }
    .customer-search > div { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .customer-search input { flex: 1 1 280px; min-width: 0; padding: 12px 14px; border: 1px solid var(--line); border-radius: 10px; background: #fff; font: inherit; }
    @media (max-width: 600px) { .customer-search > div .btn { flex: 1; } }
</style>
@endsection

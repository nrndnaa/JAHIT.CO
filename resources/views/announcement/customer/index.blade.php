@extends('layouts.app')
@section('title','Pengumuman')
@section('heading','Pengumuman')
@section('content')
<div class="page-medium announcement-page">

{{-- ============ HEADER ============ --}}
<section class="board-hero">
    <div>
        <span class="eyebrow">PAPAN NOTIS</span>
        <h2>Pengumuman terkini</h2>
        <p class="muted">Berita, cuti dan maklumat penting daripada tukang jahit.</p>
    </div>
    <div class="board-count">
        <b>{{ $announcements->count() }}</b>
        <small>pengumuman</small>
    </div>
</section>

@if($announcements->isEmpty())

    <div class="empty-state">
        <span>◉</span>
        <h3>Tiada pengumuman</h3>
        <p>Pengumuman daripada tukang jahit akan dipaparkan di sini.</p>
    </div>

@else

    @foreach($announcements->groupBy(fn ($a) => $a->date->format('Y-m')) as $items)

        <div class="month-label">
            <span>{{ $items->first()->date->copy()->locale('ms')->translatedFormat('F Y') }}</span>
        </div>

        <ol class="timeline">
            @foreach($items as $a)
                @php $long = mb_strlen($a->a_details) > 220; @endphp

                <li class="tl-item {{ $a->isNew ? 'is-new' : '' }}">
                    <div class="tl-date" aria-hidden="true">
                        <b>{{ $a->date->format('d') }}</b>
                        <span>{{ $a->date->copy()->locale('ms')->translatedFormat('M') }}</span>
                    </div>

                    <article class="tl-card">
                        <header class="tl-head">
                            <h3>{{ $a->a_title }}</h3>
                            @if($a->isNew)<span class="tag tag-default">Baharu</span>@endif
                        </header>

                        @if($long)
                            <details class="tl-more">
                                <summary>
                                    <span class="tl-excerpt announce-body">{{ \Illuminate\Support\Str::limit($a->a_details, 220) }}</span>
                                    <span class="more-link when-closed">Baca selanjutnya ↓</span>
                                    <span class="more-link when-open">Tutup ↑</span>
                                </summary>
                                <p class="announce-body">{{ $a->a_details }}</p>
                            </details>
                        @else
                            <p class="announce-body">{{ $a->a_details }}</p>
                        @endif

                        <footer class="tl-foot">
                            <small>{{ $a->date->copy()->locale('ms')->translatedFormat('l, j F Y') }} · {{ $a->date->diffForHumans() }}</small>
                        </footer>
                    </article>
                </li>
            @endforeach
        </ol>

    @endforeach

@endif

</div>
@endsection

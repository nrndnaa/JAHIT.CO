@extends('layouts.app')
@section('title','Mesej')
@section('heading','Mesej')
@section('content')
<div class="page-narrow">

@php
$code    = $booking->o_orderNumber ?: 'B-'.str_pad($booking->booking_id, 4, '0', STR_PAD_LEFT);
$backUrl = $isTailor ? route('tailor.bookings.show', $booking->booking_id) : route('bookings.show', $booking->booking_id);
@endphp

<p><a class="back-link" href="{{ $backUrl }}">Kembali ke butiran tempahan</a></p>

<div class="chat-card">
    <div class="chat-head">
        <div>
            <span class="eyebrow">{{ $code }}</span>
            <strong>{{ $isTailor ? $booking->customer_name : $shopName }}</strong>
            <small>{{ $booking->sr_serviceName }}</small>
        </div>
        @include('partials.status', ['s' => $booking->o_status ?: $booking->b_status])
    </div>

    <div class="chat-thread" id="thread">
        @forelse($messages as $m)
            @php $mine = (int) $m->sender_id === (int) auth()->id(); @endphp
            <div class="bubble-row {{ $mine ? 'mine' : '' }}">
                <div class="bubble">
                    @unless($mine)<b class="bubble-name">{{ $m->u_name }}</b>@endunless
                    @if($m->msg_attachment)
                        <a href="{{ asset('storage/'.$m->msg_attachment) }}" target="_blank" rel="noopener">
                            <img class="bubble-img" src="{{ asset('storage/'.$m->msg_attachment) }}" alt="Lampiran">
                        </a>
                    @endif
                    @if($m->msg_content)<p>{{ $m->msg_content }}</p>@endif
                    <small>{{ $m->time->format('d M, g:i A') }}@if($mine && $m->msg_readAt) · Dibaca @endif</small>
                </div>
            </div>
        @empty
            <div class="chat-empty">
                Belum ada mesej.<br>
                {{ $isTailor ? 'Tanya pelanggan tentang rekaan, kain atau ukuran sebelum memberi sebut harga.' : 'Tanya tukang jahit tentang rekaan, harga atau tempoh siap.' }}
            </div>
        @endforelse
    </div>

    @if($closed)
        <div class="chat-closed">Perbualan ini sudah ditutup kerana tempahan {{ in_array($booking->b_status, ['rejected','cancelled']) ? 'ditolak atau dibatalkan' : 'telah selesai' }}.</div>
    @else
        <form method="POST" action="{{ route('bookings.messages.send', $booking->booking_id) }}" enctype="multipart/form-data" class="chat-form">
            @csrf
            <textarea name="content" rows="2" maxlength="2000" placeholder="Tulis mesej…">{{ old('content', request('topic') === 'measurement' ? 'Saya ingin membetulkan ukuran berikut: ' : '') }}</textarea>
            @if($errors->any())<span class="field-error">{{ $errors->first() }}</span>@endif
            <div class="chat-form-row">
                <input type="file" name="attachment" accept="image/*">
                <button class="btn btn-dark">Hantar <span>→</span></button>
            </div>
        </form>
    @endif
</div>

</div>
<script>var t = document.getElementById('thread'); if (t) { t.scrollTop = t.scrollHeight; }</script>
@endsection

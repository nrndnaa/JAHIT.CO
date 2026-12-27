@php
$labels = [
    'pending' => 'Menunggu semakan', 'approved' => 'Diluluskan', 'rejected' => 'Ditolak',
    'awaiting_fabric_choice' => 'Pilih kain', 'awaiting_fabric' => 'Menunggu kain',
    'fabric_received' => 'Kain diterima', 'in_progress' => 'Dalam jahitan',
    'finished' => 'Siap', 'awaiting_collection' => 'Menunggu pengambilan',
    'completed' => 'Selesai', 'cancelled' => 'Dibatalkan',
];
@endphp
<span class="status status-{{ $s }}">{{ $labels[$s] ?? str_replace('_', ' ', $s) }}</span>

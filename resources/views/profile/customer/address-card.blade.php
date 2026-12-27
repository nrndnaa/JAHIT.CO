<div class="address-card {{ $a->ad_isDefault ? 'is-default' : '' }}">
    <div class="address-body">
        <div class="address-top">
            <strong>{{ $a->ad_recipientName }}</strong>
            <span class="muted">{{ $a->ad_phone }}</span>
            @if($a->ad_label)<span class="tag">{{ $a->ad_label }}</span>@endif
            @if($a->ad_isDefault)<span class="tag tag-default">Lalai</span>@endif
        </div>
        <p>
            {{ $a->ad_line1 }}@if($a->ad_line2), {{ $a->ad_line2 }}@endif<br>
            {{ $a->ad_postcode }} {{ $a->ad_city }}, {{ $a->ad_state }}
        </p>
    </div>

    @if($actions)
        <div class="address-actions">
            <a class="btn btn-outline btn-sm" href="{{ route('profile.address.edit', $a->address_id) }}">Ubah</a>

            @unless($a->ad_isDefault)
                <form method="POST" action="{{ route('profile.address.default', $a->address_id) }}">
                    @csrf
                    <button class="btn btn-outline btn-sm">Jadikan lalai</button>
                </form>
            @endunless

            <form method="POST" action="{{ route('profile.address.destroy', $a->address_id) }}" data-confirm="Padam alamat ini?">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-danger-text">Padam</button>
            </form>
        </div>
    @endif
</div>

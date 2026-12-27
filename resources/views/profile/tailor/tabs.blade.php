<div class="tabs">
    <a href="{{ route('profile.show') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}">Akaun saya</a>
    <a href="{{ route('shop.show') }}" class="{{ request()->routeIs('shop.*') ? 'active' : '' }}">Kedai &amp; tukang jahit</a>
</div>

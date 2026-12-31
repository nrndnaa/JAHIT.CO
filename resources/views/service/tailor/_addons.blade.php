<details class="panel add-service" {{ $errors->any() ? 'open' : '' }}>
    <summary class="btn btn-dark">＋ Tambah add-on</summary>

    <form method="POST" action="{{ route('tailor.addons.store') }}">
        @csrf
        <label>Nama add-on
            <input name="name" value="{{ old('name') }}" placeholder="cth: Scallop, Lengan belon" required>
            @error('name')<span class="field-error">{{ $message }}</span>@enderror
        </label>

        <div class="form-row">
            <label>Harga (RM)
                <input type="number" step="0.01" min="0" name="price" value="{{ old('price') }}" placeholder="Kosong = ikut rekaan">
                @error('price')<span class="field-error">{{ $message }}</span>@enderror
            </label>
            <label>Jenis harga
                <select name="per_piece">
                    <option value="1" @selected(old('per_piece', '1') === '1')>Setiap helai (harga × kuantiti)</option>
                    <option value="0" @selected(old('per_piece') === '0')>Sekali sahaja (harga tetap)</option>
                </select>
                @error('per_piece')<span class="field-error">{{ $message }}</span>@enderror
            </label>
        </div>

        <button class="btn btn-dark">Simpan add-on</button>
    </form>
</details>

@if($addons->isEmpty())
    <div class="empty-state">
        <span>✳</span>
        <h3>Belum ada add-on</h3>
        <p>Tambah add-on seperti scallop atau lengan belon supaya pelanggan boleh memilihnya semasa menempah.</p>
    </div>
@else
    <div class="table-card">
        <table>
            <thead>
                <tr>
                    <th>ADD-ON</th>
                    <th>HARGA</th>
                    <th>JENIS</th>
                    <th>STATUS</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @foreach($addons as $a)
                <tr class="{{ $a->ao_isActive ? '' : 'row-muted' }}">
                    <td data-label="Add-on"><b>{{ $a->ao_name }}</b></td>
                    <td data-label="Harga">{{ $a->ao_price !== null ? 'RM'.number_format($a->ao_price, 2) : 'Ikut rekaan' }}</td>
                    <td data-label="Jenis">{{ $a->ao_price === null ? '—' : ($a->ao_perPiece ? 'Setiap helai' : 'Sekali sahaja') }}</td>
                    <td data-label="Status">
                        <span class="status {{ $a->ao_isActive ? 'status-completed' : 'status-cancelled' }}">
                            {{ $a->ao_isActive ? 'Aktif' : 'Tidak aktif' }}
                        </span>
                    </td>
                    <td class="mobile-table-actions">
                        <div class="row-actions">
                            <button type="button" class="btn btn-outline btn-sm" data-edit="addon-edit-{{ $a->addon_id }}">Ubah</button>
                            <form method="POST" action="{{ route('tailor.addons.toggle', $a->addon_id) }}"
                                  @if($a->ao_isActive) data-confirm="Nyahaktifkan add-on ini untuk tempahan baharu?" @endif>
                                @csrf
                                <button class="btn btn-sm {{ $a->ao_isActive ? 'btn-danger-text' : 'btn-outline' }}">
                                    {{ $a->ao_isActive ? 'Nyahaktif' : 'Aktifkan' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('tailor.addons.destroy', $a->addon_id) }}"
                                  data-confirm="Padam add-on ini? Tempahan lama tidak terjejas.">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-danger-text">Padam</button>
                            </form>
                        </div>
                    </td>
                </tr>

                <tr id="addon-edit-{{ $a->addon_id }}" class="edit-row" hidden>
                    <td colspan="5">
                        <form method="POST" action="{{ route('tailor.addons.update', $a->addon_id) }}">
                            @csrf @method('PUT')
                            <div class="form-row">
                                <label>Nama add-on
                                    <input name="name" value="{{ $a->ao_name }}" required>
                                </label>
                                <label>Harga (RM)
                                    <input type="number" step="0.01" min="0" name="price" value="{{ $a->ao_price }}" placeholder="Kosong = ikut rekaan">
                                </label>
                                <label>Jenis harga
                                    <select name="per_piece">
                                        <option value="1" @selected($a->ao_perPiece)>Setiap helai</option>
                                        <option value="0" @selected(!$a->ao_perPiece)>Sekali sahaja</option>
                                    </select>
                                </label>
                            </div>
                            <div class="row-actions" style="justify-content:flex-start">
                                <button class="btn btn-dark btn-sm">Simpan</button>
                                <button type="button" class="btn btn-outline btn-sm" data-edit="addon-edit-{{ $a->addon_id }}">Batal</button>
                            </div>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <script>
    document.querySelectorAll('[data-edit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var row = document.getElementById(btn.dataset.edit);
            row.hidden = !row.hidden;
        });
    });
    </script>
@endif

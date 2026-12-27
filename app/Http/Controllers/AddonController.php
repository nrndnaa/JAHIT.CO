<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Tailor manages the add-on catalogue (addons table), shown as the "Add-on" tab
 * on Katalog Servis. Bookings keep their own copy in booking_addons, so editing
 * or deleting an add-on never changes old bookings.
 */
class AddonController extends Controller
{
    private function onlyTailor(): void
    {
        abort_unless(Auth::user()->u_role === 'tailor', 403, 'Akses tukang jahit sahaja.');
    }

    private function rules(): array
    {
        return [
            'name'      => ['required', 'string', 'max:120'],
            'price'     => ['nullable', 'numeric', 'min:0', 'max:99999.99'],  // empty = ikut rekaan
            'per_piece' => ['required', 'in:0,1'],
        ];
    }

    private function messages(): array
    {
        return [
            'name.required'      => 'Sila masukkan nama tambahan.',
            'price.numeric'      => 'Harga mesti nombor.',
            'per_piece.required' => 'Sila pilih jenis harga.',
        ];
    }

    private function payload(array $d): array
    {
        return [
            'ao_name'     => trim($d['name']),
            'ao_price'    => ($d['price'] ?? '') === '' ? null : $d['price'],
            'ao_perPiece' => (int) $d['per_piece'],
        ];
    }

    private function find(int $id)
    {
        $addon = DB::table('addons')->where('addon_id', $id)->first();
        abort_if(!$addon, 404);

        return $addon;
    }

    private function back(string $message)
    {
        return redirect()->route('tailor.services.index', ['tab' => 'addon'])->with('success', $message);
    }

    /* ------------------------------------------------------------------ */

    public function store(Request $request)
    {
        $this->onlyTailor();

        $data = $request->validate($this->rules(), $this->messages());

        DB::table('addons')->insert($this->payload($data) + ['ao_isActive' => 1]);

        return $this->back('Tambahan ditambah.');
    }

    public function update(Request $request, int $id)
    {
        $this->onlyTailor();

        $this->find($id);
        $data = $request->validate($this->rules(), $this->messages());

        DB::table('addons')->where('addon_id', $id)->update($this->payload($data));

        return $this->back('Tambahan dikemas kini.');
    }

    public function toggle(int $id)
    {
        $this->onlyTailor();

        $addon = $this->find($id);
        $new   = $addon->ao_isActive ? 0 : 1;

        DB::table('addons')->where('addon_id', $id)->update(['ao_isActive' => $new]);

        return $this->back(
            $new ? 'Tambahan diaktifkan dan kini dipaparkan kepada pelanggan.'
                : 'Tambahan dinyahaktifkan. Pelanggan tidak lagi dapat memilihnya.'
        );
    }

    public function destroy(int $id)
    {
        $this->onlyTailor();

        $this->find($id);
        DB::table('addons')->where('addon_id', $id)->delete();

        return $this->back('Tambahan dipadam.');
    }
}

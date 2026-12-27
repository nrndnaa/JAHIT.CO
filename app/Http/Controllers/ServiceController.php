<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Tailor manages the services shown to customers (services table).
 * Services are never deleted because bookings reference them: deactivate instead.
 * The Katalog Servis page also lists the add-on catalogue (managed by AddonController).
 */
class ServiceController extends Controller
{
    private function onlyTailor(): void
    {
        abort_unless(Auth::user()->u_role === 'tailor', 403, 'Akses tukang jahit sahaja.');
    }

    private function rules(?int $ignoreId = null): array
    {
        $existingPhotoCount = $ignoreId === null ? 0 : (int) DB::table('services')
            ->where('service_id', $ignoreId)->whereNotNull('sr_referencePhoto')->exists();
        if ($ignoreId !== null) {
            $existingPhotoCount += DB::table('service_portfolio_photos')->where('service_id', $ignoreId)->count();
        }
        $photoRules = $ignoreId === null || $existingPhotoCount === 0
            ? ['required', 'array', 'min:1', 'max:10']
            : ['nullable', 'array', 'max:'.max(0, 10 - $existingPhotoCount)];

        return [
            'name'        => [
                'required',
                'string',
                'max:120',
                Rule::unique('services', 'sr_serviceName')->ignore($ignoreId, 'service_id')
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'portfolio_photos' => $photoRules,
            'portfolio_photos.*' => ['mimes:jpg,jpeg,png,gif,bmp,webp,avif', 'max:4096'],
            'duration'    => ['nullable', 'integer', 'min:1', 'max:365'],
            'start_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
        ];
    }

    private function messages(): array
    {
        return [
            'name.required'    => 'Sila masukkan nama servis.',
            'name.unique'      => 'Servis dengan nama ini sudah wujud.',
            'portfolio_photos.required' => 'Sila pilih sekurang-kurangnya satu gambar portfolio.',
            'portfolio_photos.min' => 'Sila pilih sekurang-kurangnya satu gambar portfolio.',
            'portfolio_photos.max' => 'Portfolio boleh mengandungi maksimum 10 gambar sahaja.',
            'portfolio_photos.*.mimes' => 'Gambar portfolio mestilah JPG, PNG, GIF, BMP, WebP atau AVIF.',
            'portfolio_photos.*.max' => 'Setiap gambar portfolio maksimum 4MB.',
            'duration.integer' => 'Tempoh mesti nombor (bilangan hari).',
            'duration.max'     => 'Tempoh maksimum 365 hari.',
            'start_price.numeric' => 'Harga mesti nombor.',
        ];
    }

    private function payload(array $d, ?string $referencePhoto = null): array
    {
        return [
            'sr_serviceName' => trim($d['name']),
            'sr_description' => $d['description'] ?? null,
            'sr_referencePhoto' => $referencePhoto,
            'sr_duration'    => $d['duration'] ?? null,
            'sr_startPrice'  => $d['start_price'] ?? null,
        ];
    }

    private function find(int $id)
    {
        $service = DB::table('services')->where('service_id', $id)->first();
        abort_if(!$service, 404);

        return $service;
    }

    /* ------------------------------------------------------------------ */

    public function index()
    {
        $this->onlyTailor();

        // count bookings with a subquery (no GROUP BY, so it works with MySQL strict mode)
        $services = DB::table('services as s')
            ->select('s.*')
            ->selectSub(function ($q) {
                $q->from('bookings as b')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('b.service_id', 's.service_id');
            }, 'bookings_count')
            ->orderByDesc('s.sr_isActive')
            ->orderBy('s.sr_serviceName')
            ->get();

        $extraPhotos = DB::table('service_portfolio_photos')
            ->whereIn('service_id', $services->pluck('service_id'))
            ->orderBy('sort_order')
            ->get()
            ->groupBy('service_id');
        $services->each(function ($service) use ($extraPhotos) {
            $service->portfolioPhotos = collect([$service->sr_referencePhoto])
                ->merge(($extraPhotos[$service->service_id] ?? collect())->pluck('photo_path'))
                ->filter()->values();
        });

        // add-on catalogue (the "Add-on" tab)
        $addons = DB::table('addons')
            ->orderByDesc('ao_isActive')
            ->orderBy('ao_name')
            ->get();

        return view('service.tailor.index', compact('services', 'addons'));
    }

    public function store(Request $request)
    {
        $this->onlyTailor();

        $data = $request->validate($this->rules(), $this->messages());
        $photos = array_values($request->file('portfolio_photos', []));
        $photoPath = array_shift($photos)->store('service-references', 'public');

        $serviceId = DB::table('services')->insertGetId($this->payload($data, $photoPath) + ['sr_isActive' => 1], 'service_id');
        $this->storePortfolioPhotos($photos, $serviceId);

        return redirect()->route('tailor.services.index')->with('success', 'Servis ditambah.');
    }

    public function edit(int $id)
    {
        $this->onlyTailor();

        $service = $this->find($id);
        $portfolioPhotos = collect([$service->sr_referencePhoto])
            ->merge(DB::table('service_portfolio_photos')->where('service_id', $id)->orderBy('sort_order')->pluck('photo_path'))
            ->filter()->values();

        return view('service.tailor.edit', compact('service', 'portfolioPhotos'));
    }

    public function update(Request $request, int $id)
    {
        $this->onlyTailor();

        $service = $this->find($id);
        $data = $request->validate($this->rules($id), $this->messages());
        $photoPath = $service->sr_referencePhoto;
        $photos = array_values($request->file('portfolio_photos', []));
        if (!$photoPath && $photos) {
            $photoPath = array_shift($photos)->store('service-references', 'public');
        }

        DB::table('services')->where('service_id', $id)->update($this->payload($data, $photoPath));
        $this->storePortfolioPhotos($photos, $id);

        return redirect()->route('tailor.services.index')->with('success', 'Servis dikemas kini.');
    }

    private function storePortfolioPhotos(array $photos, int $serviceId): void
    {
        $existing = DB::table('service_portfolio_photos')->where('service_id', $serviceId)->count();
        foreach ($photos as $index => $file) {
            $path = $file->store('service-references', 'public');
            DB::table('service_portfolio_photos')->insert([
                'service_id' => $serviceId,
                'photo_path' => $path,
                'sort_order' => $existing + $index,
            ]);
        }
    }

    public function toggle(int $id)
    {
        $this->onlyTailor();

        $service = $this->find($id);
        $new     = $service->sr_isActive ? 0 : 1;

        DB::table('services')->where('service_id', $id)->update(['sr_isActive' => $new]);

        return redirect()->route('tailor.services.index')->with(
            'success',
            $new ? 'Servis diaktifkan dan kini dipaparkan kepada pelanggan.'
                : 'Servis dinyahaktifkan. Pelanggan tidak lagi dapat memilihnya.'
        );
    }
}

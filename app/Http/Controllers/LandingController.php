<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class LandingController extends Controller
{
    public function index()
    {
        $portfolioServices = DB::table('services')
            ->where('sr_isActive', 1)
            ->whereNotNull('sr_referencePhoto')
            ->orderBy('sr_serviceName')
            ->limit(5)
            ->get(['service_id', 'sr_serviceName', 'sr_referencePhoto', 'sr_startPrice']);

        $extraPhotos = DB::table('service_portfolio_photos')
            ->whereIn('service_id', $portfolioServices->pluck('service_id'))
            ->orderBy('sort_order')->get()->groupBy('service_id');
        $portfolioServices->each(function ($service) use ($extraPhotos) {
            $service->portfolioPhotos = collect([$service->sr_referencePhoto])
                ->merge(($extraPhotos[$service->service_id] ?? collect())->pluck('photo_path'))
                ->filter()->take(10)->values();
        });
        $remaining = 5;
        $portfolioServices = $portfolioServices->map(function ($service) use (&$remaining) {
            $service->portfolioPhotos = $service->portfolioPhotos->take($remaining);
            $remaining -= $service->portfolioPhotos->count();
            return $service;
        })->filter(fn ($service) => $service->portfolioPhotos->isNotEmpty());

        $shop = DB::table('shop_profile')->where('shop_id', 1)->first();

        return view('welcome', compact('portfolioServices', 'shop'));
    }
}

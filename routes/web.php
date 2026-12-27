<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SlotController;
use App\Http\Controllers\AddonController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\MeasurementController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\CustomerManagementController;
use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('home');

Route::middleware('guest')->group(function () {
    Route::view('/lupa-kata-laluan', 'auth.forgot-password')->name('password.forgot');
    Route::get('/login',   [AuthController::class, 'showLogin'])->name('login.show');
    Route::post('/login',  [AuthController::class, 'login'])->name('login');
    Route::get('/daftar',  [AuthController::class, 'showRegister'])->name('register.show');
    Route::post('/daftar', [AuthController::class, 'register'])->name('register');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Signed calendar subscription: calendar apps cannot use the tailor's web session.
Route::get('/tailor/slot-tempahan/feed/{user}', [SlotController::class, 'appointmentsFeed'])
    ->whereNumber('user')->middleware('signed')->name('tailor.appointments.feed');

Route::middleware('auth')->group(function () {
    // placeholders until these pages are built
    $soon = fn() => redirect()->route('dashboard')->with('error', 'Halaman ini belum tersedia.');


    /* ---------- notifications (both roles) ---------- */
    Route::get('/notifikasi',             [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifikasi/{id}/buka',   [NotificationController::class, 'open'])->whereNumber('id')->name('notifications.open');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    /* ---------- customer orders: Jejak pesanan ---------- */
    Route::get('/jejak-pesanan',      [OrderController::class, 'index'])->name('tracking.index');
    Route::get('/jejak-pesanan/{id}', [OrderController::class, 'show'])->whereNumber('id')->name('tracking.show');
    Route::get('/jejak-pesanan/{orderId}/ukuran', [MeasurementController::class, 'customerShow'])->whereNumber('orderId')->name('tracking.measurements');

    /* ---------- announcements (tailor manages; customers see them on the dashboard) ---------- */
    Route::get('/pengumuman',               [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('/pengumuman',              [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::get('/pengumuman/{id}/edit',     [AnnouncementController::class, 'edit'])->whereNumber('id')->name('announcements.edit');
    Route::put('/pengumuman/{id}',          [AnnouncementController::class, 'update'])->whereNumber('id')->name('announcements.update');
    Route::post('/pengumuman/{id}/toggle',  [AnnouncementController::class, 'toggle'])->whereNumber('id')->name('announcements.toggle');
    Route::delete('/pengumuman/{id}',       [AnnouncementController::class, 'destroy'])->whereNumber('id')->name('announcements.destroy');

    /* ---------- profile (both roles) ---------- */
    Route::prefix('profil')->name('profile.')->group(function () {
        Route::get('/lihat',        [ProfileController::class, 'show'])->name('show');
        Route::get('/',             [ProfileController::class, 'edit'])->name('edit');
        Route::put('/kedai',        [ProfileController::class, 'updateShop'])->name('shop');       // tailor only
        Route::put('/akaun',        [ProfileController::class, 'updateAccount'])->name('account');
        Route::put('/kata-laluan',  [ProfileController::class, 'updatePassword'])->name('password');

        // customer address book
        Route::get('/alamat/baru',        [ProfileController::class, 'addressCreate'])->name('address.create');
        Route::post('/alamat',            [ProfileController::class, 'addressStore'])->name('address.store');
        Route::get('/alamat/{id}/edit',   [ProfileController::class, 'addressEdit'])->whereNumber('id')->name('address.edit');
        Route::put('/alamat/{id}',        [ProfileController::class, 'addressUpdate'])->whereNumber('id')->name('address.update');
        Route::delete('/alamat/{id}',     [ProfileController::class, 'addressDestroy'])->whereNumber('id')->name('address.destroy');
        Route::post('/alamat/{id}/lalai', [ProfileController::class, 'addressDefault'])->whereNumber('id')->name('address.default');
    });

    /* ---------- customer bookings ---------- */
    Route::get('/tempahan',             [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/tempahan/baru',        [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/tempahan',            [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/tempahan/{id}',        [BookingController::class, 'show'])->whereNumber('id')->name('bookings.show');
    Route::post('/tempahan/{id}/batal', [BookingController::class, 'cancel'])->whereNumber('id')->name('bookings.cancel');

    /* ---------- Pilihan Kain (customer) ---------- */
    Route::get('/pesanan/{id}/pilihan-kain',  [SlotController::class, 'fabricCreate'])->whereNumber('id')->name('fabric.create');
    Route::post('/pesanan/{id}/pilihan-kain', [SlotController::class, 'fabricStore'])->whereNumber('id')->name('fabric.store');

    /* ---------- Bayaran (customer) ---------- */
    Route::get('/pesanan/{id}/bayaran',  [PaymentController::class, 'create'])->whereNumber('id')->name('pay.create');
    Route::post('/pesanan/{id}/bayaran', [PaymentController::class, 'store'])->whereNumber('id')->name('pay.store');

    // measurements (Ukuran)
    Route::get('/ukuran',            [MeasurementController::class, 'index'])->name('measurements.index');
    Route::get('/ukuran/{orderId}',  [MeasurementController::class, 'edit'])->whereNumber('orderId')->name('measurements.edit');
    Route::put('/ukuran/{orderId}',  [MeasurementController::class, 'update'])->whereNumber('orderId')->name('measurements.update');

    /* ---------- Cara ambil order + Sahkan penerimaan (customer) ---------- */
    Route::get('/pesanan/{id}/ambil-order',        [OrderController::class, 'create'])->whereNumber('id')->name('collection.create');
    Route::post('/pesanan/{id}/ambil-order',       [OrderController::class, 'store'])->whereNumber('id')->name('collection.store');
    Route::post('/pesanan/{id}/sahkan-penerimaan', [OrderController::class, 'confirm'])->whereNumber('id')->name('collection.confirm');

    /* ---------- chat per booking (customer: own bookings only; tailor: all) ---------- */
    Route::get('/tempahan/{id}/mesej',  [MessageController::class, 'show'])->whereNumber('id')->name('bookings.messages');
    Route::post('/tempahan/{id}/mesej', [MessageController::class, 'send'])->whereNumber('id')->name('bookings.messages.send');

    /* ---------- add-ons (tailor) ---------- */
    Route::post('/katalog/tambahan',               [AddonController::class, 'store'])->name('tailor.addons.store');
    Route::put('/katalog/tambahan/{id}',           [AddonController::class, 'update'])->whereNumber('id')->name('tailor.addons.update');
    Route::post('/katalog/tambahan/{id}/toggle',   [AddonController::class, 'toggle'])->whereNumber('id')->name('tailor.addons.toggle');
    Route::delete('/katalog/tambahan/{id}',        [AddonController::class, 'destroy'])->whereNumber('id')->name('tailor.addons.destroy');

    /* ---------- tailor ---------- */
    Route::prefix('tailor')->name('tailor.')->group(function () use ($soon) {
        Route::get('/pelanggan', [CustomerManagementController::class, 'index'])->name('customers.index');
        Route::get('/pelanggan/{customer}', [CustomerManagementController::class, 'show'])->whereNumber('customer')->name('customers.show');
        Route::get('/pelanggan/{customer}/edit', [CustomerManagementController::class, 'edit'])->whereNumber('customer')->name('customers.edit');
        Route::put('/pelanggan/{customer}', [CustomerManagementController::class, 'update'])->whereNumber('customer')->name('customers.update');
        Route::post('/pelanggan/{customer}/status', [CustomerManagementController::class, 'toggleStatus'])->whereNumber('customer')->name('customers.status');

        Route::get('/tempahan',             [BookingController::class, 'tailorIndex'])->name('bookings.index');
        Route::get('/tempahan/{id}',        [BookingController::class, 'show'])->whereNumber('id')->name('bookings.show');
        Route::post('/tempahan/{id}/lulus', [BookingController::class, 'approve'])->whereNumber('id')->name('bookings.approve');
        Route::post('/tempahan/{id}/tolak', [BookingController::class, 'reject'])->whereNumber('id')->name('bookings.reject');

        Route::get('/pesanan',                [OrderController::class, 'tailorIndex'])->name('orders.index');
        Route::get('/pesanan/{id}',           [OrderController::class, 'tailorShow'])->whereNumber('id')->name('orders.show');
        Route::post('/bayaran/{id}/terima',   [PaymentController::class, 'confirm'])->whereNumber('id')->name('payments.confirm');
        Route::post('/bayaran/{id}/tolak',    [PaymentController::class, 'reject'])->whereNumber('id')->name('payments.reject');

        // fabric received (Kain diterima)
        Route::post('/pesanan/{id}/kain-diterima', [SlotController::class, 'fabricReceived'])->whereNumber('id')->name('fabric.received');

        // Dalam jahitan -> siap
        Route::post('/pesanan/{id}/jangkaan-siap', [OrderController::class, 'setExpected'])->whereNumber('id')->name('orders.expected');
        Route::post('/pesanan/{id}/siap',          [OrderController::class, 'finish'])->whereNumber('id')->name('orders.finish');

        // Ambil order by post: postage fee + tracking
        Route::post('/pesanan/{id}/kos-pos',  [OrderController::class, 'setPostage'])->whereNumber('id')->name('collection.postage');
        Route::post('/pesanan/{id}/tracking', [OrderController::class, 'setTracking'])->whereNumber('id')->name('collection.tracking');

        // services
        Route::get('/servis',              [ServiceController::class, 'index'])->name('services.index');
        Route::post('/servis',             [ServiceController::class, 'store'])->name('services.store');
        Route::get('/servis/{id}/edit',    [ServiceController::class, 'edit'])->whereNumber('id')->name('services.edit');
        Route::put('/servis/{id}',         [ServiceController::class, 'update'])->whereNumber('id')->name('services.update');
        Route::post('/servis/{id}/toggle', [ServiceController::class, 'toggle'])->whereNumber('id')->name('services.toggle');

        // time slots (Slot masa)
        Route::get('/slot-masa',                  [SlotController::class, 'index'])->name('slots.index');
        Route::post('/slot-masa',                 [SlotController::class, 'store'])->name('slots.store');
        Route::delete('/slot-masa/{id}',          [SlotController::class, 'destroy'])->whereNumber('id')->name('slots.destroy');
        Route::delete('/slot-masa/hari/{date}',   [SlotController::class, 'destroyDay'])->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}')->name('slots.destroyDay');

        // placeholders
        Route::get('/slot-tempahan', [SlotController::class, 'appointments'])->name('appointments.index');
        Route::get('/ukuran',        fn(\Illuminate\Http\Request $request) => app(MeasurementController::class)->index($request))->name('measurements.index');
        Route::get('/ukuran/{orderId}', [MeasurementController::class, 'edit'])->whereNumber('orderId')->name('measurements.edit');
        Route::put('/ukuran/{orderId}', [MeasurementController::class, 'update'])->whereNumber('orderId')->name('measurements.update');
        Route::get('/transaksi',     [ReportController::class, 'transactions'])->name('payments.index');
        Route::get('/laporan',       [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/pdf',   [ReportController::class, 'print'])->name('reports.print');
        Route::get('/laporan/xlsx',  [ReportController::class, 'xlsx'])->name('reports.xlsx');
    });
});

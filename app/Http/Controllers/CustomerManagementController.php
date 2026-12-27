<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CustomerManagementController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(Auth::user()->u_role === 'tailor', 403, 'Akses tukang jahit sahaja.');

        $search = trim((string) $request->query('q', ''));
        $customers = User::query()
            ->where('u_role', 'customer')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('u_name', 'like', "%{$search}%")
                        ->orWhere('u_email', 'like', "%{$search}%")
                        ->orWhere('u_phone', 'like', "%{$search}%");
                });
            })
            ->withCount('bookings')
            ->orderBy('u_name')
            ->paginate(15)
            ->withQueryString();

        return view('customers.manage', compact('customers', 'search'));
    }

    public function show(int $customer)
    {
        $this->onlyTailor();
        $customer = User::query()->where('u_role', 'customer')->with('addresses')->findOrFail($customer);

        $bookings = DB::table('bookings as b')
            ->join('services as s', 's.service_id', '=', 'b.service_id')
            ->leftJoin('orders as o', 'o.booking_id', '=', 'b.booking_id')
            ->where('b.customer_id', $customer->user_id)
            ->orderByDesc('b.b_createdAt')
            ->select('b.booking_id', 'b.b_status', 'b.b_createdAt', 's.sr_serviceName', 'o.order_id', 'o.o_orderNumber', 'o.o_status', 'o.o_totalPrice', 'o.o_amountPaid')
            ->paginate(15);

        $bookingCounts = DB::table('bookings')->where('customer_id', $customer->user_id)
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN b_status = 'approved' THEN 1 ELSE 0 END) as approved, SUM(CASE WHEN b_status = 'rejected' THEN 1 ELSE 0 END) as rejected")
            ->first();

        $orderCounts = DB::table('orders as o')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->where('b.customer_id', $customer->user_id)
            ->selectRaw("SUM(CASE WHEN o.o_status = 'completed' THEN 1 ELSE 0 END) as completed, SUM(CASE WHEN o.o_status NOT IN ('completed', 'cancelled') THEN 1 ELSE 0 END) as ongoing")
            ->first();

        $totalSpending = DB::table('payments as p')
            ->join('orders as o', 'o.order_id', '=', 'p.order_id')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->where('b.customer_id', $customer->user_id)
            ->where('p.p_status', 'confirmed')
            ->sum('p.p_amountPaid');

        return view('customers.show', compact('customer', 'bookings', 'bookingCounts', 'orderCounts', 'totalSpending'));
    }

    public function edit(int $customer)
    {
        $this->onlyTailor();
        $customer = User::query()->where('u_role', 'customer')->findOrFail($customer);

        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, int $customer)
    {
        $this->onlyTailor();
        $customer = User::query()->where('u_role', 'customer')->findOrFail($customer);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{9,20}$/'],
        ], [
            'name.required' => 'Sila masukkan nama pelanggan.',
            'phone.required' => 'Sila masukkan nombor telefon.',
            'phone.regex' => 'Nombor telefon tidak sah.',
        ]);

        $customer->update(['u_name' => $data['name'], 'u_phone' => PhoneNumber::normalize($data['phone'])]);

        return redirect()->route('tailor.customers.show', $customer->user_id)->with('success', 'Maklumat pelanggan berjaya dikemaskini.');
    }

    public function toggleStatus(int $customer)
    {
        $this->onlyTailor();
        $customer = User::query()->where('u_role', 'customer')->findOrFail($customer);
        $customer->update(['u_isActive' => !$customer->u_isActive]);

        return back()->with('success', $customer->u_isActive ? 'Akaun pelanggan diaktifkan.' : 'Akaun pelanggan dinyahaktifkan.');
    }

    private function onlyTailor(): void
    {
        abort_unless(Auth::user()->u_role === 'tailor', 403, 'Akses tukang jahit sahaja.');
    }
}

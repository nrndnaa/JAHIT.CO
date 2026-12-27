<?php

namespace App\Http\Controllers;

use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Profile for BOTH roles.
 *
 *  tailor   : read-only profile (show), shop settings + account + password (edit)
 *  customer : own account, password, address book (user_addresses)
 */
class ProfileController extends Controller
{
    private const PLACEHOLDER_NAME = 'Nama Kedai Jahit'; // value from the SQL seed
    private const MAX_ADDRESSES    = 10;

    private const STATES = [
        'Johor',
        'Kedah',
        'Kelantan',
        'Melaka',
        'Negeri Sembilan',
        'Pahang',
        'Perak',
        'Perlis',
        'Pulau Pinang',
        'Sabah',
        'Sarawak',
        'Selangor',
        'Terengganu',
        'W.P. Kuala Lumpur',
        'W.P. Putrajaya',
        'W.P. Labuan',
    ];

    /* =====================================================================
     |  helpers
     * ===================================================================== */

    private function isTailor(): bool
    {
        return Auth::user()->u_role === 'tailor';
    }

    private function onlyTailor(): void
    {
        abort_unless($this->isTailor(), 403, 'Akses tukang jahit sahaja.');
    }

    private function onlyCustomer(): void
    {
        abort_if($this->isTailor(), 403, 'Halaman ini untuk pelanggan sahaja.');
    }

    private function me()
    {
        return DB::table('users')->where('user_id', Auth::id())->first();
    }

    private function shopRow()
    {
        $shop = DB::table('shop_profile')->where('shop_id', 1)->first();

        if (!$shop && $this->isTailor()) {
            DB::table('shop_profile')->insert([
                'shop_id'     => 1,
                'user_id'     => Auth::id(),
                'sp_shopName' => self::PLACEHOLDER_NAME,
            ]);
            $shop = DB::table('shop_profile')->where('shop_id', 1)->first();
        }

        return $shop;
    }

    /** What is still missing before customers can book. */
    private function missing(object $shop): array
    {
        $missing = [];

        if (!trim((string) $shop->sp_shopName) || $shop->sp_shopName === self::PLACEHOLDER_NAME) {
            $missing[] = 'Nama kedai';
        }
        if (!trim((string) $shop->sp_location)) {
            $missing[] = 'Lokasi kedai';
        }
        if (!trim((string) $shop->sp_phone)) {
            $missing[] = 'Nombor telefon kedai';
        }
        if (
            in_array($shop->sp_paymentMethod, ['qr', 'both'], true)
            && !$shop->sp_qrImage
            && !($shop->sp_bankName && $shop->sp_bankAccount)
        ) {
            $missing[] = 'Kod QR atau akaun bank (untuk bayaran QR)';
        }

        return $missing;
    }

    private function addresses()
    {
        return DB::table('user_addresses')
            ->where('user_id', Auth::id())
            ->orderByDesc('ad_isDefault')
            ->orderByDesc('ad_createdAt')
            ->get();
    }

    private function ownAddress(int $id)
    {
        $address = DB::table('user_addresses')
            ->where('address_id', $id)
            ->where('user_id', Auth::id())
            ->first();

        abort_if(!$address, 404);

        return $address;
    }

    /* =====================================================================
     |  VIEW / EDIT  (role-aware)
     * ===================================================================== */

    /** "Profil": tailor sees a read-only page, customer sees own account. */
    public function show()
    {
        if ($this->isTailor()) {
            $shop     = $this->shopRow();
            $missing  = $this->missing($shop);
            $user     = $this->me();
            $services = DB::table('services')
                ->where('sr_isActive', 1)
                ->orderBy('sr_serviceName')
                ->get();

            return view('profile.tailor.show', compact('shop', 'missing', 'user', 'services'));
        }

        $user  = $this->me();
        $since = Carbon::parse($user->u_createdAt);

        $mine = DB::table('orders as o')
            ->join('bookings as b', 'b.booking_id', '=', 'o.booking_id')
            ->where('b.customer_id', Auth::id());

        $stats = [
            'bookings'  => DB::table('bookings')->where('customer_id', Auth::id())->count(),
            'active'    => (clone $mine)->whereNotIn('o.o_status', ['completed', 'cancelled'])->count(),
            'completed' => (clone $mine)->where('o.o_status', 'completed')->count(),
        ];

        return view('profile.customer.show', [
            'user'      => $user,
            'addresses' => $this->addresses(),
            'since'     => $since,
            'stats'     => $stats,
        ]);
    }

    public function edit()
    {
        if ($this->isTailor()) {
            $shop    = $this->shopRow();
            $missing = $this->missing($shop);
            $user    = $this->me();

            return view('profile.tailor.edit', compact('shop', 'missing', 'user'));
        }

        return view('profile.customer.edit', [
            'user'      => $this->me(),
            'addresses' => $this->addresses(),
            'max'       => self::MAX_ADDRESSES,
        ]);
    }

    /* =====================================================================
     |  TAILOR: shop settings
     * ===================================================================== */

    public function updateShop(Request $request)
    {
        $this->onlyTailor();

        $data = $request->validate([
            'shop_name'          => ['required', 'string', 'max:150'],
            'shop_description'   => ['nullable', 'string', 'max:2000'],
            'shop_location'      => ['required', 'string', 'max:255'],
            'shop_phone'         => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'fabric_wait_days'   => ['required', 'integer', 'min:1', 'max:60'],
            'payment_type'       => ['required', 'in:deposit_or_full,full_only'],
            'payment_method'     => ['required', 'in:cash,qr,both'],
            'deposit_percentage' => ['nullable', 'numeric', 'min:1', 'max:99'],
            'bank_name'          => ['nullable', 'string', 'max:80'],
            'bank_account'       => ['nullable', 'string', 'max:40', 'regex:/^[0-9\-\s]+$/'],
            'qr_image'           => ['nullable', 'image', 'max:2048'],
        ], [
            'shop_name.required'        => 'Sila masukkan nama kedai.',
            'shop_location.required'    => 'Sila masukkan lokasi kedai.',
            'shop_phone.required'       => 'Sila masukkan nombor telefon kedai.',
            'shop_phone.regex'          => 'Nombor telefon tidak sah.',
            'fabric_wait_days.required' => 'Sila masukkan tempoh menunggu kain.',
            'fabric_wait_days.max'      => 'Tempoh menunggu kain maksimum 60 hari.',
            'deposit_percentage.max'    => 'Peratusan deposit mesti kurang daripada 100.',
            'bank_account.regex'        => 'Nombor akaun hanya boleh mengandungi nombor.',
            'qr_image.image'            => 'Fail QR mesti gambar.',
            'qr_image.max'              => 'Gambar QR maksimum 2MB.',
        ]);

        $shop   = $this->shopRow();
        $qrPath = $shop->sp_qrImage;

        // replace or remove the QR image
        if ($request->hasFile('qr_image')) {
            if ($qrPath) {
                Storage::disk('public')->delete($qrPath);
            }
            $qrPath = $request->file('qr_image')->store('shop-qr', 'public');
        } elseif ($request->boolean('remove_qr') && $qrPath) {
            Storage::disk('public')->delete($qrPath);
            $qrPath = null;
        }

        $depositOn = $data['payment_type'] === 'deposit_or_full';

        DB::table('shop_profile')->where('shop_id', 1)->update([
            'sp_shopName'          => trim($data['shop_name']),
            'sp_description'       => $data['shop_description'] ?? null,
            'sp_location'          => trim($data['shop_location']),
            'sp_phone'             => $data['shop_phone'],
            'sp_fabricWaitDays'    => $data['fabric_wait_days'],
            'sp_paymentType'       => $data['payment_type'],
            'sp_paymentMethod'     => $data['payment_method'],
            'sp_depositPercentage' => $depositOn ? ($data['deposit_percentage'] ?? null) : null,
            'sp_bankName'          => $data['bank_name'] ?? null,
            'sp_bankAccount'       => $data['bank_account'] ?? null,
            'sp_qrImage'           => $qrPath,
        ]);

        // recompute whether booking can open
        $missing   = $this->missing($this->shopRow());
        $completed = empty($missing) ? 1 : 0;
        DB::table('shop_profile')->where('shop_id', 1)->update(['sp_profileCompleted' => $completed]);

        // back to the read-only view, shop tab
        return redirect()->to(route('profile.show') . '#kedai')->with(
            $completed ? 'success' : 'error',
            $completed
                ? 'Profil kedai disimpan. Tempahan kini dibuka kepada pelanggan.'
                : 'Profil disimpan, tetapi tempahan masih ditutup. Lengkapkan: ' . implode(', ', $missing) . '.'
        );
    }

    /* =====================================================================
     |  BOTH ROLES: own account + password
     * ===================================================================== */

    public function updateAccount(Request $request)
    {
        $data = $request->validate([
            'name'  => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{9,20}$/'],
        ], [
            'name.required'  => 'Sila masukkan nama.',
            'phone.required' => 'Sila masukkan nombor telefon.',
            'phone.regex'    => 'Nombor telefon tidak sah.',
        ]);

        DB::table('users')->where('user_id', Auth::id())->update([
            'u_name'  => trim($data['name']),
            'u_phone' => PhoneNumber::normalize($data['phone']),
        ]);

        // tailor: view page, "Profil tukang jahit" tab
        return redirect()
            ->to(route('profile.show') . ($this->isTailor() ? '#tukang-jahit' : ''))
            ->with('success', 'Maklumat akaun dikemas kini.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Sila masukkan kata laluan semasa.',
            'password.required'         => 'Sila masukkan kata laluan baharu.',
            'password.min'              => 'Kata laluan minimum 8 aksara.',
            'password.confirmed'        => 'Pengesahan kata laluan tidak sepadan.',
        ]);

        if (!Hash::check($data['current_password'], $this->me()->u_password)) {
            return back()->withErrors(['current_password' => 'Kata laluan semasa tidak betul.']);
        }

        DB::table('users')->where('user_id', Auth::id())->update([
            'u_password' => Hash::make($data['password']),
        ]);

        return redirect()
            ->to(route('profile.show') . ($this->isTailor() ? '#tukang-jahit' : ''))
            ->with('success', 'Kata laluan berjaya ditukar.');
    }

    /* =====================================================================
     |  CUSTOMER: address book
     * ===================================================================== */

    private function addressRules(): array
    {
        return [
            'label'          => ['nullable', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone'          => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'line1'          => ['required', 'string', 'max:255'],
            'line2'          => ['nullable', 'string', 'max:255'],
            'postcode'       => ['required', 'digits:5'],
            'city'           => ['required', 'string', 'max:80'],
            'state'          => ['required', Rule::in(self::STATES)],
            'is_default'     => ['nullable', 'boolean'],
        ];
    }

    private function addressMessages(): array
    {
        return [
            'recipient_name.required' => 'Sila masukkan nama penerima.',
            'phone.required'          => 'Sila masukkan nombor telefon.',
            'phone.regex'             => 'Nombor telefon tidak sah.',
            'line1.required'          => 'Sila masukkan alamat.',
            'postcode.required'       => 'Sila masukkan poskod.',
            'postcode.digits'         => 'Poskod mesti 5 digit.',
            'city.required'           => 'Sila masukkan bandar.',
            'state.required'          => 'Sila pilih negeri.',
            'state.in'                => 'Negeri tidak sah.',
        ];
    }

    private function addressPayload(array $d): array
    {
        return [
            'ad_label'         => $d['label'] ?? null,
            'ad_recipientName' => trim($d['recipient_name']),
            'ad_phone'         => $d['phone'],
            'ad_line1'         => trim($d['line1']),
            'ad_line2'         => $d['line2'] ?? null,
            'ad_postcode'      => $d['postcode'],
            'ad_city'          => trim($d['city']),
            'ad_state'         => $d['state'],
        ];
    }

    public function addressCreate()
    {
        $this->onlyCustomer();

        return view('profile.customer.address', ['address' => null, 'states' => self::STATES]);
    }

    public function addressStore(Request $request)
    {
        $this->onlyCustomer();

        $data  = $request->validate($this->addressRules(), $this->addressMessages());
        $count = DB::table('user_addresses')->where('user_id', Auth::id())->count();

        if ($count >= self::MAX_ADDRESSES) {
            return back()->withInput()->with('error', 'Anda hanya boleh menyimpan sehingga ' . self::MAX_ADDRESSES . ' alamat.');
        }

        // the first address is always the default
        $makeDefault = $request->boolean('is_default') || $count === 0;

        DB::transaction(function () use ($data, $makeDefault) {
            if ($makeDefault) {
                DB::table('user_addresses')->where('user_id', Auth::id())->update(['ad_isDefault' => 0]);
            }

            DB::table('user_addresses')->insert($this->addressPayload($data) + [
                'user_id'      => Auth::id(),
                'ad_isDefault' => $makeDefault ? 1 : 0,
            ]);
        });

        return redirect()->route('profile.edit')->with('success', 'Alamat ditambah.');
    }

    public function addressEdit(int $id)
    {
        $this->onlyCustomer();

        return view('profile.customer.address', [
            'address' => $this->ownAddress($id),
            'states'  => self::STATES,
        ]);
    }

    public function addressUpdate(Request $request, int $id)
    {
        $this->onlyCustomer();

        $address = $this->ownAddress($id);
        $data    = $request->validate($this->addressRules(), $this->addressMessages());

        // an address that is already the default stays the default
        $makeDefault = $request->boolean('is_default') || (bool) $address->ad_isDefault;

        DB::transaction(function () use ($data, $id, $makeDefault) {
            if ($makeDefault) {
                DB::table('user_addresses')
                    ->where('user_id', Auth::id())
                    ->where('address_id', '!=', $id)
                    ->update(['ad_isDefault' => 0]);
            }

            DB::table('user_addresses')
                ->where('address_id', $id)
                ->where('user_id', Auth::id())
                ->update($this->addressPayload($data) + ['ad_isDefault' => $makeDefault ? 1 : 0]);
        });

        return redirect()->route('profile.edit')->with('success', 'Alamat dikemas kini.');
    }

    public function addressDestroy(int $id)
    {
        $this->onlyCustomer();

        $address = $this->ownAddress($id);

        DB::transaction(function () use ($address) {
            DB::table('user_addresses')->where('address_id', $address->address_id)->delete();

            // keep one default if any address remains
            if ($address->ad_isDefault) {
                $next = DB::table('user_addresses')
                    ->where('user_id', Auth::id())
                    ->orderByDesc('ad_createdAt')
                    ->value('address_id');

                if ($next) {
                    DB::table('user_addresses')->where('address_id', $next)->update(['ad_isDefault' => 1]);
                }
            }
        });

        return redirect()->route('profile.edit')->with('success', 'Alamat dipadam.');
    }

    public function addressDefault(int $id)
    {
        $this->onlyCustomer();

        $this->ownAddress($id);

        DB::transaction(function () use ($id) {
            DB::table('user_addresses')->where('user_id', Auth::id())->update(['ad_isDefault' => 0]);
            DB::table('user_addresses')->where('address_id', $id)->update(['ad_isDefault' => 1]);
        });

        return redirect()->route('profile.edit')->with('success', 'Alamat lalai ditukar.');
    }
}

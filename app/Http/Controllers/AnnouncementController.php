<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Announcements (announcements table).
 * Tailor: add / edit / hide / delete.
 * Customers: read-only list of the announcements that are switched on.
 */
class AnnouncementController extends Controller
{
    private function isTailor(): bool
    {
        return Auth::user()->u_role === 'tailor';
    }

    private function onlyTailor(): void
    {
        abort_unless($this->isTailor(), 403, 'Akses tukang jahit sahaja.');
    }

    private function rules(): array
    {
        return [
            'title'     => ['required', 'string', 'max:150'],
            'details'   => ['required', 'string', 'max:5000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    private function messages(): array
    {
        return [
            'title.required'   => 'Sila masukkan tajuk pengumuman.',
            'title.max'        => 'Tajuk maksimum 150 aksara.',
            'details.required' => 'Sila masukkan butiran pengumuman.',
            'details.max'      => 'Butiran maksimum 5000 aksara.',
        ];
    }

    private function find(int $id)
    {
        $announcement = DB::table('announcements')->where('announcement_id', $id)->first();
        abort_if(!$announcement, 404);

        return $announcement;
    }

    /* ------------------------------------------------------------------ */

    public function index(Request $request)
    {
        // customers: only announcements the tailor has switched on, newest first
        if (!$this->isTailor()) {
            $announcements = DB::table('announcements')
                ->where('a_isActive', 1)
                ->orderByDesc('a_createdAt')
                ->limit(50)
                ->get()
                ->map(function ($a) {
                    $a->date  = Carbon::parse($a->a_createdAt);
                    $a->isNew = $a->date->gte(now()->subDays(7));
                    return $a;
                });

            return view('announcement.customer.index', compact('announcements'));
        }

        $filter = $request->query('status', 'all');

        $query = DB::table('announcements')->orderByDesc('a_createdAt')->limit(100);

        if ($filter === 'active') {
            $query->where('a_isActive', 1);
        } elseif ($filter === 'hidden') {
            $query->where('a_isActive', 0);
        } else {
            $filter = 'all';
        }

        $announcements = $query->get()->map(function ($a) {
            $a->date = Carbon::parse($a->a_createdAt);
            return $a;
        });

        $counts = [
            'all'    => DB::table('announcements')->count(),
            'active' => DB::table('announcements')->where('a_isActive', 1)->count(),
            'hidden' => DB::table('announcements')->where('a_isActive', 0)->count(),
        ];

        return view('announcement.tailor.index', compact('announcements', 'filter', 'counts'));
    }

    public function store(Request $request)
    {
        $this->onlyTailor();

        $data = $request->validate($this->rules(), $this->messages());

        DB::table('announcements')->insert([
            'a_title'    => trim($data['title']),
            'a_details'  => trim($data['details']),
            'a_isActive' => $request->boolean('is_active') ? 1 : 0,
        ]);

        return redirect()->route('announcements.index')->with(
            'success',
            $request->boolean('is_active')
                ? 'Pengumuman diterbitkan. Pelanggan boleh melihatnya di dashboard.'
                : 'Pengumuman disimpan sebagai tersembunyi.'
        );
    }

    public function edit(int $id)
    {
        $this->onlyTailor();

        return view('announcement.tailor.edit', ['announcement' => $this->find($id)]);
    }

    public function update(Request $request, int $id)
    {
        $this->onlyTailor();

        $this->find($id);
        $data = $request->validate($this->rules(), $this->messages());

        DB::table('announcements')->where('announcement_id', $id)->update([
            'a_title'    => trim($data['title']),
            'a_details'  => trim($data['details']),
            'a_isActive' => $request->boolean('is_active') ? 1 : 0,
        ]);

        return redirect()->route('announcements.index')->with('success', 'Pengumuman dikemas kini.');
    }

    public function toggle(int $id)
    {
        $this->onlyTailor();

        $announcement = $this->find($id);
        $new = $announcement->a_isActive ? 0 : 1;

        DB::table('announcements')->where('announcement_id', $id)->update(['a_isActive' => $new]);

        return back()->with('success', $new ? 'Pengumuman dipaparkan kepada pelanggan.' : 'Pengumuman disembunyikan.');
    }

    public function destroy(int $id)
    {
        $this->onlyTailor();

        $this->find($id);
        DB::table('announcements')->where('announcement_id', $id)->delete();

        return redirect()->route('announcements.index')->with('success', 'Pengumuman dipadam.');
    }
}

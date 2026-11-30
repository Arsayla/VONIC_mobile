<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partisipasi;
use App\Models\PeriodePolling;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfilController extends Controller
{
    public function index(Request $request)
    {
        // Ambil data admin yang sedang login, atau fallback ke admin pertama di database
        $adminUser = Auth::user() ?? User::where('role', 'admin')->first() ?? User::first();

        $profile = [
            'id'         => $adminUser?->id_user ?? 1,
            'name'       => $adminUser?->nama ?? 'Administrator DTEDI',
            'email'      => $adminUser?->email ?? 'admin.dtedi@ugm.ac.id',
            'nip'        => $adminUser?->nip ?? '-',
            'unit_kerja' => $adminUser?->unit_kerja ?? 'Departemen TEDIV',
            'pekerjaan'  => $adminUser?->pekerjaan ?? 'Tenaga Kependidikan',
            'photo'      => $adminUser?->foto ? (str_starts_with($adminUser->foto, 'http') || str_starts_with($adminUser->foto, '/') ? $adminUser->foto : asset('storage/' . $adminUser->foto)) : null,
        ];

        if ($request->has('per_page')) {
            $reqPerPage = (int) $request->query('per_page', 10);
            $perPage = in_array($reqPerPage, [10, 25, 50, 100], true) ? $reqPerPage : 10;
            session(['vonic_per_page_profil_logs' => $perPage]);
        } else {
            $perPage = (int) session('vonic_per_page_profil_logs', 10);
            if (! in_array($perPage, [10, 25, 50, 100], true)) $perPage = 10;
        }

        // Ambil riwayat log aktivitas admin terintegrasi dari database
        if (\Illuminate\Support\Facades\Schema::hasTable('admin_activity_logs')) {
            $all = \App\Models\AdminActivityLog::orderBy('id_log', 'desc')
                ->get()
                ->map(function ($log) {
                    return [
                        'id_log' => $log->id_log,
                        'id'     => $log->log_code,
                        'desc'   => $log->description,
                        'admin'  => trim($log->admin_name . ' (' . $log->admin_code . ')'),
                        'time'   => $log->created_at ? date('H:i d/m/Y', strtotime($log->created_at)) : date('H:i d/m/Y'),
                        'status' => $log->status ?: 'Tersimpan',
                    ];
                });
        } else {
            $all = collect();
        }

        $lastPage = max(1, (int) ceil($all->count() / $perPage));
        $page = min(max(1, (int) $request->query('page', 1)), $lastPage);

        $logs = new LengthAwarePaginator(
            $all->forPage($page, $perPage)->values(),
            $all->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.profil', compact('profile', 'logs'));
    }

    public function updateProfile(Request $request)
    {
        $request->validate([
            'nama'  => 'required|string|max:150',
            'email' => 'required|email|max:150',
        ], [
            'nama.required'  => 'Nama admin wajib diisi.',
            'email.required' => 'Email admin wajib diisi.',
            'email.email'    => 'Format email tidak valid.',
        ]);

        $adminUser = Auth::user() ?? User::where('role', 'admin')->first() ?? User::first();
        if ($adminUser) {
            $adminUser->nama = $request->nama;
            $adminUser->email = $request->email;
            if ($request->filled('password')) {
                $request->validate([
                    'password' => ['min:8', 'regex:/[A-Z]/', 'regex:/[a-z]/', 'regex:/[0-9]/', 'regex:/[^A-Za-z0-9]/', 'confirmed'],
                ], [
                    'password.min'       => 'Password minimal 8 karakter.',
                    'password.regex'     => 'Password harus mengandung huruf besar, huruf kecil, angka, dan karakter spesial.',
                    'password.confirmed' => 'Konfirmasi password tidak cocok.',
                ]);
                $adminUser->password = Hash::make($request->password);
            }
            if ($request->input('remove_foto') === '1') {
                $adminUser->foto = null;
            } elseif ($request->filled('foto_base64') && preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/', $request->foto_base64, $matches)) {
                $ext = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
                $rawBase64 = substr($request->foto_base64, strpos($request->foto_base64, ',') + 1);
                $binary = base64_decode($rawBase64, true);
                if ($binary !== false) {
                    $filename = 'admin_' . $adminUser->id_user . '_' . time() . '.' . $ext;
                    \Illuminate\Support\Facades\Storage::disk('public')->put('profiles/' . $filename, $binary);
                    $adminUser->foto = '/storage/profiles/' . $filename;
                }
            }
            $adminUser->save();

            \App\Services\AdminActivityLogger::log(
                'Perbarui Profil Admin',
                'Memperbarui informasi profil akun admin (' . $adminUser->nama . ').',
                'Tersimpan',
                $adminUser
            );
        }

        return redirect()->route('admin.profil')
            ->with('success', 'Informasi profil admin berhasil diperbarui.');
    }

    public function storeAdmin(Request $request)
    {
        if (!Auth::user()?->isMasterAdmin()) {
            return redirect()->route('admin.profil')
                ->with('error', 'Hanya Master Admin yang dapat menambahkan akun admin baru.');
        }

        $request->validate([
            'nama'                  => 'required|string|max:150',
            'email'                 => 'required|email|ends_with:@mail.ugm.ac.id|unique:users,email|max:150',
            'unit_kerja'            => 'nullable|string|max:100',
            'no_telp'               => 'nullable|string|max:30',
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nama.required'      => 'Nama lengkap admin baru wajib diisi.',
            'email.required'     => 'Email institusi UGM wajib diisi.',
            'email.ends_with'    => 'Email harus menggunakan domain resmi @mail.ugm.ac.id.',
            'email.unique'       => 'Email tersebut sudah terdaftar di sistem Vonic.',
            'password.required'  => 'Password akun baru wajib diisi.',
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        User::create([
            'nama'       => $request->nama,
            'email'      => strtolower(trim($request->email)),
            'unit_kerja' => $request->unit_kerja ?? 'Departemen TEDIV',
            'no_telp'    => $request->no_telp ?? '-',
            'role'       => 'admin',
            'kategori'   => 'Tenaga Kependidikan',
            'pekerjaan'  => 'Administrator Sistem Vonic',
            'password'   => Hash::make($request->password),
        ]);

        return redirect()->route('admin.profil')
            ->with('success', 'Akun admin baru berhasil didaftarkan ke sistem Vonic.');
    }

    public function destroyLog($id)
    {
        if (! Auth::user()?->isMasterAdmin()) {
            abort(403, 'Hanya Master Admin yang dapat menghapus log aktivitas.');
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('admin_activity_logs')) {
            \App\Models\AdminActivityLog::where('id_log', $id)->delete();
        }

        return redirect()->route('admin.profil')
            ->with('success', 'Catatan log aktivitas berhasil dihapus (tidak membatalkan aksi yang telah dilakukan).');
    }
}
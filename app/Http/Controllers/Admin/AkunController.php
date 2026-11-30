<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AkunController extends Controller
{
    public function index(Request $request)
    {
        $tabParam = $request->query('tab', 'all');
        $tab = in_array($tabParam, ['all', 'dosen', 'tendik'], true) ? $tabParam : 'all';

        if ($request->has('per_page')) {
            $reqPerPage = (int) $request->query('per_page', 10);
            $perPage = in_array($reqPerPage, [10, 25, 50, 100], true) ? $reqPerPage : 10;
            session(['vonic_per_page_akun' => $perPage]);
        } else {
            $perPage = (int) session('vonic_per_page_akun', 10);
            if (! in_array($perPage, [10, 25, 50, 100], true)) $perPage = 10;
        }

        // Daftar unit kerja resmi DTEDI SV UGM berdasarkan kategori pekerjaan
        $dosenUnits = [
            'Teknologi Rekayasa Perangkat Lunak',
            'Teknologi Rekayasa Internet',
            'Teknologi Rekayasa Instrumentasi dan Kontrol',
            'Teknologi Rekayasa Elektro',
        ];
        $tendikUnits = [
            'Akademik',
            'Kemahasiswaan',
            'Sarana dan Prasarana',
        ];
        $units = array_merge($dosenUnits, $tendikUnits);

        // Query hanya akun sivitas (role = user)
        $query = User::where('role', 'user');

        // Filter tab kategori (all / dosen / tendik)
        if ($tab !== 'all') {
            $query->where('kategori', $tab);
        }

        // Filter pencarian nama, email, atau no. telepon
        if ($request->filled('nama')) {
            $keyword = '%' . strtolower(trim($request->nama)) . '%';
            $query->where(function ($q) use ($keyword) {
                $q->whereRaw('LOWER(nama) LIKE ?', [$keyword])
                  ->orWhereRaw('LOWER(email) LIKE ?', [$keyword])
                  ->orWhere('no_telp', 'LIKE', $keyword);
            });
        }

        // Filter unit kerja
        if ($request->filled('unit')) {
            $query->where('unit_kerja', $request->unit);
        }

        // Filter status akun (Aktif / Nonaktif)
        $hasStatusCol = \Illuminate\Support\Facades\Schema::hasColumn('users', 'status');
        if ($hasStatusCol && $request->filled('status')) {
            $st = strtolower(trim((string) $request->status));
            if (in_array($st, ['aktif', 'nonaktif'], true)) {
                $query->where('status', $st);
            }
        }

        // State empty testing support: ?empty=1
        if ($request->boolean('empty')) {
            $query->whereRaw('1 = 0');
        }

        $users = $query->orderBy('id_user', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        // Transform ke format yang diharapkan view (tanpa ID/NIP)
        $accounts = $users->through(function ($u) {
            return [
                'id'       => $u->id_user,
                'name'     => $u->nama,
                'email'    => $u->email,
                'role'     => $u->kategori ?? 'dosen',
                'unit'     => $u->unit_kerja ?? '—',
                'phone'    => $u->no_telp ?? '—',
                'status'   => strtolower((string) ($u->status ?? 'aktif')) === 'nonaktif' ? 'Nonaktif' : 'Aktif',
            ];
        });

        $existingEmails = User::pluck('email')
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->filter()
            ->values();

        $existingPhones = User::whereNotNull('no_telp')
            ->pluck('no_telp')
            ->map(fn ($p) => preg_replace('/[^0-9]/', '', (string) $p))
            ->filter()
            ->values();

        return view('admin.akun.index', [
            'tab'            => $tab,
            'units'          => $units,
            'dosenUnits'     => $dosenUnits,
            'tendikUnits'    => $tendikUnits,
            'accounts'       => $accounts,
            'existingEmails' => $existingEmails,
            'existingPhones' => $existingPhones,
        ]);
    }

    public function store(Request $request)
    {
        $cleanPhone = $request->filled('phone') ? preg_replace('/[^0-9]/', '', (string) $request->phone) : null;
        $request->merge([
            'email' => strtolower(trim((string) $request->email)),
            'phone' => $cleanPhone !== '' ? $cleanPhone : null,
        ]);

        $dosenUnits = [
            'Teknologi Rekayasa Perangkat Lunak',
            'Teknologi Rekayasa Internet',
            'Teknologi Rekayasa Instrumentasi dan Kontrol',
            'Teknologi Rekayasa Elektro',
        ];
        $tendikUnits = [
            'Akademik',
            'Kemahasiswaan',
            'Sarana dan Prasarana',
        ];
        $allowedUnits = $request->role === 'tendik' ? $tendikUnits : $dosenUnits;

        $request->validate([
            'role'  => 'required|in:dosen,tendik',
            'name'  => 'required|string|max:150',
            'email' => 'required|email|ends_with:@mail.ugm.ac.id|max:150|unique:users,email',
            'unit'  => ['required', 'string', 'max:100', Rule::in($allowedUnits)],
            'phone' => ['nullable', 'string', 'regex:/^[0-9]{8,13}$/', 'unique:users,no_telp'],
            'foto'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'role.required'   => 'Pekerjaan (Dosen / Tendik) wajib dipilih.',
            'name.required'   => 'Nama lengkap sivitas wajib diisi.',
            'name.max'        => 'Nama lengkap maksimal 150 karakter.',
            'email.required'  => 'Email resmi wajib diisi.',
            'email.email'     => 'Format email tidak valid.',
            'email.ends_with' => 'Email sivitas wajib menggunakan domain @mail.ugm.ac.id.',
            'email.unique'    => 'Email ini sudah terdaftar di sistem.',
            'unit.required'   => 'Unit kerja wajib dipilih.',
            'unit.in'         => 'Unit kerja yang dipilih tidak sesuai dengan kategori pekerjaan.',
            'phone.regex'     => 'Nomor telepon hanya boleh berisi angka.',
            'phone.unique'    => 'Nomor telepon ini sudah terdaftar di sistem.',
            'foto.image'      => 'File foto harus berupa gambar.',
            'foto.max'        => 'Ukuran foto maksimal 2 MB.',
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store('profiles', 'public');
        }

        User::create([
            'nip'        => null,
            'nama'       => trim($request->name),
            'email'      => $request->email,
            'pekerjaan'  => $request->role === 'dosen' ? 'Dosen' : 'Tenaga Kependidikan',
            'unit_kerja' => $request->unit,
            'no_telp'    => $request->phone,
            'foto'       => $fotoPath,
            'kategori'   => $request->role,
            'role'       => 'user',
            'status'     => 'aktif',
        ]);

        \App\Services\AdminActivityLogger::log(
            'Tambah Akun Sivitas',
            'Menambahkan akun ' . ($request->role === 'dosen' ? 'Dosen' : 'Tendik') . ': ' . trim($request->name) . ' (' . $request->email . ').'
        );

        return redirect()->route('admin.akun.index', ['tab' => 'all'])
            ->with('success', 'Akun ' . ($request->role === 'dosen' ? 'Dosen' : 'Tenaga Kependidikan') . ' berhasil ditambahkan ke database.');
    }

    public function update(Request $request, $id)
    {
        $user = User::where('role', 'user')->findOrFail($id);

        $rawPhone = trim((string) $request->phone);
        $cleanPhone = ($rawPhone !== '' && $rawPhone !== '—' && $rawPhone !== '-')
            ? preg_replace('/[^0-9]/', '', $rawPhone)
            : null;

        $request->merge([
            'email' => strtolower(trim((string) $request->email)),
            'phone' => $cleanPhone !== '' ? $cleanPhone : null,
        ]);

        $dosenUnits = [
            'Teknologi Rekayasa Perangkat Lunak',
            'Teknologi Rekayasa Internet',
            'Teknologi Rekayasa Instrumentasi dan Kontrol',
            'Teknologi Rekayasa Elektro',
        ];
        $tendikUnits = [
            'Akademik',
            'Kemahasiswaan',
            'Sarana dan Prasarana',
        ];
        $kategoriInput = $request->filled('role') ? $request->role : ($user->kategori ?? 'dosen');
        $allowedUnits = $kategoriInput === 'tendik' ? $tendikUnits : $dosenUnits;

        $request->validate([
            'role'   => 'nullable|in:dosen,tendik',
            'name'   => 'required|string|max:150',
            'email'  => ['required', 'email', 'ends_with:@mail.ugm.ac.id', 'max:150', Rule::unique('users', 'email')->ignore($user->id_user, 'id_user')],
            'unit'   => ['required', 'string', 'max:100', Rule::in($allowedUnits)],
            'phone'  => ['nullable', 'string', 'regex:/^[0-9]{8,13}$/', Rule::unique('users', 'no_telp')->ignore($user->id_user, 'id_user')],
            'status' => 'nullable|in:Aktif,Nonaktif,aktif,nonaktif',
        ], [
            'unit.in'         => 'Unit kerja yang dipilih tidak sesuai dengan kategori pekerjaan.',
            'name.required'   => 'Nama lengkap sivitas wajib diisi.',
            'name.max'        => 'Nama lengkap maksimal 150 karakter.',
            'email.required'  => 'Email resmi wajib diisi.',
            'email.email'     => 'Format email tidak valid.',
            'email.ends_with' => 'Email sivitas wajib menggunakan domain @mail.ugm.ac.id.',
            'email.unique'    => 'Email ini sudah terdaftar pada akun lain.',
            'unit.required'   => 'Unit kerja wajib dipilih.',
            'phone.regex'     => 'Nomor telepon hanya boleh berisi angka.',
            'phone.unique'    => 'Nomor telepon ini sudah terdaftar pada akun lain.',
        ]);

        $kategori = $request->filled('role') ? $request->role : ($user->kategori ?? 'dosen');
        $newStatus = $request->filled('status')
            ? (strtolower(trim((string) $request->status)) === 'nonaktif' ? 'nonaktif' : 'aktif')
            : ($user->status ?? 'aktif');

        $updatePayload = [
            'nama'       => trim($request->name),
            'email'      => $request->email,
            'pekerjaan'  => $kategori === 'dosen' ? 'Dosen' : 'Tenaga Kependidikan',
            'kategori'   => $kategori,
            'unit_kerja' => $request->unit,
            'no_telp'    => $request->phone,
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'status')) {
            $updatePayload['status'] = $newStatus;
        }

        $phoneChanged = ($request->phone ?? null) !== ($user->no_telp ?? null);
        $phoneLock = null;
        if ($phoneChanged) {
            $phoneLock = \Illuminate\Support\Facades\Cache::lock('vonic_user_phone_sync_lock', 5);
            if (! $phoneLock->get()) {
                return back()->with('error', 'Terjadi kesalahan: data nomor telepon sedang diunduh atau diperbarui oleh proses lain. Silakan coba simpan kembali.');
            }
        }

        try {
            $user->update($updatePayload);

            if ($newStatus === 'nonaktif') {
                $user->tokens()->delete();
            }
        } finally {
            if ($phoneLock) {
                $phoneLock->release();
            }
        }

        \App\Services\AdminActivityLogger::log(
            'Edit Akun Sivitas',
            'Memperbarui akun sivitas: ' . trim($request->name) . ' (' . $request->email . ').'
        );

        return redirect()->route('admin.akun.index', ['tab' => $request->input('tab', 'all')])
            ->with('success', 'Data akun sivitas berhasil diperbarui.');
    }

    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120',
        ], [
            'csv_file.required' => 'Silakan pilih file CSV terlebih dahulu.',
            'csv_file.mimes'    => 'File harus berformat .csv atau .txt.',
            'csv_file.max'      => 'Ukuran file CSV maksimal 5MB.',
        ]);

        $path = $request->file('csv_file')->getRealPath();
        $rawContent = file_get_contents($path);
        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent);
        $lines = preg_split('/\r\n|\r|\n/', $rawContent);

        $sample = implode("\n", array_slice(array_filter($lines, fn ($l) => trim($l) !== ''), 0, 5));
        $delimiter = ',';
        if (substr_count($sample, ';') > substr_count($sample, ',')) {
            $delimiter = ';';
        } elseif (substr_count($sample, "\t") > substr_count($sample, ',')) {
            $delimiter = "\t";
        }

        $existingEmails = User::pluck('email')
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->filter()
            ->flip()
            ->all();

        $existingPhones = User::whereNotNull('no_telp')
            ->pluck('no_telp')
            ->map(fn ($p) => preg_replace('/[^0-9]/', '', (string) $p))
            ->filter()
            ->flip()
            ->all();

        $dosenUnits = [
            'Teknologi Rekayasa Perangkat Lunak',
            'Teknologi Rekayasa Internet',
            'Teknologi Rekayasa Instrumentasi dan Kontrol',
            'Teknologi Rekayasa Elektro',
        ];
        $tendikUnits = [
            'Akademik',
            'Kemahasiswaan',
            'Sarana dan Prasarana',
        ];

        $imported = 0;
        $skippedDuplicate = 0;
        $skippedInvalid = 0;
        $colMap = null;

        foreach ($lines as $lineIdx => $line) {
            if (trim($line) === '') continue;
            $row = array_map(fn ($c) => trim((string) $c), str_getcsv($line, $delimiter));

            $joinedLower = strtolower(implode(' ', $row));
            $looksLikeHeader = (str_contains($joinedLower, 'nama') || str_contains($joinedLower, 'name'))
                && (str_contains($joinedLower, 'email') || str_contains($joinedLower, 'pekerjaan') || str_contains($joinedLower, 'unit'));

            if ($colMap === null && $looksLikeHeader) {
                $colMap = [];
                foreach ($row as $idx => $h) {
                    $hl = strtolower(trim($h));
                    if ($hl === '' || $hl === '-') continue;
                    if (str_contains($hl, 'nama') || $hl === 'name') $colMap['nama'] = $idx;
                    elseif (str_contains($hl, 'email') || str_contains($hl, 'surel')) $colMap['email'] = $idx;
                    elseif (str_contains($hl, 'pekerjaan') || str_contains($hl, 'kategori') || str_contains($hl, 'role') || str_contains($hl, 'jabatan')) $colMap['kategori'] = $idx;
                    elseif (str_contains($hl, 'unit') || str_contains($hl, 'prodi') || str_contains($hl, 'departemen')) $colMap['unit'] = $idx;
                    elseif (str_contains($hl, 'telp') || str_contains($hl, 'hp') || str_contains($hl, 'phone') || str_contains($hl, 'wa')) $colMap['phone'] = $idx;
                }
                continue;
            }

            $emailIdx = $colMap['email'] ?? null;
            if ($emailIdx === null) {
                foreach ($row as $idx => $cell) {
                    if (filter_var($cell, FILTER_VALIDATE_EMAIL)) {
                        $emailIdx = $idx;
                        break;
                    }
                }
            }

            $email = $emailIdx !== null ? strtolower(trim($row[$emailIdx] ?? '')) : '';
            if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! str_ends_with($email, '@mail.ugm.ac.id')) {
                if (count(array_filter($row)) <= 2 || str_contains($joinedLower, 'daftar') || str_contains($joinedLower, 'data ')) {
                    continue;
                }
                $skippedInvalid++;
                continue;
            }

            if ($colMap !== null) {
                $nama   = isset($colMap['nama']) ? trim($row[$colMap['nama']] ?? '') : '';
                $unit   = isset($colMap['unit']) ? trim($row[$colMap['unit']] ?? '') : '';
                $noTelp = isset($colMap['phone']) ? trim($row[$colMap['phone']] ?? '') : '';
                $katRaw = isset($colMap['kategori']) ? strtolower(trim($row[$colMap['kategori']] ?? '')) : '';
            } else {
                if ($emailIdx === 2) {
                    $nama   = trim($row[1] ?? '');
                    $katRaw = strtolower(trim($row[3] ?? ''));
                    $unit   = trim($row[4] ?? '');
                    $noTelp = trim($row[5] ?? '');
                } else {
                    $nama   = trim($row[0] ?? '');
                    $katRaw = strtolower(trim($row[2] ?? ''));
                    $unit   = trim($row[3] ?? '');
                    $noTelp = trim($row[4] ?? '');
                }
            }

            if (! $nama || mb_strlen($nama) > 150) {
                $skippedInvalid++;
                continue;
            }

            if (isset($existingEmails[$email])) {
                $skippedDuplicate++;
                continue;
            }

            $noTelpDigits = preg_replace('/[^0-9]/', '', $noTelp);
            if ($noTelpDigits !== '') {
                if (strlen($noTelpDigits) < 8 || strlen($noTelpDigits) > 13) {
                    $skippedInvalid++;
                    continue;
                }
                if (isset($existingPhones[$noTelpDigits])) {
                    $skippedDuplicate++;
                    continue;
                }
            }

            // Tentukan kategori: dukung "Tenaga Didik", "Tenaga Kependidikan", "Tendik", atau infer dari unit kerja
            $unitLower = strtolower($unit);
            $isTendikUnit = in_array($unitLower, array_map('strtolower', $tendikUnits), true);
            $isDosenUnit  = in_array($unitLower, array_map('strtolower', $dosenUnits), true);

            if ($katRaw !== '') {
                $isTendikKat = str_contains($katRaw, 'tendik') || str_contains($katRaw, 'kependidikan') || str_contains($katRaw, 'tenaga didik');
                $kategori = $isTendikKat ? 'tendik' : 'dosen';
            } else {
                $kategori = $isTendikUnit ? 'tendik' : 'dosen';
            }

            // Validasi kecocokan unit kerja dengan pekerjaan
            if ($kategori === 'tendik' && $isDosenUnit) {
                $skippedInvalid++;
                continue;
            }
            if ($kategori === 'dosen' && $isTendikUnit) {
                $skippedInvalid++;
                continue;
            }

            $resolvedUnit = $unit ?: ($kategori === 'tendik' ? 'Akademik' : 'Teknologi Rekayasa Perangkat Lunak');

            User::create([
                'nip'        => null,
                'nama'       => $nama,
                'email'      => $email,
                'pekerjaan'  => $kategori === 'dosen' ? 'Dosen' : 'Tenaga Kependidikan',
                'unit_kerja' => $resolvedUnit,
                'no_telp'    => $noTelpDigits !== '' ? $noTelpDigits : null,
                'kategori'   => $kategori,
                'role'       => 'user',
            ]);

            $existingEmails[$email] = true;
            if ($noTelpDigits !== '') {
                $existingPhones[$noTelpDigits] = true;
            }
            $imported++;
        }

        $msg = "Berhasil mengimpor {$imported} akun sivitas baru dari CSV.";
        if ($skippedDuplicate > 0) {
            $msg .= " ({$skippedDuplicate} baris duplikat dilewati)";
        }
        if ($skippedInvalid > 0) {
            $msg .= " ({$skippedInvalid} baris tidak valid dilewati)";
        }

        if ($imported > 0) {
            \App\Services\AdminActivityLogger::log(
                'Impor CSV Akun Sivitas',
                "Mengimpor {$imported} akun sivitas via CSV."
            );
        }

        return redirect()->route('admin.akun.index', ['tab' => 'all'])
            ->with($imported > 0 ? 'success' : 'info', $msg);
    }

    public function destroy($id)
    {
        $user = User::where('role', 'user')->find($id);

        if ($user) {
            $deletedName = $user->nama;
            $deletedEmail = $user->email;
            \App\Models\Partisipasi::where('id_user', $user->id_user)->delete();
            $user->delete();

            \App\Services\AdminActivityLogger::log(
                'Hapus Akun Sivitas',
                'Menghapus akun sivitas: ' . $deletedName . ' (' . $deletedEmail . ').'
            );
        }

        return redirect()->route('admin.akun.index')
            ->with('success', 'Akun sivitas dan data partisipasinya berhasil dihapus dari sistem.');
    }
}

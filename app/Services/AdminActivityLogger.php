<?php

namespace App\Services;

use App\Models\AdminActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AdminActivityLogger
{
    /**
     * Ambil inisial dasar dari nama (huruf pertama kata 1 + huruf pertama kata 2).
     */
    public static function baseInitials(?string $name): string
    {
        $parts = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
        if (empty($parts)) {
            return 'AD';
        }
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 1));
        }
        return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
    }

    /**
     * Hitung kode admin dinamis (mis. RF, RF2, RF3) yang permanen meskipun ada admin lain dihapus.
     */
    public static function resolveAdminCode(?User $user): string
    {
        if (! $user) {
            return 'ADM';
        }

        // Jika admin ini sudah pernah tercatat di log, pertahankan kode yang sama selamanya
        if (Schema::hasTable('admin_activity_logs')) {
            $existingCode = AdminActivityLog::where('id_user', $user->id_user)->value('admin_code');
            if ($existingCode) {
                return $existingCode;
            }
        }

        $base = self::baseInitials($user->nama);

        $usedCodes = [];
        if (Schema::hasTable('admin_activity_logs')) {
            $usedCodes = AdminActivityLog::where('admin_code', 'like', $base . '%')
                ->pluck('admin_code')
                ->unique()
                ->all();
        }

        $admins = User::whereIn('role', ['master_admin', 'admin'])
            ->where('id_user', '<', $user->id_user)
            ->orderBy('id_user', 'asc')
            ->get(['id_user', 'nama']);

        foreach ($admins as $adm) {
            if (self::baseInitials($adm->nama) === $base) {
                $admCode = Schema::hasTable('admin_activity_logs')
                    ? (AdminActivityLog::where('id_user', $adm->id_user)->value('admin_code') ?? null)
                    : null;
                if ($admCode) {
                    $usedCodes[] = $admCode;
                }
            }
        }

        $usedSet = array_flip($usedCodes);
        if (! isset($usedSet[$base])) {
            return $base;
        }

        $suffix = 2;
        while (isset($usedSet[$base . $suffix])) {
            $suffix++;
        }

        return $base . $suffix;
    }

    /**
     * Catat aktivitas admin ke database secara terintegrasi.
     */
    public static function log(string $action, string $description, string $status = 'Tersimpan', ?User $actor = null): void
    {
        try {
            if (! Schema::hasTable('admin_activity_logs')) {
                return;
            }

            $user = $actor ?? Auth::user();
            if (! $user) {
                return;
            }

            $adminCode = self::resolveAdminCode($user);
            $seq = AdminActivityLog::where('id_user', $user->id_user)->count() + 1;
            $logCode = $adminCode . '-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);

            AdminActivityLog::create([
                'id_user'     => $user->id_user,
                'admin_code'  => $adminCode,
                'log_code'    => $logCode,
                'admin_name'  => $user->nama ?? 'Admin',
                'admin_email' => $user->email ?? null,
                'action'      => $action,
                'description' => $description,
                'status'      => $status,
                'created_at'  => now(),
            ]);
        } catch (\Throwable $e) {
            // Jangan gagalkan aksi utama bila pencatatan log mengalami kendala
        }
    }
}

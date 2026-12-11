<?php

namespace App\Http\Controllers;

use App\Models\DailyQuota;
use Carbon\Carbon;
use Illuminate\Http\Request;

class QuotaController extends Controller
{
    private const DAYS_SHOWN = 30;

    /**
     * Daftar kuota untuk 30 hari ke depan.
     */
    public function index()
    {
        $start = Carbon::today();
        $end = $start->copy()->addDays(self::DAYS_SHOWN - 1);

        $quotas = DailyQuota::whereDate('date', '>=', $start)
            ->whereDate('date', '<=', $end)
            ->orderBy('date')
            ->get()
            ->keyBy(fn ($quota) => Carbon::parse($quota->date)->toDateString());

        $days = collect(range(0, self::DAYS_SHOWN - 1))->map(function ($offset) use ($start, $quotas) {
            $date = $start->copy()->addDays($offset);
            $quota = $quotas->get($date->toDateString());

            return [
                'date' => $date,
                'quota' => $quota,
                'capacity' => $quota ? (int) $quota->capacity : null,
                'used' => $quota ? (int) $quota->used : 0,
            ];
        });

        $missing = $days->whereNull('quota')->count();

        return view('quotas.index', compact('days', 'missing'));
    }

    /**
     * Membuat kuota untuk hari-hari yang belum punya kuota.
     */
    public function generate(Request $request)
    {
        $data = $request->validate([
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
        ], [
            'capacity.required' => 'Kapasitas harian wajib diisi.',
            'capacity.min' => 'Kapasitas harian minimal 1.',
            'capacity.max' => 'Kapasitas harian maksimal 1000.',
        ]);

        $start = Carbon::today();
        $created = 0;

        for ($offset = 0; $offset < self::DAYS_SHOWN; $offset++) {
            $date = $start->copy()->addDays($offset)->toDateString();

            if (! DailyQuota::whereDate('date', $date)->exists()) {
                DailyQuota::create([
                    'date' => $date,
                    'capacity' => $data['capacity'],
                    'used' => 0,
                ]);
                $created++;
            }
        }

        $message = $created > 0
            ? "Kuota untuk {$created} hari berhasil dibuat."
            : 'Semua hari dalam 30 hari ke depan sudah punya kuota.';

        return back()->with('success', $message);
    }

    /**
     * Mengubah kapasitas satu tanggal. Kapasitas 0 berarti toko tutup.
     */
    public function update(Request $request, string $date)
    {
        abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1, 404);

        $data = $request->validate([
            'capacity' => ['required', 'integer', 'min:0', 'max:1000'],
        ], [
            'capacity.required' => 'Kapasitas wajib diisi. Isi 0 untuk menutup hari itu.',
            'capacity.max' => 'Kapasitas maksimal 1000.',
        ]);

        $day = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        $label = $day->locale('id')->translatedFormat('l, j F');

        if ($day->lt(Carbon::today())) {
            return back()->with('error', 'Kuota untuk tanggal yang sudah lewat tidak bisa diubah.');
        }

        $quota = DailyQuota::whereDate('date', $day)->first();
        $capacity = (int) $data['capacity'];

        if ($quota && $capacity > 0 && $capacity < (int) $quota->used) {
            return back()->with('error', "Kapasitas {$label} tidak boleh lebih kecil dari yang sudah terisi ({$quota->used}).");
        }

        if ($quota) {
            $quota->update(['capacity' => $capacity]);
        } else {
            DailyQuota::create([
                'date' => $day->toDateString(),
                'capacity' => $capacity,
                'used' => 0,
            ]);
        }

        $message = $capacity === 0
            ? "{$label} ditandai tutup. Agen tidak akan menerima pesanan baru untuk hari itu."
            : "Kuota {$label} disimpan: {$capacity}.";

        return back()->with('success', $message);
    }
}
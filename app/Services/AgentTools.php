<?php

namespace App\Services;

use App\Models\AgentLog;
use App\Models\Approval;
use App\Models\Customer;
use App\Models\DailyQuota;
use App\Models\Menu;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tool yang dapat dipanggil agen.
 * Model hanya meminta tool dijalankan; eksekusi dan validasi dilakukan di sini.
 */
class AgentTools
{
    /** Jenis pesan yang boleh diteruskan ke pemilik. */
    private const FORWARD_TYPES = [
        'keluhan' => 'Keluhan',
        'diskon' => 'Permintaan diskon',
        'pesanan_custom' => 'Pesanan custom',
        'lainnya' => 'Pertanyaan lain',
    ];

    public function __construct(private Customer $customer)
    {
    }

    /**
     * Deklarasi tool dalam format function calling Gemini.
     */
    public static function declarations(): array
    {
        $itemsSchema = [
            'type' => 'array',
            'description' => 'Daftar menu yang dipesan.',
            'items' => [
                'type' => 'object',
                'properties' => [
                    'menu' => ['type' => 'string', 'description' => 'Nama menu persis seperti di daftar menu.'],
                    'jumlah' => ['type' => 'integer', 'description' => 'Jumlah yang dipesan.'],
                ],
                'required' => ['menu', 'jumlah'],
            ],
        ];

        return [
            [
                'name' => 'cek_menu',
                'description' => 'Mengambil daftar menu yang tersedia beserta harga, satuan, dan deskripsinya dari database toko.',
            ],
            [
                'name' => 'cek_kuota',
                'description' => 'Mengecek sisa kapasitas produksi toko pada tanggal tertentu.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'tanggal' => ['type' => 'string', 'description' => 'Tanggal ambil/antar, format YYYY-MM-DD.'],
                    ],
                    'required' => ['tanggal'],
                ],
            ],
            [
                'name' => 'hitung_total',
                'description' => 'Menghitung subtotal, ongkir, dan total harga pesanan berdasarkan harga di database.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'items' => $itemsSchema,
                        'diantar' => ['type' => 'boolean', 'description' => 'true kalau diantar ke alamat, false kalau ambil sendiri.'],
                    ],
                    'required' => ['items', 'diantar'],
                ],
            ],
            [
                'name' => 'buat_draf_pesanan',
                'description' => 'Membuat draf pesanan yang MENUNGGU PERSETUJUAN pemilik toko. Panggil hanya setelah pembeli mengonfirmasi ringkasan pesanan.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'nama_pembeli' => ['type' => 'string', 'description' => 'Nama pembeli.'],
                        'tanggal' => ['type' => 'string', 'description' => 'Tanggal ambil/antar, format YYYY-MM-DD.'],
                        'items' => $itemsSchema,
                        'diantar' => ['type' => 'boolean', 'description' => 'true kalau diantar, false kalau ambil sendiri.'],
                        'alamat' => ['type' => 'string', 'description' => 'Alamat antar. Kosongkan kalau ambil sendiri.'],
                        'catatan' => ['type' => 'string', 'description' => 'Catatan tambahan dari pembeli (opsional).'],
                    ],
                    'required' => ['nama_pembeli', 'tanggal', 'items', 'diantar'],
                ],
            ],
            [
                'name' => 'cek_status_pesanan',
                'description' => 'Mengecek status pesanan terakhir milik pembeli ini (menunggu konfirmasi, menunggu pembayaran, lunas, dan seterusnya).',
            ],
            [
                'name' => 'teruskan_ke_pemilik',
                'description' => 'Mencatat pesan pembeli untuk dibalas langsung oleh pemilik toko: keluhan, permintaan diskon, pesanan custom, atau pertanyaan yang tidak bisa dijawab dari data toko.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'jenis' => [
                            'type' => 'string',
                            'description' => 'Jenis pesan: keluhan, diskon, pesanan_custom, atau lainnya.',
                        ],
                        'ringkasan' => [
                            'type' => 'string',
                            'description' => 'Ringkasan singkat permintaan atau keluhan pembeli, dalam satu sampai dua kalimat.',
                        ],
                    ],
                    'required' => ['jenis', 'ringkasan'],
                ],
            ],
        ];
    }

    /**
     * Menjalankan tool berdasarkan nama yang diminta model.
     */
    public function run(string $name, array $args): array
    {
        return match ($name) {
            'cek_menu' => $this->cekMenu(),
            'cek_kuota' => $this->cekKuota($args['tanggal'] ?? ''),
            'hitung_total' => $this->hitungTotal($args['items'] ?? [], (bool) ($args['diantar'] ?? false)),
            'buat_draf_pesanan' => $this->buatDrafPesanan($args),
            'cek_status_pesanan' => $this->cekStatusPesanan(),
            'teruskan_ke_pemilik' => $this->teruskanKePemilik((string) ($args['jenis'] ?? 'lainnya'), (string) ($args['ringkasan'] ?? '')),
            default => ['error' => "Tool {$name} tidak dikenal."],
        };
    }

    private function cekMenu(): array
    {
        return [
            'menu' => Menu::where('is_available', true)
                ->get(['name', 'price', 'unit', 'description'])
                ->toArray(),
        ];
    }

    private function cekKuota(string $tanggal): array
    {
        $date = $this->parseDate($tanggal);
        if (is_string($date)) {
            return ['error' => $date];
        }

        $quota = DailyQuota::whereDate('date', $date)->first();
        if (! $quota) {
            return [
                'tanggal' => $date->toDateString(),
                'tersedia' => false,
                'keterangan' => 'Toko belum membuka pesanan untuk tanggal ini.',
            ];
        }

        return [
            'tanggal' => $date->toDateString(),
            'tersedia' => $quota->remaining() > 0,
            'kapasitas' => $quota->capacity,
            'terpakai' => $quota->used,
            'sisa' => $quota->remaining(),
        ];
    }

    private function hitungTotal(array $items, bool $diantar): array
    {
        $resolved = $this->resolveItems($items);
        if (isset($resolved['error'])) {
            return $resolved;
        }

        $shipping = $diantar ? $this->shippingFee() : 0;

        return [
            'rincian' => $resolved['lines'],
            'subtotal' => $resolved['subtotal'],
            'ongkir' => $shipping,
            'total' => $resolved['subtotal'] + $shipping,
            'jumlah_item' => $resolved['quantity'],
        ];
    }

    private function buatDrafPesanan(array $args): array
    {
        $date = $this->parseDate($args['tanggal'] ?? '');
        if (is_string($date)) {
            return ['error' => $date];
        }

        $resolved = $this->resolveItems($args['items'] ?? []);
        if (isset($resolved['error'])) {
            return $resolved;
        }

        $quota = DailyQuota::whereDate('date', $date)->first();
        if (! $quota || $quota->remaining() < $resolved['quantity']) {
            return [
                'error' => 'Kuota tanggal ' . $date->toDateString() . ' tidak cukup. Sisa: ' . ($quota?->remaining() ?? 0) . ' item.',
            ];
        }

        $diantar = (bool) ($args['diantar'] ?? false);
        $alamat = trim((string) ($args['alamat'] ?? ''));
        if ($diantar && $alamat === '') {
            return ['error' => 'Alamat antar belum diisi. Tanyakan alamat ke pembeli.'];
        }

        $shipping = $diantar ? $this->shippingFee() : 0;
        $total = $resolved['subtotal'] + $shipping;

        $order = DB::transaction(function () use ($args, $date, $resolved, $diantar, $alamat, $shipping, $total) {
            $this->customer->update([
                'name' => $args['nama_pembeli'] ?? $this->customer->name,
                'address' => $diantar ? $alamat : $this->customer->address,
            ]);

            $order = Order::create([
                'code' => $this->generateCode(),
                'customer_id' => $this->customer->id,
                'delivery_date' => $date->toDateString(),
                'address' => $diantar ? $alamat : null,
                'subtotal' => $resolved['subtotal'],
                'shipping_fee' => $shipping,
                'total' => $total,
                'status' => 'menunggu_persetujuan',
                'notes' => $args['catatan'] ?? null,
            ]);

            foreach ($resolved['lines'] as $line) {
                $order->items()->create([
                    'menu_id' => $line['menu_id'],
                    'quantity' => $line['jumlah'],
                    'price' => $line['harga'],
                    'subtotal' => $line['subtotal'],
                ]);
            }

            // Pesanan belum mengikat sampai pemilik menyetujui (human-in-the-loop)
            Approval::create([
                'order_id' => $order->id,
                'action' => 'terima_pesanan',
                'summary' => $this->summary($order, $resolved['lines']),
                'payload' => ['order_code' => $order->code],
                'status' => 'menunggu',
            ]);

            return $order;
        });

        return [
            'order_id' => $order->id,
            'kode_pesanan' => $order->code,
            'status' => 'menunggu_persetujuan_pemilik',
            'total' => $total,
            'instruksi' => 'Beri tahu pembeli bahwa pesanan sudah dicatat dan sedang menunggu konfirmasi pemilik toko. Jangan katakan pesanan sudah pasti diterima.',
        ];
    }

    private function cekStatusPesanan(): array
    {
        $orders = $this->customer->orders()
            ->with('items.menu')
            ->latest('id')
            ->take(3)
            ->get();

        if ($orders->isEmpty()) {
            return ['pesanan' => [], 'keterangan' => 'Pembeli ini belum punya pesanan.'];
        }

        return [
            'pesanan' => $orders->map(fn (Order $o) => [
                'kode_pesanan' => $o->code,
                'tanggal' => $o->delivery_date->toDateString(),
                'status' => self::statusLabel($o->status),
                'total' => $o->total,
                'isi' => $o->items->map(fn ($i) => $i->quantity . ' ' . ($i->menu->unit ?? '') . ' ' . ($i->menu->name ?? ''))->implode(', '),
            ])->all(),
        ];
    }

    /**
     * Mencatat pesan pembeli untuk dibalas langsung oleh pemilik toko.
     */
    private function teruskanKePemilik(string $jenis, string $ringkasan): array
    {
        $ringkasan = trim($ringkasan);
        if ($ringkasan === '') {
            return ['error' => 'Ringkasan pesan belum diisi.'];
        }

        $label = self::FORWARD_TYPES[$jenis] ?? self::FORWARD_TYPES['lainnya'];
        $pembeli = $this->customer->name ?: $this->customer->phone;

        AgentLog::create([
            'customer_id' => $this->customer->id,
            'type' => 'eskalasi',
            'message' => "{$label} dari {$pembeli} ({$this->customer->phone}): {$ringkasan}",
        ]);

        return [
            'diteruskan' => true,
            'instruksi' => 'Sampaikan ke pembeli bahwa pesannya sudah diteruskan ke pemilik toko dan pemilik akan membalas langsung. Jangan menjanjikan hasilnya, misalnya diskon pasti diberikan.',
        ];
    }

    /**
     * Label status pesanan untuk ditampilkan ke pembeli dan pemilik.
     */
    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'menunggu_persetujuan' => 'Menunggu konfirmasi pemilik toko',
            'menunggu_pembayaran' => 'Sudah dikonfirmasi, menunggu pembayaran',
            'menunggu_verifikasi' => 'Bukti bayar sedang dicek pemilik toko',
            'lunas' => 'Lunas, masuk jadwal produksi',
            'diproduksi' => 'Sedang dibuat',
            'selesai' => 'Selesai',
            'ditolak' => 'Tidak dapat diterima pemilik toko',
            'dibatalkan' => 'Dibatalkan',
            default => $status,
        };
    }

    /**
     * Mencocokkan item pesanan dengan menu aktif dan menghitung harga dari database.
     */
    private function resolveItems(array $items): array
    {
        if (empty($items)) {
            return ['error' => 'Belum ada menu yang dipesan.'];
        }

        $lines = [];
        $subtotal = 0;
        $quantity = 0;

        foreach ($items as $item) {
            $name = trim((string) ($item['menu'] ?? ''));
            $qty = (int) ($item['jumlah'] ?? 0);

            if ($qty < 1) {
                return ['error' => "Jumlah untuk {$name} tidak valid."];
            }

            $menu = Menu::where('is_available', true)
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->first()
                ?? Menu::where('is_available', true)
                    ->where('name', 'like', '%' . $name . '%')
                    ->first();

            if (! $menu) {
                return ['error' => "Menu '{$name}' tidak ditemukan. Panggil cek_menu untuk melihat nama menu yang benar."];
            }

            $lineTotal = $menu->price * $qty;
            $lines[] = [
                'menu_id' => $menu->id,
                'menu' => $menu->name,
                'jumlah' => $qty,
                'satuan' => $menu->unit,
                'harga' => $menu->price,
                'subtotal' => $lineTotal,
            ];
            $subtotal += $lineTotal;
            $quantity += $qty;
        }

        return ['lines' => $lines, 'subtotal' => $subtotal, 'quantity' => $quantity];
    }

    /**
     * Mengubah teks tanggal menjadi Carbon.
     * Mengembalikan pesan error (string) bila format salah atau melanggar batas minimal pemesanan.
     */
    private function parseDate(string $tanggal): Carbon|string
    {
        try {
            $date = Carbon::parse($tanggal, 'Asia/Jakarta')->startOfDay();
        } catch (\Throwable) {
            return "Format tanggal '{$tanggal}' tidak dikenali. Gunakan YYYY-MM-DD.";
        }

        $minDays = $this->minDaysAhead();
        $earliest = now('Asia/Jakarta')->startOfDay()->addDays($minDays);

        if ($date->lt($earliest)) {
            return $minDays === 0
                ? 'Tanggal ' . $date->toDateString() . ' sudah lewat.'
                : "Pesanan minimal H-{$minDays}. Tanggal paling cepat: " . $earliest->toDateString() . '.';
        }

        return $date;
    }

    private function shippingFee(): int
    {
        return (int) config('wagent.shipping_fee', 10000);
    }

    private function minDaysAhead(): int
    {
        return (int) config('wagent.min_days_ahead', 1);
    }

    private function generateCode(): string
    {
        $today = now('Asia/Jakarta');
        $count = Order::whereDate('created_at', $today->toDateString())->count() + 1;

        return 'ORD-' . $today->format('Ymd') . '-' . str_pad((string) $count, 3, '0', STR_PAD_LEFT);
    }

    private function summary(Order $order, array $lines): string
    {
        $items = collect($lines)
            ->map(fn ($l) => "{$l['jumlah']} {$l['satuan']} {$l['menu']}")
            ->implode(', ');

        $tujuan = $order->address ? "antar ke {$order->address}" : 'ambil sendiri';

        return "Pesanan baru {$order->code} dari {$this->customer->name} ({$this->customer->phone}): {$items}. "
            . 'Tanggal ' . $order->delivery_date->format('d-m-Y') . ", {$tujuan}. "
            . 'Total Rp' . number_format($order->total, 0, ',', '.') . '.';
    }
}
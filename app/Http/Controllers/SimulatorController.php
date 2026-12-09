<?php

namespace App\Http\Controllers;

use App\Models\AgentLog;
use App\Models\Customer;
use App\Services\GeminiAgent;
use Illuminate\Http\Request;

/**
 * Halaman simulasi chat WhatsApp.
 * Dipakai untuk demo: pembeli chat di sini, agen menjawab dengan tool calling,
 * dan notifikasi dari pemilik (setelah menyetujui/menolak) ikut muncul.
 */
class SimulatorController extends Controller
{
    public function index()
    {
        return view('dashboard.simulator');
    }

    // Ambil isi percakapan seorang pembeli dari log agen
    public function messages(Request $request)
    {
        $phone = $request->validate(['phone' => ['required', 'string', 'max:20']])['phone'];

        $customer = Customer::where('phone', $phone)->first();
        if (! $customer) {
            return response()->json(['messages' => []]);
        }

        $messages = AgentLog::where('customer_id', $customer->id)
            ->whereIn('type', ['pesan_masuk', 'balasan', 'notifikasi'])
            ->orderBy('id')
            ->get()
            ->map(fn (AgentLog $log) => [
                'id' => $log->id,
                'from' => $log->type === 'pesan_masuk' ? 'buyer' : 'agent',
                'type' => $log->type,
                'text' => $log->message,
                'time' => $log->created_at->format('H:i'),
            ]);

        return response()->json(['messages' => $messages]);
    }

    // Pembeli mengirim pesan, agen menjawab
    public function send(Request $request, GeminiAgent $agent)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        // Agen bisa butuh beberapa panggilan ke Gemini, beri waktu lebih lama
        set_time_limit(120);

        try {
            $reply = $agent->chat($data['phone'], $data['message']);

            return response()->json(['ok' => true, 'reply' => $reply]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'error' => 'Agen gagal menjawab: ' . $e->getMessage(),
            ], 500);
        }
    }

    // Hapus ingatan percakapan agen untuk pembeli ini (riwayat log tetap ada)
    public function reset(Request $request, GeminiAgent $agent)
    {
        $phone = $request->validate(['phone' => ['required', 'string', 'max:20']])['phone'];

        $agent->reset($phone);

        return response()->json(['ok' => true]);
    }
}
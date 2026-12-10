<?php

namespace App\Http\Controllers;

use App\Models\AgentLog;
use App\Models\Customer;
use App\Services\GeminiAgent;
use App\Services\PaymentProofService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Simulasi chat WhatsApp untuk pengujian dan demo.
 * Pesan teks dilayani agen; foto dianggap bukti transfer.
 */
class SimulatorController extends Controller
{
    public function index()
    {
        return view('dashboard.simulator');
    }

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
                'image' => isset($log->input['image']) ? Storage::url($log->input['image']) : null,
                'time' => $log->created_at->format('H:i'),
            ]);

        return response()->json(['messages' => $messages]);
    }

    public function send(Request $request, GeminiAgent $agent, PaymentProofService $payments)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'message' => ['nullable', 'string', 'max:1000', 'required_without:image'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        set_time_limit(120);

        try {
            if ($request->hasFile('image')) {
                $customer = Customer::firstOrCreate(['phone' => $data['phone']]);
                $path = $request->file('image')->store('payment-proofs', 'public');
                $reply = $payments->handle($customer, $path, $data['message'] ?? null);
            } else {
                $reply = $agent->chat($data['phone'], $data['message']);
            }

            return response()->json(['ok' => true, 'reply' => $reply]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'error' => 'Agen gagal menjawab: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function reset(Request $request, GeminiAgent $agent)
    {
        $phone = $request->validate(['phone' => ['required', 'string', 'max:20']])['phone'];

        $agent->reset($phone);

        return response()->json(['ok' => true]);
    }
}
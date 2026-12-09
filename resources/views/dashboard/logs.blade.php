@extends('layouts.app')

@section('title', 'Log Agen')

@section('content')
    @php
        $logColors = [
            'pesan_masuk' => 'bg-blue-100 text-blue-800',
            'tool_call' => 'bg-purple-100 text-purple-800',
            'tool_result' => 'bg-indigo-100 text-indigo-800',
            'balasan' => 'bg-green-100 text-green-800',
            'persetujuan' => 'bg-yellow-100 text-yellow-800',
            'notifikasi' => 'bg-teal-100 text-teal-800',
            'eskalasi' => 'bg-red-100 text-red-800',
        ];
    @endphp

    <h1 class="text-2xl font-bold mb-1">🤖 Log Keputusan Agen</h1>
    <p class="text-gray-500 mb-6">Setiap pesan, tool yang dipanggil agen, dan keputusan pemilik tercatat di sini.</p>

    <div class="bg-white rounded-xl border overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-gray-500">
                <tr>
                    <th class="px-4 py-3">Waktu</th>
                    <th class="px-4 py-3">Pembeli</th>
                    <th class="px-4 py-3">Jenis</th>
                    <th class="px-4 py-3">Detail</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($logs as $log)
                    <tr class="align-top">
                        <td class="px-4 py-3 whitespace-nowrap text-gray-500">{{ $log->created_at->format('d-m H:i:s') }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $log->customer?->name ?? $log->customer?->phone ?? '-' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $logColors[$log->type] ?? 'bg-gray-100 text-gray-700' }}">{{ $log->type }}</span>
                            @if ($log->tool_name)
                                <div class="mt-1"><code class="text-purple-700">{{ $log->tool_name }}()</code></div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($log->message)
                                <p class="whitespace-pre-line">{{ \Illuminate\Support\Str::limit($log->message, 300) }}</p>
                            @endif
                            @if ($log->input)
                                <p class="text-xs text-gray-500 mt-1">Input:
                                    <code>{{ \Illuminate\Support\Str::limit(json_encode($log->input, JSON_UNESCAPED_UNICODE), 200) }}</code></p>
                            @endif
                            @if ($log->output)
                                <p class="text-xs text-gray-500 mt-1">Hasil:
                                    <code>{{ \Illuminate\Support\Str::limit(json_encode($log->output, JSON_UNESCAPED_UNICODE), 200) }}</code></p>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-gray-500">Belum ada log.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
@extends('layouts.app')

@section('content')
<h1 class="h3 mb-3">Ajuan Saya</h1>
<table class="table table-bordered table-sm bg-white">
    <tr><th>Data</th><th>Versi</th><th>Nilai (USD)</th><th>Status</th><th>Alasan tolak</th><th>Aksi</th></tr>
    @forelse ($rows as $row)
        <tr>
            <td>{{ $row->partner }}, HS {{ $row->hs_code }}, {{ $row->year }}, {{ ucfirst($row->flow) }} ({{ $row->source }})</td>
            <td>{{ $row->version_no }}</td>
            <td class="text-end">{{ number_format($row->value_usd, 0, ',', '.') }}</td>
            <td>{{ $row->status }}</td>
            <td>{{ $row->rejection_reason ?? '-' }}</td>
            <td>
                <a href="{{ route('data.history', $row->id) }}">Riwayat</a>
                @if ($row->status === 'rejected')
                    | <a href="{{ route('operator.edit', $row->id) }}">Perbaiki</a>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-center">Belum ada ajuan.</td></tr>
    @endforelse
</table>
{{ $rows->links('pagination::bootstrap-5') }}
@endsection

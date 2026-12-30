@extends('layouts.app')

@section('content')
<h1 class="h3 mb-3">Antrian Verifikasi</h1>
<table class="table table-bordered table-sm bg-white align-middle">
    <tr><th>Data</th><th>Pengaju</th><th>Nilai terbit</th><th>Nilai diajukan</th><th>Keputusan</th></tr>
    @forelse ($rows as $row)
        <tr>
            <td>{{ $row->partner }}, HS {{ $row->hs_code }}, {{ $row->year }}, {{ ucfirst($row->flow) }} ({{ $row->source }})<br>
                <a href="{{ route('data.history', $row->id) }}">Riwayat</a></td>
            <td>{{ $row->submitter }}</td>
            <td class="text-end">{{ $row->published_value === null ? '-' : number_format($row->published_value, 0, ',', '.') }}</td>
            <td class="text-end"><b>{{ number_format($row->value_usd, 0, ',', '.') }}</b></td>
            <td>
                <form method="POST" action="{{ route('verifikator.approve', $row->version_id) }}" class="mb-2">
                    @csrf
                    <button class="btn btn-success btn-sm">Setujui</button>
                </form>
                <form method="POST" action="{{ route('verifikator.reject', $row->version_id) }}" class="d-flex gap-1">
                    @csrf
                    <input class="form-control form-control-sm" name="reason" placeholder="Alasan penolakan" required minlength="5">
                    <button class="btn btn-danger btn-sm">Tolak</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-center">Tidak ada ajuan yang menunggu.</td></tr>
    @endforelse
</table>
{{ $rows->links('pagination::bootstrap-5') }}
@endsection

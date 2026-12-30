@extends('layouts.app')

@section('content')
<h1 class="h4">Riwayat: {{ $info->reporter }} - {{ $info->partner }}, HS {{ $info->hs_code }}, {{ $info->year }}, {{ ucfirst($info->flow) }} ({{ $info->source }})</h1>

<table class="table table-bordered table-sm bg-white mt-3">
    <tr><th>Versi</th><th>Nilai (USD)</th><th>Status</th><th>Diajukan</th><th>Diverifikasi</th><th>Alasan tolak</th></tr>
    @foreach ($versions as $v)
        <tr>
            <td>{{ $v->version_no }}</td>
            <td class="text-end">{{ number_format($v->value_usd, 0, ',', '.') }}</td>
            <td>{{ $v->status }}</td>
            <td>{{ $v->submitter }}<br><small>{{ $v->created_at }}</small></td>
            <td>{{ $v->checker ?? '-' }}<br><small>{{ $v->verified_at }}</small></td>
            <td>{{ $v->rejection_reason ?? '-' }}</td>
        </tr>
    @endforeach
</table>
@endsection

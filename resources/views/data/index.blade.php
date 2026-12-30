@extends('layouts.app')

@section('content')
<h1 class="h3 mb-3">Data Terpublikasi</h1>

<form class="row g-2 mb-3">
    <div class="col-md-3"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari mitra / HS / produk"></div>
    <div class="col-md-2"><input class="form-control" type="number" name="year" value="{{ request('year') }}" placeholder="Tahun"></div>
    <div class="col-md-2">
        <select class="form-select" name="flow">
            <option value="">Semua jenis</option>
            <option value="export" @selected(request('flow') === 'export')>Export</option>
            <option value="import" @selected(request('flow') === 'import')>Import</option>
        </select>
    </div>
    <div class="col-md-2">
        <select class="form-select" name="sort">
            <option value="year" @selected(request('sort') === 'year')>Urut tahun</option>
            <option value="partner" @selected(request('sort') === 'partner')>Urut mitra</option>
            <option value="value" @selected(request('sort') === 'value')>Urut nilai</option>
        </select>
    </div>
    <div class="col-md-2">
        <select class="form-select" name="dir">
            <option value="desc" @selected(request('dir') === 'desc')>Menurun</option>
            <option value="asc" @selected(request('dir') === 'asc')>Menaik</option>
        </select>
    </div>
    <div class="col-md-1"><button class="btn btn-dark w-100">Cari</button></div>
</form>

<table class="table table-bordered table-sm bg-white">
    <tr><th>Reporter</th><th>Mitra</th><th>HS</th><th>Tahun</th><th>Jenis</th><th>Nilai (USD)</th><th>Sumber</th>
        @if (auth()->user()->role !== 'viewer')<th>Aksi</th>@endif</tr>
    @forelse ($rows as $row)
        <tr>
            <td>{{ $row->reporter }}</td>
            <td>{{ $row->partner }}</td>
            <td title="{{ $row->description }}">{{ $row->hs_code }}</td>
            <td>{{ $row->year }}</td>
            <td>{{ ucfirst($row->flow) }}</td>
            <td class="text-end">{{ number_format($row->value_usd, 0, ',', '.') }}</td>
            <td>{{ $row->source }}</td>
            @if (auth()->user()->role !== 'viewer')
                <td>
                    <a href="{{ route('data.history', $row->id) }}">Riwayat</a>
                    @if (auth()->user()->role === 'operator')
                        | <a href="{{ route('operator.edit', $row->id) }}">Revisi</a>
                    @endif
                </td>
            @endif
        </tr>
    @empty
        <tr><td colspan="8" class="text-center">Tidak ada data.</td></tr>
    @endforelse
</table>
{{ $rows->links('pagination::bootstrap-5') }}
@endsection

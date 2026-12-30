@extends('layouts.app')

@section('content')
<div class="card mx-auto" style="max-width: 520px">
    <div class="card-body">
        @if ($record)
            <h1 class="h4">Ajukan Revisi</h1>
            <p>{{ $record->reporter }} - {{ $record->partner }}, HS {{ $record->hs_code }}, {{ $record->year }}, {{ ucfirst($record->flow) }} ({{ $record->source }})<br>
               Versi terakhir: <b>{{ number_format($latest->value_usd, 0, ',', '.') }}</b> ({{ $latest->status }})</p>
            <form method="POST" action="{{ route('operator.update', $record->id) }}">
                @csrf
                <input type="hidden" name="base_version_id" value="{{ $latest->id }}">
        @else
            <h1 class="h4">Input Data Baru</h1>
            <form method="POST" action="{{ route('operator.store') }}">
                @csrf
                @foreach (['reporter_id' => 'Reporter', 'partner_id' => 'Mitra'] as $name => $label)
                    <label class="form-label">{{ $label }}</label>
                    <select class="form-select mb-2" name="{{ $name }}" required>
                        <option value="">Pilih negara</option>
                        @foreach ($countries as $c)
                            <option value="{{ $c->id }}" @selected(old($name) == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                @endforeach

                <label class="form-label">Produk (HS)</label>
                <select class="form-select mb-2" name="product_id" required>
                    @foreach ($products as $p)
                        <option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->hs_code }} - {{ $p->description }}</option>
                    @endforeach
                </select>

                <label class="form-label">Tahun</label>
                <input class="form-control mb-2" type="number" name="year" value="{{ old('year', 2024) }}" required>

                <label class="form-label">Jenis</label>
                <select class="form-select mb-2" name="flow">
                    <option value="export" @selected(old('flow') === 'export')>Export</option>
                    <option value="import" @selected(old('flow') === 'import')>Import</option>
                </select>

                <label class="form-label">Sumber</label>
                <select class="form-select mb-2" name="source_id" required>
                    @foreach ($sources as $s)
                        <option value="{{ $s->id }}" @selected(old('source_id') == $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
        @endif
                <label class="form-label">Nilai (USD), angka saja tanpa titik</label>
                <input class="form-control mb-3" type="text" inputmode="numeric" name="value_usd" value="{{ old('value_usd') }}" required>
                <button class="btn btn-dark w-100">Ajukan</button>
            </form>
    </div>
</div>
@endsection

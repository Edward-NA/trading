<?php

namespace App\Http\Controllers;

use App\Services\TradeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TradeController extends Controller
{
    public function __construct(private TradeService $trade) {}

    // Data terpublikasi: pencarian, filter, sorting, pagination
    public function index(Request $request)
    {
        $sortable = ['partner' => 'p.name', 'year' => 'r.year', 'value' => 'v.value_usd'];
        $sort = $sortable[$request->query('sort')] ?? 'r.year';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $rows = $this->records()
            ->join('trade_record_versions as v', 'v.id', '=', 'r.published_version_id')
            ->addSelect('v.value_usd')
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('p.name', 'like', "%$s%")
                ->orWhere('pr.hs_code', 'like', "$s%")
                ->orWhere('pr.description', 'like', "%$s%")))
            ->when($request->query('year'), fn ($q, $y) => $q->where('r.year', $y))
            ->when($request->query('flow'), fn ($q, $f) => $q->where('r.flow', $f))
            ->orderBy($sort, $dir)->orderBy('r.id')
            ->paginate(10)->withQueryString();

        return view('data.index', compact('rows'));
    }

    public function history(int $record)
    {
        $info = $this->records()->where('r.id', $record)->first();
        abort_unless($info, 404);

        $versions = DB::table('trade_record_versions as v')
            ->join('users as s', 's.id', '=', 'v.submitted_by')
            ->leftJoin('users as c', 'c.id', '=', 'v.verified_by')
            ->where('v.trade_record_id', $record)
            ->orderBy('v.version_no')
            ->get(['v.*', 's.name as submitter', 'c.name as checker']);

        return view('data.history', compact('info', 'versions'));
    }

    public function create()
    {
        return view('operator.form', [
            'record' => null,
            'countries' => DB::table('countries')->orderBy('name')->get(),
            'products' => DB::table('products')->orderBy('hs_code')->get(),
            'sources' => DB::table('data_sources')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'reporter_id' => ['required', 'exists:countries,id'],
            'partner_id' => ['required', 'exists:countries,id', 'different:reporter_id'],
            'product_id' => ['required', 'exists:products,id'],
            'year' => ['required', 'integer', 'between:1990,2100'],
            'flow' => ['required', 'in:export,import'],
            'source_id' => ['required', 'exists:data_sources,id'],
            'value_usd' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ]);

        $value = (int) $data['value_usd'];
        unset($data['value_usd']);
        $this->trade->create($data, $value, $request->user()->id);

        return redirect()->route('operator.submissions')->with('ok', 'Data diajukan dan menunggu verifikasi.');
    }

    public function edit(int $record)
    {
        $info = $this->records()->where('r.id', $record)->first();
        abort_unless($info, 404);
        $latest = DB::table('trade_record_versions')->where('trade_record_id', $record)->orderByDesc('version_no')->first();

        return view('operator.form', ['record' => $info, 'latest' => $latest]);
    }

    public function update(Request $request, int $record)
    {
        $data = $request->validate([
            'value_usd' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'base_version_id' => ['required', 'integer'],
        ]);
        $this->trade->revise($record, (int) $data['base_version_id'], (int) $data['value_usd'], $request->user()->id);

        return redirect()->route('operator.submissions')->with('ok', 'Revisi diajukan dan menunggu verifikasi.');
    }

    public function submissions(Request $request)
    {
        $rows = $this->versions()
            ->where('v.submitted_by', $request->user()->id)
            ->orderByDesc('v.id')->paginate(10);

        return view('operator.submissions', compact('rows'));
    }

    public function queue()
    {
        $rows = $this->versions()
            ->leftJoin('trade_record_versions as old', 'old.id', '=', 'r.published_version_id')
            ->join('users as u', 'u.id', '=', 'v.submitted_by')
            ->addSelect('old.value_usd as published_value', 'u.name as submitter')
            ->where('v.status', 'pending')
            ->orderBy('v.id')->paginate(10);

        return view('verifikator.queue', compact('rows'));
    }

    public function approve(Request $request, int $version)
    {
        $this->trade->approve($version, $request->user()->id);

        return back()->with('ok', 'Data disetujui dan diterbitkan.');
    }

    public function reject(Request $request, int $version)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $this->trade->reject($version, $data['reason'], $request->user()->id);

        return back()->with('ok', 'Data ditolak.');
    }

    // Query dasar: identitas data beserta nama negara, produk, dan sumber
    private function records()
    {
        return DB::table('trade_records as r')
            ->join('countries as rep', 'rep.id', '=', 'r.reporter_id')
            ->join('countries as p', 'p.id', '=', 'r.partner_id')
            ->join('products as pr', 'pr.id', '=', 'r.product_id')
            ->join('data_sources as s', 's.id', '=', 'r.source_id')
            ->select('r.id', 'r.year', 'r.flow', 'rep.name as reporter', 'p.name as partner',
                'pr.hs_code', 'pr.description', 's.name as source');
    }

    private function versions()
    {
        return $this->records()
            ->join('trade_record_versions as v', 'v.trade_record_id', '=', 'r.id')
            ->addSelect('v.id as version_id', 'v.version_no', 'v.value_usd', 'v.status', 'v.rejection_reason');
    }
}

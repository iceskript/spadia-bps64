<?php

namespace App\Http\Controllers;

use App\Exports\LaporanExport;
use App\Models\Setting;
use App\Support\LaporanColumns;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LaporanController extends Controller
{
    private const FILTERS = [
        'tahun',
        'bulan',
        'bagian_id',
        'golongan',
        'jabatan_id',
        'pegawai_id',
        'jenis_perjalanan',
        'tahun_awal',
        'tahun_akhir',
    ];

    public function index(Request $request): View
    {
        [$jenis, $filters] = $this->reportParameters($request);
        $page = (int) $request->input('page', 1);
        $hash = hash('sha256', json_encode([$filters, $page], JSON_THROW_ON_ERROR));
        $data = Cache::remember(
            "laporan:{$jenis}:{$hash}",
            300,
            fn () => $this->buildQuery($jenis, $filters)->paginate(20)->withQueryString()
        );

        return view('laporan.index', compact('data', 'jenis', 'filters') + [
            'columns' => LaporanColumns::for($jenis),
            'jenisOptions' => LaporanColumns::types(),
            'bagians' => DB::table('bagian')->orderBy('nama')->get(['id', 'nama']),
            'jabatans' => DB::table('jabatan')->orderBy('nama')->get(['id', 'nama']),
            'pegawais' => DB::table('pegawai')->orderBy('nama')->get(['id', 'nama', 'nip']),
        ]);
    }

    public function exportPdf(Request $request)
    {
        [$jenis, $filters] = $this->reportParameters($request);
        $data = $this->buildQuery($jenis, $filters)->get();
        if ($data->isEmpty()) {
            return back()->with('error', 'Tidak ada data untuk filter tersebut');
        }

        return Pdf::loadView('laporan.pdf', [
            'data' => $data,
            'jenis' => $jenis,
            'filters' => $filters,
            'columns' => LaporanColumns::for($jenis),
            'title' => LaporanColumns::types()[$jenis],
            'institutionName' => Setting::get('nama_instansi') ?: config('app.name'),
            'activeFilters' => $this->activeFilters($filters),
            'totals' => $this->reportTotals($data),
            'printedAt' => now(),
        ])->setPaper('a4', 'landscape')->download('laporan.pdf');
    }

    public function exportXls(Request $request): BinaryFileResponse|RedirectResponse
    {
        [$jenis, $filters] = $this->reportParameters($request);
        $data = $this->buildQuery($jenis, $filters)->get();
        if ($data->isEmpty()) {
            return back()->with('error', 'Tidak ada data untuk filter tersebut');
        }

        return Excel::download(new LaporanExport($data, $jenis), 'laporan.xlsx');
    }

    private function activeFilters(array $filters): array
    {
        $labels = [
            'tahun' => 'Tahun',
            'bulan' => 'Bulan',
            'bagian_id' => 'Bagian',
            'golongan' => 'Golongan',
            'jabatan_id' => 'Jabatan',
            'pegawai_id' => 'Pegawai',
            'jenis_perjalanan' => 'Jenis perjalanan',
            'tahun_awal' => 'Tahun awal',
            'tahun_akhir' => 'Tahun akhir',
        ];
        $active = [];

        foreach ($filters as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $displayValue = match ($key) {
                'bagian_id' => DB::table('bagian')->where('id', $value)->value('nama') ?? $value,
                'jabatan_id' => DB::table('jabatan')->where('id', $value)->value('nama') ?? $value,
                'pegawai_id' => $this->pegawaiFilterLabel($value),
                default => $value,
            };
            $active[$labels[$key]] = $displayValue;
        }

        return $active;
    }

    private function pegawaiFilterLabel(string|int $pegawaiId): string
    {
        $pegawai = DB::table('pegawai')->where('id', $pegawaiId)->first(['nama', 'nip']);

        return $pegawai
            ? "{$pegawai->nama} ({$pegawai->nip})"
            : (string) $pegawaiId;
    }

    private function reportTotals(Collection $data): array
    {
        $totalAcuan = 0;
        $totalRealisasi = 0;
        $jumlahSpt = 0;

        foreach ($data as $row) {
            $totalAcuan += Money::toCents($row->total_acuan);
            $totalRealisasi += Money::toCents($row->total_realisasi);
            $jumlahSpt += (int) $row->jml_spt;
        }

        return [
            'jml_spt' => $jumlahSpt,
            'total_acuan' => Money::fromCents($totalAcuan),
            'total_realisasi' => Money::fromCents($totalRealisasi),
            'selisih' => Money::fromCents($totalRealisasi - $totalAcuan),
        ];
    }

    private function reportParameters(Request $request): array
    {
        $request->merge([
            'jenis_laporan' => $request->input('jenis_laporan', 'per_orang'),
        ]);
        $request->validate([
            'jenis_laporan' => ['required', 'string', Rule::in(array_keys(LaporanColumns::types()))],
            'tahun' => ['nullable', 'integer', 'between:1900,9999'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'bagian_id' => ['nullable', 'integer', 'exists:bagian,id'],
            'golongan' => ['nullable', 'string', 'max:20'],
            'jabatan_id' => ['nullable', 'integer', 'exists:jabatan,id'],
            'pegawai_id' => [
                Rule::requiredIf($request->input('jenis_laporan') === 'per_pegawai'),
                'nullable',
                'integer',
                'exists:pegawai,id',
            ],
            'jenis_perjalanan' => ['nullable', 'string', 'max:50'],
            'tahun_awal' => ['nullable', 'integer', 'between:1900,9999', 'lte:tahun_akhir'],
            'tahun_akhir' => ['nullable', 'integer', 'between:1900,9999', 'gte:tahun_awal'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return [
            $request->input('jenis_laporan'),
            $request->only(self::FILTERS),
        ];
    }

    private function buildQuery(string $jenis, array $filters): Builder
    {
        $query = match ($jenis) {
            'per_orang' => $this->groupedQuery(
                'pegawai.id AS pegawai_id, pegawai.nama, pegawai.nip',
                ['pegawai.id', 'pegawai.nama', 'pegawai.nip']
            ),
            'per_bagian' => $this->groupedQuery(
                'bagian.id AS bagian_id, bagian.nama AS bagian_nama',
                ['bagian.id', 'bagian.nama']
            ),
            'per_bagian_bulan' => $this->groupedQuery(
                'bagian.id AS bagian_id, bagian.nama AS bagian_nama, '.$this->datePartExpression('MONTH').' AS bulan_perjalanan',
                ['bagian.id', 'bagian.nama', $this->datePartExpression('MONTH')]
            ),
            'per_bagian_tahun' => $this->groupedQuery(
                'bagian.id AS bagian_id, bagian.nama AS bagian_nama, '.$this->datePartExpression('YEAR').' AS tahun_perjalanan',
                ['bagian.id', 'bagian.nama', $this->datePartExpression('YEAR')]
            ),
            'per_golongan' => $this->groupedQuery(
                'pegawai.golongan',
                ['pegawai.golongan']
            ),
            'per_golongan_bulan' => $this->groupedQuery(
                'pegawai.golongan, '.$this->datePartExpression('MONTH').' AS bulan_perjalanan',
                ['pegawai.golongan', $this->datePartExpression('MONTH')]
            ),
            'per_golongan_tahun' => $this->groupedQuery(
                'pegawai.golongan, '.$this->datePartExpression('YEAR').' AS tahun_perjalanan',
                ['pegawai.golongan', $this->datePartExpression('YEAR')]
            ),
            'per_jenis_perjalanan' => $this->groupedQuery(
                'spt.kategori_dinas',
                ['spt.kategori_dinas']
            ),
            'per_bulan_perjalanan' => $this->groupedQuery(
                $this->datePartExpression('MONTH').' AS bulan_perjalanan',
                [$this->datePartExpression('MONTH')]
            ),
            'per_dalam_daerah' => $this->detailQuery()
                ->whereNotNull('spt.tujuan_dalam_daerah'),
            'per_luar_daerah' => $this->detailQuery()
                ->where(function (Builder $query) {
                    $query->where('spt.kategori_dinas', 'like', '%Luar%')
                        ->orWhereNull('spt.tujuan_dalam_daerah');
                }),
            'per_jabatan_bulan' => $this->groupedQuery(
                'jabatan.id AS jabatan_id, jabatan.nama AS jabatan_nama, '.$this->datePartExpression('MONTH').' AS bulan_perjalanan',
                ['jabatan.id', 'jabatan.nama', $this->datePartExpression('MONTH')]
            ),
            'per_jabatan_tahun' => $this->groupedQuery(
                'jabatan.id AS jabatan_id, jabatan.nama AS jabatan_nama, '.$this->datePartExpression('YEAR').' AS tahun_perjalanan',
                ['jabatan.id', 'jabatan.nama', $this->datePartExpression('YEAR')]
            ),
            'per_pegawai' => $this->detailQuery()
                ->where('pegawai.id', $filters['pegawai_id']),
            default => throw new \InvalidArgumentException('Jenis laporan tidak dikenal.'),
        };

        return $this->applyFilters($query, $filters);
    }

    private function baseQuery(): Builder
    {
        return DB::table('spt_pegawai')
            ->join('spt', 'spt.id', '=', 'spt_pegawai.spt_id')
            ->join('spt_realisasi', 'spt_realisasi.spt_pegawai_id', '=', 'spt_pegawai.id')
            ->join('pegawai', 'pegawai.id', '=', 'spt_pegawai.pegawai_id')
            ->leftJoin('bagian', 'bagian.id', '=', 'pegawai.bagian_id')
            ->leftJoin('jabatan', 'jabatan.id', '=', 'pegawai.jabatan_id')
            ->where('spt_realisasi.status_verifikasi', 'approved');
    }

    private function groupedQuery(string $dimensions, array $groupBy): Builder
    {
        return $this->baseQuery()
            ->selectRaw(
                "{$dimensions}, COUNT(DISTINCT spt.id) AS jml_spt, ".
                'SUM(spt_pegawai.acuan_total) AS total_acuan, '.
                'SUM(spt_realisasi.real_total) AS total_realisasi, '.
                'SUM(spt_realisasi.real_total) - SUM(spt_pegawai.acuan_total) AS selisih'
            )
            ->groupByRaw(implode(', ', $groupBy));
    }

    private function detailQuery(): Builder
    {
        return $this->baseQuery()
            ->select([
                'spt_pegawai.id AS spt_pegawai_id',
                'spt.no_spt',
                'spt.dari_tanggal',
                'spt.sampai_tanggal',
                'pegawai.nama',
                'pegawai.nip',
                'bagian.nama AS bagian_nama',
                'jabatan.nama AS jabatan_nama',
                'spt.kategori_dinas',
                'spt.tujuan_1',
                'spt.tujuan_2',
                'spt.tujuan_dalam_daerah',
            ])
            ->selectRaw(
                'COUNT(DISTINCT spt.id) AS jml_spt, '.
                'SUM(spt_pegawai.acuan_total) AS total_acuan, '.
                'SUM(spt_realisasi.real_total) AS total_realisasi, '.
                'SUM(spt_realisasi.real_total) - SUM(spt_pegawai.acuan_total) AS selisih'
            )
            ->groupBy(
                'spt_pegawai.id',
                'spt.no_spt',
                'spt.dari_tanggal',
                'spt.sampai_tanggal',
                'pegawai.nama',
                'pegawai.nip',
                'bagian.nama',
                'jabatan.nama',
                'spt.kategori_dinas',
                'spt.tujuan_1',
                'spt.tujuan_2',
                'spt.tujuan_dalam_daerah',
            );
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        if (isset($filters['tahun']) && $filters['tahun'] !== '') {
            $query->where('spt.tahun', $filters['tahun']);
        }
        if (isset($filters['bulan']) && $filters['bulan'] !== '') {
            $query->whereMonth('spt.dari_tanggal', $filters['bulan']);
        }
        if (isset($filters['bagian_id']) && $filters['bagian_id'] !== '') {
            $query->where('pegawai.bagian_id', $filters['bagian_id']);
        }
        if (isset($filters['golongan']) && $filters['golongan'] !== '') {
            $query->where('pegawai.golongan', $filters['golongan']);
        }
        if (isset($filters['jabatan_id']) && $filters['jabatan_id'] !== '') {
            $query->where('pegawai.jabatan_id', $filters['jabatan_id']);
        }
        if (isset($filters['pegawai_id']) && $filters['pegawai_id'] !== '') {
            $query->where('pegawai.id', $filters['pegawai_id']);
        }
        if (isset($filters['jenis_perjalanan']) && $filters['jenis_perjalanan'] !== '') {
            $query->where('spt.kategori_dinas', $filters['jenis_perjalanan']);
        }
        if (isset($filters['tahun_awal']) && $filters['tahun_awal'] !== '') {
            $query->where('spt.tahun', '>=', $filters['tahun_awal']);
        }
        if (isset($filters['tahun_akhir']) && $filters['tahun_akhir'] !== '') {
            $query->where('spt.tahun', '<=', $filters['tahun_akhir']);
        }

        return $query;
    }

    private function datePartExpression(string $part): string
    {
        if (! in_array($part, ['MONTH', 'YEAR'], true)) {
            throw new \InvalidArgumentException('Bagian tanggal tidak dikenal.');
        }

        return match (DB::connection()->getDriverName()) {
            'sqlite' => $part === 'MONTH'
                ? "CAST(strftime('%m', spt.dari_tanggal) AS INTEGER)"
                : "CAST(strftime('%Y', spt.dari_tanggal) AS INTEGER)",
            default => "CAST(EXTRACT({$part} FROM spt.dari_tanggal) AS INTEGER)",
        };
    }
}

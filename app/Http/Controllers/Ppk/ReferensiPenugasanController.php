<?php

namespace App\Http\Controllers\Ppk;

use App\Http\Controllers\Controller;
use App\Models\ReferensiPenugasan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReferensiPenugasanController extends Controller
{
    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page', 10);
        if (!in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $q     = trim((string) $request->query('q', ''));
        $jenis = array_key_exists($request->query('jenis'), ReferensiPenugasan::JENIS_LABEL)
            ? $request->query('jenis')
            : 'semua';
        $status = in_array($request->query('status'), ['aktif', 'nonaktif'], true)
            ? $request->query('status')
            : 'semua';

        $query = ReferensiPenugasan::query()
            ->when($jenis !== 'semua', fn($qB) => $qB->where('jenis', $jenis))
            ->when($status === 'aktif', fn($qB) => $qB->where('aktif', true))
            ->when($status === 'nonaktif', fn($qB) => $qB->where('aktif', false))
            ->when($q !== '', fn($qB) => $qB->where(function ($w) use ($q) {
                $w->where('kode', 'like', "%{$q}%")
                    ->orWhere('keterangan', 'like', "%{$q}%");
            }));

        $daftar = $query
            ->orderByRaw("FIELD(jenis, 'kro', 'komponen', 'satuan', 'ro_pulsa')")
            ->orderBy('urutan')
            ->orderBy('kode')
            ->paginate($perPage)
            ->withQueryString();

        if ($daftar->isEmpty() && $daftar->currentPage() > 1) {
            return redirect()->to($request->fullUrlWithQuery(['page' => $daftar->lastPage()]));
        }

        $ringkasan = [
            'total'     => ReferensiPenugasan::count(),
            'aktif'     => ReferensiPenugasan::where('aktif', true)->count(),
            'kro'       => ReferensiPenugasan::where('jenis', 'kro')->where('aktif', true)->count(),
            'komponen'  => ReferensiPenugasan::where('jenis', 'komponen')->where('aktif', true)->count(),
            'satuan'    => ReferensiPenugasan::where('jenis', 'satuan')->where('aktif', true)->count(),
            'ro_pulsa'  => ReferensiPenugasan::where('jenis', 'ro_pulsa')->where('aktif', true)->count(),
        ];

        $daftarJenis = ReferensiPenugasan::JENIS_LABEL;

        return view('ppk.referensi-penugasan', compact(
            'daftar',
            'ringkasan',
            'daftarJenis',
            'q',
            'jenis',
            'status',
            'perPage'
        ));
    }

    public function store(Request $request)
    {
        $request->merge([
            'kode'       => trim((string) $request->input('kode')),
            'keterangan' => trim((string) $request->input('keterangan')) ?: null,
        ]);

        $jenis = (string) $request->input('jenis');

        $data = $request->validate([
            'jenis'      => ['required', Rule::in(array_keys(ReferensiPenugasan::JENIS_LABEL))],
            'kode'       => [
                'required',
                'string',
                'max:150',
                Rule::unique('referensi_penugasan', 'kode')->where('jenis', $jenis),
            ],
            'keterangan' => 'nullable|string|max:255',
        ], [
            'jenis.required' => 'Pilih jenis referensi (KRO, Komponen, Satuan, atau RO Pulsa).',
            'jenis.in'       => 'Jenis referensi tidak valid.',
            'kode.required'  => 'Kode / nama isian wajib diisi.',
            'kode.unique'    => 'Isian tersebut sudah ada pada kategori ini.',
        ]);

        $urutanBaru = (int) ReferensiPenugasan::where('jenis', $data['jenis'])->max('urutan') + 1;

        ReferensiPenugasan::create([
            'jenis'       => $data['jenis'],
            'kode'        => $data['kode'],
            'keterangan'  => $data['keterangan'] ?? null,
            'aktif'       => true,
            'urutan'      => $urutanBaru,
            'dibuat_oleh' => Auth::id(),
        ]);

        $label = ReferensiPenugasan::JENIS_LABEL[$data['jenis']];

        return redirect()
            ->route('ppk.referensi', ['jenis' => $data['jenis']])
            ->with('sukses', $label . ' "' . $data['kode'] . '" berhasil ditambahkan.');
    }

    public function update(Request $request, ReferensiPenugasan $referensi)
    {
        $request->merge([
            'kode'       => trim((string) $request->input('kode')),
            'keterangan' => trim((string) $request->input('keterangan')) ?: null,
        ]);

        $data = $request->validate([
            'kode'       => [
                'required',
                'string',
                'max:150',
                Rule::unique('referensi_penugasan', 'kode')
                    ->where('jenis', $referensi->jenis)
                    ->ignore($referensi->id),
            ],
            'keterangan' => 'nullable|string|max:255',
            'aktif'      => 'nullable|boolean',
        ], [
            'kode.required' => 'Kode / nama isian wajib diisi.',
            'kode.unique'   => 'Isian tersebut sudah ada pada kategori ini.',
        ]);

        if ($data['kode'] !== $referensi->kode && $this->sudahDipakai($referensi)) {
            return back()->with(
                'gagal',
                'Kode "' . $referensi->kode . '" sudah digunakan pada penugasan yang ada sehingga tidak bisa diganti namanya. '
                    . 'Nonaktifkan item ini lalu tambahkan kode baru.'
            );
        }

        $referensi->update([
            'kode'       => $data['kode'],
            'keterangan' => $data['keterangan'] ?? null,
            'aktif'      => $request->has('aktif') ? $request->boolean('aktif') : $referensi->aktif,
        ]);

        return back()->with('sukses', 'Referensi "' . $data['kode'] . '" berhasil diperbarui.');
    }

    public function toggle(Request $request, ReferensiPenugasan $referensi)
    {
        $aktif = $request->boolean('aktif');
        $referensi->update(['aktif' => $aktif]);

        return response()->json(['aktif' => $aktif]);
    }

    public function destroy(ReferensiPenugasan $referensi)
    {
        if ($this->sudahDipakai($referensi)) {
            return back()->with(
                'gagal',
                '"' . $referensi->kode . '" sudah digunakan pada data penugasan sehingga tidak bisa dihapus. '
                    . 'Ubah statusnya menjadi Nonaktif saja.'
            );
        }

        $kode = $referensi->kode;
        $referensi->delete();

        return back()->with('sukses', 'Referensi "' . $kode . '" berhasil dihapus.');
    }

    private function sudahDipakai(ReferensiPenugasan $referensi): bool
    {
        $kolom = match ($referensi->jenis) {
            'kro'      => 'kro_ro',
            'komponen' => 'komponen',
            'satuan'   => 'satuan',
            'ro_pulsa' => 'ro_paket_data_pulsa',
            default    => null,
        };

        if (!$kolom) {
            return false;
        }

        return DB::table('penugasan')->where($kolom, $referensi->kode)->exists()
            || DB::table('kontrak_pekerjaan')->where($kolom, $referensi->kode)->exists();
    }
}

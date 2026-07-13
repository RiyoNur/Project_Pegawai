<?php

namespace App\Http\Controllers;

use App\Models\Arsip;
use Illuminate\Http\Request;

class ArsipController extends Controller
{
    /**
     * Display a listing of archives grouped by their categories.
     */
    public function index()
    {
        $arsips = Arsip::all();
        
        $mapped = $arsips->map(function ($a) {
            return $this->mapArsip($a);
        });

        // Group by status category for convenient consumption by React Context
        $usulan = $mapped->filter(fn($a) => $a['status_db'] === 'usulan')->values();
        $pengajuan = $mapped->filter(fn($a) => in_array($a['status_db'], ['pengajuan_baru', 'pengajuan_menunggu']))->values();
        $tps = $mapped->filter(fn($a) => in_array($a['status_db'], ['tps_baru', 'tps_antrian']))->values();
        $antrian = $mapped->filter(fn($a) => $a['status_db'] === 'siap_dicacah')->values();
        $riwayat = $mapped->filter(fn($a) => $a['status_db'] === 'dimusnahkan')->values();

        return response()->json([
            'usulan' => $usulan,
            'pengajuan' => $pengajuan,
            'tps' => $tps,
            'antrian' => $antrian,
            'riwayat' => $riwayat,
        ]);
    }

    /**
     * Store a newly created usulan.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'id' => 'required|string',
            'tanggalEntry' => 'required|string',
            'kodeKlasifikasi' => 'required|string',
            'uraianDokumen' => 'required|string',
            'tahunArsip' => 'required|string',
            'masaRetensi' => 'required|string',
            'penciptaArsip' => 'required|string',
            'rop' => 'required|string',
            'jumlah' => 'required|integer',
            'tahunOperasional' => 'required|string',
        ]);

        $a = Arsip::create([
            'id' => $data['id'],
            'tanggal_entry' => $data['tanggalEntry'],
            'kode_klasifikasi' => $data['kodeKlasifikasi'],
            'uraian_dokumen' => $data['uraianDokumen'],
            'tahun_arsip' => $data['tahunArsip'],
            'masa_retensi' => $data['masaRetensi'],
            'pencipta_arsip' => $data['penciptaArsip'],
            'rop' => $data['rop'],
            'jumlah' => $data['jumlah'],
            'tahun_operasional' => $data['tahunOperasional'],
            'status' => 'usulan',
        ]);

        return response()->json($this->mapArsip($a), 201);
    }

    /**
     * Move archives to the Pengajuan phase.
     */
    public function moveToPengajuan(Request $request)
    {
        $request->validate(['ids' => 'required|array']);
        $today = date('d/m/Y');

        Arsip::whereIn('id', $request->ids)->update([
            'status' => 'pengajuan_baru',
            'tanggal_pengajuan' => $today,
            'alasan_pengembalian' => null,
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Move archives to the TPS phase.
     */
    public function moveToTPS(Request $request)
    {
        $request->validate(['ids' => 'required|array']);
        $today = date('d/m/Y');
        $now = date('d/m/Y H:i:s');

        Arsip::whereIn('id', $request->ids)->update([
            'status' => 'tps_baru',
            'tanggal_pemindahan' => $today,
            'tanggal_perubahan_status_tps' => $now,
            'alasan_pengembalian' => null,
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Move archives to the Pencacahan queue.
     */
    public function moveToPencacahan(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'tanggal' => 'required|string',
            'petugas' => 'required|string',
        ]);

        Arsip::whereIn('id', $request->ids)->update([
            'status' => 'siap_dicacah',
            'tanggal_konfirmasi_pencacahan' => $request->tanggal,
            'petugas' => $request->petugas,
            'alasan_pengembalian' => null,
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Process actual destruction.
     */
    public function processPencacahan(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'tanggal' => 'required|string',
            'petugas' => 'required|string',
        ]);

        Arsip::whereIn('id', $request->ids)->update([
            'status' => 'dimusnahkan',
            'tanggal_dimusnahkan' => $request->tanggal,
            'petugas' => $request->petugas,
        ]);

        // Increment employee counter
        \App\Models\User::where('name', $request->petugas)->increment('jumlah', count($request->ids));

        return response()->json(['success' => true]);
    }

    /**
     * Update status of archives inside Pengajuan.
     */
    public function updateStatusPengajuan(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'status' => 'required|in:baru_masuk,menunggu_persetujuan',
        ]);

        $status = $request->status === 'baru_masuk' ? 'pengajuan_baru' : 'pengajuan_menunggu';

        Arsip::whereIn('id', $request->ids)->update([
            'status' => $status,
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Handle return/pengembalian requests back to previous stages.
     */
    public function returnArsip(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'tahap_asal' => 'required|in:pengajuan,tps,pencacahan,riwayat',
            'tujuan' => 'nullable|string',
            'alasan' => 'nullable|string',
        ]);

        $ids = $request->ids;
        $asal = $request->tahap_asal;
        $tujuan = $request->tujuan;
        $alasan = $request->alasan;

        if ($asal === 'pengajuan') {
            // Return from Pengajuan to Usulan
            Arsip::whereIn('id', $ids)->update([
                'status' => 'usulan',
                'tanggal_pengajuan' => null,
                'keterangan_pengajuan' => null,
                'alasan_pengembalian' => $alasan,
            ]);
        } elseif ($asal === 'tps') {
            // Return from TPS to either Pengajuan or Usulan
            if ($tujuan === 'pengajuan') {
                Arsip::whereIn('id', $ids)->update([
                    'status' => 'pengajuan_menunggu',
                    'tanggal_pemindahan' => null,
                    'tanggal_perubahan_status_tps' => null,
                    'alasan_pengembalian' => $alasan,
                ]);
            } else {
                Arsip::whereIn('id', $ids)->update([
                    'status' => 'usulan',
                    'tanggal_pengajuan' => null,
                    'keterangan_pengajuan' => null,
                    'tanggal_pemindahan' => null,
                    'tanggal_perubahan_status_tps' => null,
                    'alasan_pengembalian' => $alasan,
                ]);
            }
        } elseif ($asal === 'pencacahan') {
            // Return from siap_dicacah to tps_antrian
            Arsip::whereIn('id', $ids)->update([
                'status' => 'tps_antrian',
                'tanggal_konfirmasi_pencacahan' => null,
                'petugas' => null,
                'alasan_pengembalian' => $alasan,
            ]);
        } elseif ($asal === 'riwayat') {
            // Return from dimusnahkan to siap_dicacah, decrement employee count
            $records = Arsip::whereIn('id', $ids)->get();
            foreach ($records as $r) {
                if ($r->petugas) {
                    \App\Models\User::where('name', $r->petugas)->decrement('jumlah', 1);
                }
            }

            Arsip::whereIn('id', $ids)->update([
                'status' => 'siap_dicacah',
                'tanggal_dimusnahkan' => null,
                'alasan_pengembalian' => $alasan,
            ]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Map database columns (snake_case) to client properties (camelCase).
     */
    private function mapArsip(Arsip $a)
    {
        $statusPengajuan = null;
        if ($a->status === 'pengajuan_baru') {
            $statusPengajuan = 'baru_masuk';
        } elseif ($a->status === 'pengajuan_menunggu') {
            $statusPengajuan = 'menunggu_persetujuan';
        }

        $statusTPS = null;
        if ($a->status === 'tps_baru') {
            $statusTPS = 'baru';
        } elseif ($a->status === 'tps_antrian') {
            $statusTPS = 'antrian';
        }

        $statusPencacahan = null;
        if ($a->status === 'siap_dicacah') {
            $statusPencacahan = 'siap_dicacah';
        }

        return [
            'id' => $a->id,
            'tanggalEntry' => $a->tanggal_entry,
            'kodeKlasifikasi' => $a->kode_klasifikasi,
            'uraianDokumen' => $a->uraian_dokumen,
            'tahunArsip' => $a->tahun_arsip,
            'masaRetensi' => $a->masa_retensi,
            'penciptaArsip' => $a->pencipta_arsip,
            'rop' => $a->rop,
            'jumlah' => (int) $a->jumlah,
            'tahunOperasional' => $a->tahun_operasional,
            
            // Phase details
            'tanggalPengajuan' => $a->tanggal_pengajuan,
            'statusPengajuan' => $statusPengajuan,
            'keteranganPengajuan' => $a->keterangan_pengajuan,
            
            'tanggalPemindahan' => $a->tanggal_pemindahan,
            'statusTPS' => $statusTPS,
            'tanggalPerubahanStatusTPS' => $a->tanggal_perubahan_status_tps,
            
            'statusPencacahan' => $statusPencacahan,
            'tanggalKonfirmasiPencacahan' => $a->tanggal_konfirmasi_pencacahan,
            
            'tanggalDimusnahkan' => $a->tanggal_dimusnahkan,
            'petugas' => $a->petugas,
            'alasanPengembalian' => $a->alasan_pengembalian,
            
            // internal helper
            'status_db' => $a->status,
        ];
    }
}

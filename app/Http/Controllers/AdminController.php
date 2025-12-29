<?php

namespace App\Http\Controllers;

use App\Models\Ia;
use App\Models\Loa;
use App\Models\Moa;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    /**
     * Get surat masuk (status pending)
     */
    public function index()
    {
        try {
            // Ambil semua surat dengan status_id = 1 (pending)
            // Sesuaikan dengan ID status "pending" di tabel statuses

            $moas = Moa::with(['user', 'status'])
                ->where('status_id', 1) // 1 = pending
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'jenis_surat' => 'MOA',
                        'nama' => $item->user->name,
                        'email' => $item->user->email,
                        'tanggal' => $item->created_at->format('Y-m-d'),
                        'status' => $item->status->nama ?? 'pending',
                        'keterangan' => $item->keterangan,
                    ];
                });

            $ias = Ia::with(['user', 'status'])
                ->where('status_id', 1) // 1 = pending
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'jenis_surat' => 'IA',
                        'nama' => $item->user->name,
                        'email' => $item->user->email,
                        'tanggal' => $item->created_at->format('Y-m-d'),
                        'status' => $item->status->nama ?? 'pending',
                        'keterangan' => $item->keterangan,
                    ];
                });

            $loas = Loa::with(['user', 'status'])
                ->where('status_id', 1) // 1 = pending
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'jenis_surat' => 'LOA',
                        'nama' => $item->nama,
                        'email' => $item->user->email,
                        'tanggal' => $item->created_at->format('Y-m-d'),
                        'status' => $item->status->nama ?? 'pending',
                        'universitas' => $item->universitas,
                    ];
                });

            // Gabungkan semua surat dan urutkan berdasarkan tanggal terbaru
            $allSurat = $moas->concat($ias)->concat($loas)
                ->sortByDesc('tanggal')
                ->values();

            return response()->json([
                'success' => true,
                'data' => $allSurat,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data surat masuk',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

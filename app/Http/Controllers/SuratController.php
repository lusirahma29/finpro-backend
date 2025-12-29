<?php

namespace App\Http\Controllers;

use App\Models\Ia;
use App\Models\Loa;
use App\Models\Moa;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SuratController extends Controller
{
    /**
     * Show detail surat by jenis and id
     */
    public function show($jenis, $id)
    {
        try {
            $jenis = strtolower($jenis);

            switch ($jenis) {
                case 'moa':
                    $surat = Moa::with(['user', 'status'])->findOrFail($id);
                    break;
                case 'ia':
                    $surat = Ia::with(['user', 'status'])->findOrFail($id);
                    break;
                case 'loa':
                    $surat = Loa::with(['user', 'status'])->findOrFail($id);
                    break;
                default:
                    return response()->json([
                        'success' => false,
                        'message' => 'Jenis surat tidak valid'
                    ], 400);
            }

            // Format response sesuai kebutuhan frontend
            $data = [
                'id' => $surat->id,
                'user' => $surat->user,
                'nama' => $surat->nama ?? $surat->user->name,
                'email' => $surat->user->email,
                'status' => $surat->status->nama ?? 'pending',
                'status_id' => $surat->status_id,
                'keterangan' => $surat->keterangan ?? null,
            ];

            // Tambahkan file_url untuk MOA dan IA
            if ($jenis === 'moa' || $jenis === 'ia') {
                $data['file_path'] = $surat->file_path;
                $data['file_url'] = Storage::url($surat->file_path);
                $data['original_filename'] = $surat->original_filename;
                $data['signed_file_path'] = $surat->signed_file_path;
                $data['signed_file_url'] = $surat->signed_file_path
                    ? Storage::url($surat->signed_file_path)
                    : null;
            }

            // Tambahkan field khusus LOA
            if ($jenis === 'loa') {
                $data['nim'] = $surat->nim;
                $data['universitas'] = $surat->universitas;
                $data['aktivitas'] = $surat->aktivitas;
            }

            return response()->json([
                'success' => true,
                'data' => $data
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data surat',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Approve surat dan upload tanda tangan
     */
    public function approve(Request $request, $jenis, $id)
    {
        try {
            $request->validate([
                'ttd' => 'required|image|mimes:png,jpg,jpeg|max:2048',
                'ttd_x' => 'required|numeric',
                'ttd_y' => 'required|numeric',
                'ttd_width' => 'required|numeric',
                'ttd_height' => 'required|numeric',
            ]);

            $jenis = strtolower($jenis);

            // Get surat berdasarkan jenis
            switch ($jenis) {
                case 'moa':
                    $surat = Moa::findOrFail($id);
                    break;
                case 'ia':
                    $surat = Ia::findOrFail($id);
                    break;
                case 'loa':
                    $surat = Loa::findOrFail($id);
                    break;
                default:
                    return response()->json([
                        'success' => false,
                        'message' => 'Jenis surat tidak valid'
                    ], 400);
            }

            // Validasi status masih pending
            if ($surat->status_id != 1) { // 1 = pending
                return response()->json([
                    'success' => false,
                    'message' => 'Surat sudah diproses sebelumnya'
                ], 400);
            }

            // Upload tanda tangan
            $ttdFile = $request->file('ttd');
            $ttdPath = $ttdFile->store('signatures', 'public');

            // Untuk MOA dan IA, proses PDF signing
            if ($jenis === 'moa' || $jenis === 'ia') {
                // TODO: Implementasi PDF signing dengan koordinat
                // Untuk sekarang, simpan info ttd dulu

                $signedPath = $this->processSignedDocument(
                    $surat->file_path,
                    $ttdPath,
                    $request->ttd_x,
                    $request->ttd_y,
                    $request->ttd_width,
                    $request->ttd_height
                );

                $surat->signed_file_path = $signedPath;
            }

            // Update status menjadi approved (status_id = 2)
            $surat->status_id = 2; // 2 = approved
            $surat->admin_id = Auth::id();
            $surat->signed_at = now();

            if ($jenis === 'moa' || $jenis === 'ia') {
                $surat->admin_notes = "Dokumen disetujui dan ditandatangani. TTD disimpan di: {$ttdPath}";
            }

            $surat->save();

            return response()->json([
                'success' => true,
                'message' => 'Surat berhasil disetujui dan ditandatangani',
                'data' => [
                    'id' => $surat->id,
                    'status_id' => $surat->status_id,
                    'signed_at' => $surat->signed_at,
                    'signed_file_url' => $surat->signed_file_path
                        ? Storage::url($surat->signed_file_path)
                        : null,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyetujui surat',
                'error' => $e->getMessage()
            ], 500);
        }
    }

   public function reject(Request $request, $jenis, $id)
{
    Log::info("=== START REJECT ===");
    Log::info("Jenis: {$jenis}, ID: {$id}");
    Log::info("Request data:", $request->all());

    try {
        $request->validate([
            'alasan' => 'nullable|string|max:500',
        ]);

        $jenis = strtolower($jenis);

        // Get surat berdasarkan jenis
        switch ($jenis) {
            case 'moa':
                $surat = Moa::findOrFail($id);
                break;
            case 'ia':
                $surat = Ia::findOrFail($id);
                break;
            case 'loa':
                $surat = Loa::findOrFail($id);
                break;
            default:
                Log::error("Jenis surat tidak valid: {$jenis}");
                return response()->json([
                    'success' => false,
                    'message' => 'Jenis surat tidak valid'
                ], 400);
        }

        Log::info("Surat ditemukan:", [
            'id' => $surat->id,
            'status_id_sebelum' => $surat->status_id
        ]);

        // Validasi status masih pending
        if ($surat->status_id != 1) {
            Log::warning("Surat sudah diproses sebelumnya");
            return response()->json([
                'success' => false,
                'message' => 'Surat sudah diproses sebelumnya'
            ], 400);
        }

        // Update status menjadi rejected (status_id = 3)
        $surat->status_id = 3; // 3 = rejected

        // Hanya set admin_id dan admin_notes untuk MOA dan IA
        // karena LOA tidak punya field tersebut
        if ($jenis === 'moa' || $jenis === 'ia') {
            $surat->admin_id = Auth::id();

            if ($request->filled('alasan')) {
                $surat->admin_notes = "Ditolak: " . $request->alasan;
            } else {
                $surat->admin_notes = "Dokumen ditolak oleh admin";
            }
        }

        $saved = $surat->save();

        Log::info("Surat berhasil di-update:", [
            'saved' => $saved,
            'id' => $surat->id,
            'status_id_sesudah' => $surat->status_id,
            'admin_notes' => $jenis === 'loa' ? 'N/A (LOA tidak punya field ini)' : $surat->admin_notes
        ]);

        $responseData = [
            'id' => $surat->id,
            'status_id' => $surat->status_id,
        ];

        // Tambahkan admin_notes hanya jika ada
        if ($jenis === 'moa' || $jenis === 'ia') {
            $responseData['admin_notes'] = $surat->admin_notes;
        }

        return response()->json([
            'success' => true,
            'message' => 'Surat berhasil ditolak',
            'data' => $responseData
        ]);

    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        Log::error("Surat tidak ditemukan: {$jenis} ID {$id}");
        return response()->json([
            'success' => false,
            'message' => 'Surat tidak ditemukan'
        ], 404);

    } catch (\Exception $e) {
        Log::error("Error reject surat:", [
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Gagal menolak surat',
            'error' => $e->getMessage()
        ], 500);
    }
}


    public function generateLoa(Request $request, $id)
    {
        try {
            $request->validate([
                'nomor_surat' => 'required|string|max:255',
                'ttd' => 'required|image|mimes:png,jpg,jpeg|max:2048',
                'admin_nama' => 'required|string|max:255',
                'admin_jabatan' => 'required|string|max:255',
            ]);

            $loa = Loa::with(['user'])->findOrFail($id);

            // Validasi status masih pending
            if ($loa->status_id != 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Surat sudah diproses sebelumnya'
                ], 400);
            }

            // Upload tanda tangan
            $ttdFile = $request->file('ttd');
            $ttdPath = $ttdFile->store('signatures', 'public');
            $ttdFullPath = storage_path('app/public/' . $ttdPath);

            // Prepare data untuk template
            $data = [
                'nomor_surat' => $request->nomor_surat,
                'nama' => $loa->nama,
                'nim' => $loa->nim,
                'universitas' => $loa->universitas,
                'aktivitas' => $loa->aktivitas,
                'admin_nama' => $request->admin_nama,
                'admin_jabatan' => $request->admin_jabatan,
                'tanggal' => Carbon::now()->locale('id')->isoFormat('D MMMM Y'),
                'signature_path' => $ttdFullPath,
            ];

            Log::info('Generating LOA PDF:', $data);

            // Generate PDF
            $pdf = Pdf::loadView('pdf.loa-template', $data)
                ->setPaper('a4', 'portrait')
                ->setOption('isHtml5ParserEnabled', true)
                ->setOption('isRemoteEnabled', true);

            // Save PDF
            $fileName = 'LOA_' . $loa->nim . '_' . time() . '.pdf';
            $filePath = 'loa_documents/' . $fileName;
            Storage::disk('public')->put($filePath, $pdf->output());

            // Update LOA record
            $loa->nomor_surat = $request->nomor_surat;
            $loa->generated_file_path = $filePath;
            $loa->status_id = 2; // approved
            $loa->admin_id = Auth::id();
            $loa->signed_at = now();
            $loa->admin_notes = "LOA berhasil di-generate oleh " . $request->admin_nama;
            $loa->save();

            Log::info('LOA generated successfully:', [
                'id' => $loa->id,
                'file_path' => $filePath
            ]);

            return response()->json([
                'success' => true,
                'message' => 'LOA berhasil di-generate',
                'data' => [
                    'id' => $loa->id,
                    'nomor_surat' => $loa->nomor_surat,
                    'file_url' => Storage::url($filePath),
                    'status_id' => $loa->status_id,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error generating LOA:', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal generate LOA',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get surat yang sudah selesai (approved)
     */
    public function getSuratSelesai()
    {
        try {
            // Ambil semua surat dengan status_id = 2 (approved)

            $moas = Moa::with(['user', 'status'])
                ->where('status_id', 2) // 2 = approved
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'jenis_surat' => 'MOA',
                        'nama' => $item->user->name,
                        'email' => $item->user->email,
                        'tanggal' => $item->created_at->format('Y-m-d'),
                        'status' => $item->status->nama ?? 'approved',
                        'approved_at' => $item->signed_at,
                        'file_url' => Storage::url($item->file_path),
                        'signed_file_url' => $item->signed_file_path
                            ? Storage::url($item->signed_file_path)
                            : null,
                    ];
                });

            $ias = Ia::with(['user', 'status'])
                ->where('status_id', 2) // 2 = approved
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'jenis_surat' => 'IA',
                        'nama' => $item->user->name,
                        'email' => $item->user->email,
                        'tanggal' => $item->created_at->format('Y-m-d'),
                        'status' => $item->status->nama ?? 'approved',
                        'approved_at' => $item->signed_at,
                        'file_url' => Storage::url($item->file_path),
                        'signed_file_url' => $item->signed_file_path
                            ? Storage::url($item->signed_file_path)
                            : null,
                    ];
                });

            $loas = Loa::with(['user', 'status'])
                ->where('status_id', 2) // 2 = approved
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'jenis_surat' => 'LOA',
                        'nama' => $item->nama,
                        'email' => $item->user->email,
                        'tanggal' => $item->created_at->format('Y-m-d'),
                        'status' => $item->status->nama ?? 'approved',
                        'approved_at' => $item->signed_at ?? $item->updated_at,
                        'universitas' => $item->universitas,
                    ];
                });

            // Gabungkan dan urutkan
            $allSurat = $moas->concat($ias)->concat($loas)
                ->sortByDesc('approved_at')
                ->values();

            return response()->json([
                'success' => true,
                'data' => $allSurat,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data surat selesai',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Process signed document (placeholder)
     * TODO: Implement actual PDF signing with coordinates
     */
    private function processSignedDocument($originalPath, $ttdPath, $x, $y, $width, $height)
    {
        // Untuk sekarang, return path asli
        // Nanti bisa diimplementasi dengan library seperti:
        // - TCPDF
        // - FPDI + FPDF
        // - atau service external

        return $originalPath . '_signed'; // Placeholder
    }
}

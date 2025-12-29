<?php

namespace App\Http\Controllers;

use App\Models\Loa;
use App\Models\Status;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class LoaController extends Controller
{
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'nama' => 'required|string|max:255',
                'nim' => 'required|string|max:50',
                'universitas' => 'required|string|max:255',
                'aktivitas' => 'required|string',
            ]);

            // Get status 'pending'
            $pendingStatus = Status::where('code', 'pending')->first();

            $loa = Loa::create([
                'user_id' => auth()->id(),
                'nama' => $validated['nama'],
                'nim' => $validated['nim'],
                'universitas' => $validated['universitas'],
                'aktivitas' => $validated['aktivitas'],
                'status_id' => $pendingStatus->id,
            ]);

            // Load relasi status
            $loa->load('status');

            return response()->json([
                'success' => true,
                'message' => 'Pengajuan LoA berhasil disimpan',
                'data' => $loa
            ], 201);

        }  catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data'
            ], 500);
        }
    }

    public function index()
    {
        try {
        // Include status relation
        $loas = Loa::where('user_id', auth()->id())
                    ->with('status')
                    ->orderBy('created_at', 'desc')
                    ->get();

        return response()->json([
            'success' => true,
            'data' => $loas
        ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data'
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

}

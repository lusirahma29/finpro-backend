<?php

namespace App\Http\Controllers;

use App\Models\Moa;
use App\Models\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MoaController extends Controller
{
    // Upload dokumen MoA (User)
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'file' => 'required|file|mimes:pdf,doc,docx|max:10240', // Max 10MB
                'keterangan' => 'nullable|string|max:500',
            ]);

            // Simpan file
            $file = $request->file('file');
            $originalName = $file->getClientOriginalName();
            $filename = time() . '_' . $originalName;
            $path = $file->storeAs('moa/uploads', $filename, 'public');

            // ✅ Get status 'pending'
            $pendingStatus = Status::where('code', 'pending')->first();

            // Simpan ke database
            $moa = Moa::create([
                'user_id' => auth()->id(),
                'original_filename' => $originalName,
                'file_path' => $path,
                'keterangan' => $validated['keterangan'] ?? null,
                'status_id' => $pendingStatus->id,
            ]);

            // ✅ Load relasi status
            $moa->load('status');

            return response()->json([
                'success' => true,
                'message' => 'Dokumen MoA berhasil diupload',
                'data' => $moa
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error uploading MoA: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat upload dokumen'
            ], 500);
        }
    }

    // List MoA milik user yang login
    public function index()
    {
        try {
            // ✅ Include status relation
            $moas = Moa::where('user_id', auth()->id())
                       ->with(['status', 'admin:id,name'])
                       ->orderBy('created_at', 'desc')
                       ->get();

            return response()->json([
                'success' => true,
                'data' => $moas
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error fetching MoA: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data'
            ], 500);
        }
    }

    // Download file MoA (original atau signed)
    public function download($id, $type = 'original')
    {
        try {
            $moa = Moa::findOrFail($id);

            // Cek akses: hanya user yang upload atau admin yang bisa download
            if ($moa->user_id !== auth()->id() && auth()->user()->role !== 'admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses'
                ], 403);
            }

            $path = $type === 'signed' ? $moa->signed_file_path : $moa->file_path;

            if (!$path || !Storage::disk('public')->exists($path)) {
                return response()->json([
                    'success' => false,
                    'message' => 'File tidak ditemukan'
                ], 404);
            }

            return Storage::disk('public')->download($path);

        } catch (\Exception $e) {
            Log::error('Error downloading MoA: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat download'
            ], 500);
        }
    }

    // List semua MoA (Admin only)
    public function indexAdmin()
    {
        try {
            // Cek apakah user adalah admin
            if (auth()->user()->role !== 'admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak'
                ], 403);
            }

            // ✅ Include status relation
            $moas = Moa::with(['user:id,name,email', 'admin:id,name', 'status'])
                       ->orderBy('created_at', 'desc')
                       ->get();

            return response()->json([
                'success' => true,
                'data' => $moas
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error fetching MoA for admin: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data'
            ], 500);
        }
    }

        public function showAdmin($id)
    {
        $moa = Moa::with('user')->findOrFail($id);

        return response()->json([
            'data' => $moa
        ]);
    }

    // Update status MoA (Admin only)
    public function updateStatus(Request $request, $id)
    {
        try {
            // Cek apakah user adalah admin
            if (auth()->user()->role !== 'admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak'
                ], 403);
            }

            // ✅ Ganti validation pakai 'status_code'
            $validated = $request->validate([
                'status_code' => 'required|in:pending,approved,rejected',
                'admin_notes' => 'nullable|string|max:500',
                'signed_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            ]);

            $moa = Moa::findOrFail($id);

            // ✅ Get status by code
            $status = Status::where('code', $validated['status_code'])->first();

            if (!$status) {
                return response()->json([
                    'success' => false,
                    'message' => 'Status tidak valid'
                ], 400);
            }

            // Upload file signed jika ada
            if ($request->hasFile('signed_file')) {
                $file = $request->file('signed_file');
                $filename = time() . '_signed_' . $moa->original_filename;
                $path = $file->storeAs('moa/signed', $filename, 'public');
                $moa->signed_file_path = $path;
            }

            // ✅ Update status_id, bukan status
            $moa->status_id = $status->id;
            $moa->admin_id = auth()->id();
            $moa->admin_notes = $validated['admin_notes'] ?? null;

            // ✅ Kalau status 'approved', set signed_at
            if ($validated['status_code'] === 'approved') {
                $moa->signed_at = now();
            }

            $moa->save();

            return response()->json([
                'success' => true,
                'message' => 'Status MoA berhasil diupdate',
                'data' => $moa->load(['user:id,name', 'admin:id,name', 'status'])
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error updating MoA status: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat update status'
            ], 500);
        }
    }
}

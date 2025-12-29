<?php

namespace App\Http\Controllers;

use App\Models\Ia;
use App\Models\Status;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class IaController extends Controller
{
    // Upload dokumen IA (User)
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
            $path = $file->storeAs('ia/uploads', $filename, 'public');

            // Get status 'pending'
            $pendingStatus = Status::where('code', 'pending')->first();

            // Simpan ke database
            $ia = Ia::create([
                'user_id' => auth()->id(),
                'original_filename' => $originalName,
                'file_path' => $path,
                'keterangan' => $validated['keterangan'] ?? null,
                'status_id' => $pendingStatus->id,
            ]);

            // Load relasi status
            $ia->load('status');

            return response()->json([
                'success' => true,
                'message' => 'Dokumen IA berhasil diupload',
                'data' => $ia
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error uploading IA: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat upload dokumen'
            ], 500);
        }
    }

    // List IA milik user yang login
    public function index()
    {
        try {
            $ias = Ia::where('user_id', auth()->id())
                     ->with(['status', 'admin:id,name'])
                     ->orderBy('created_at', 'desc')
                     ->get();

            return response()->json([
                'success' => true,
                'data' => $ias
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error fetching IA: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data'
            ], 500);
        }
    }

    // Download file IA (original atau signed)
    public function download($id, $type = 'original')
    {
        try {
            $ia = Ia::findOrFail($id);


            if ($ia->user_id !== auth()->id() && auth()->user()->role !== 'admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses'
                ], 403);
            }

            $path = $type === 'signed' ? $ia->signed_file_path : $ia->file_path;

            if (!$path || !Storage::disk('public')->exists($path)) {
                return response()->json([
                    'success' => false,
                    'message' => 'File tidak ditemukan'
                ], 404);
            }

            return Storage::disk('public')->download($path);

        } catch (\Exception $e) {
            Log::error('Error downloading IA: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat download'
            ], 500);
        }
    }


    public function indexAdmin()
    {
        try {

            if (auth()->user()->role !== 'admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak'
                ], 403);
            }

            $ias = Ia::with(['user:id,name,email', 'admin:id,name', 'status'])
                     ->orderBy('created_at', 'desc')
                     ->get();

            return response()->json([
                'success' => true,
                'data' => $ias
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error fetching IA for admin: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data'
            ], 500);
        }
    }

        public function showAdmin($id)
    {
        $ia = Ia::with('user')->findOrFail($id);

        return response()->json([
            'data' => $ia
        ]);
    }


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

            $validated = $request->validate([
                'status_code' => 'required|in:pending,approved,rejected',
                'admin_notes' => 'nullable|string|max:500',
                'signed_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            ]);

            $ia = Ia::findOrFail($id);


            $status = Status::where('code', $validated['status_code'])->first();

            if (!$status) {
                return response()->json([
                    'success' => false,
                    'message' => 'Status tidak valid'
                ], 400);
            }


            if ($request->hasFile('signed_file')) {
                $file = $request->file('signed_file');
                $filename = time() . '_signed_' . $ia->original_filename;
                $path = $file->storeAs('ia/signed', $filename, 'public');
                $ia->signed_file_path = $path;
            }

            // Update status_id
            $ia->status_id = $status->id;
            $ia->admin_id = auth()->id();
            $ia->admin_notes = $validated['admin_notes'] ?? null;

            // Kalau status 'approved', set signed_at
            if ($validated['status_code'] === 'approved') {
                $ia->signed_at = now();
            }

            $ia->save();

            return response()->json([
                'success' => true,
                'message' => 'Status IA berhasil diupdate',
                'data' => $ia->load(['user:id,name', 'admin:id,name', 'status'])
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error updating IA status: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat update status'
            ], 500);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Bucket;
use App\Models\Folder;
use App\Models\StorageFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class BucketController extends Controller
{
    private function supabaseUrl(): string
    {
        return rtrim((string) env('SUPABASE_URL'), '/');
    }

    private function supabaseKey(): string
    {
        return (string) env('SUPABASE_KEY');
    }

    private function supabaseBucket(): string
    {
        return (string) env('SUPABASE_BUCKET', 'bucket-storage');
    }

    private function deleteFromSupabase(string $path): void
    {
        if (!$this->supabaseUrl() || !$this->supabaseKey()) {
            return;
        }

        Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->supabaseKey(),
            'apikey' => $this->supabaseKey(),
        ])->delete("{$this->supabaseUrl()}/storage/v1/object/{$this->supabaseBucket()}/{$path}");
    }

    public function index(Request $request)
    {
        $buckets = Bucket::withCount('files')->orderBy('id')->get();
        $totalBytes = StorageFile::sum('size');

        $activeBucket = null;
        if ($request->filled('bucket')) {
            $activeBucket = Bucket::where('name', $request->bucket)->first();
        }
        if (!$activeBucket && $buckets->isNotEmpty()) {
            $activeBucket = $buckets->first();
        }

        $activeFolder = null;
        if ($activeBucket && $request->filled('folder')) {
            $activeFolder = Folder::where('bucket_id', $activeBucket->id)
                ->find($request->folder);
        }

        $search = trim((string) $request->input('q', ''));
        $folders = collect();
        $files = collect();

        if ($activeBucket) {
            if ($search !== '') {
                $folders = Folder::where('bucket_id', $activeBucket->id)
                    ->where('name', 'ilike', "%{$search}%")
                    ->orderBy('name')
                    ->get();

                $files = StorageFile::where('bucket_id', $activeBucket->id)
                    ->where('original_name', 'ilike', "%{$search}%")
                    ->orderByDesc('created_at')
                    ->get();
            } else {
                $folders = Folder::where('bucket_id', $activeBucket->id)
                    ->where('parent_id', $activeFolder?->id)
                    ->orderBy('name')
                    ->get();

                $files = StorageFile::where('bucket_id', $activeBucket->id)
                    ->where('folder_id', $activeFolder?->id)
                    ->orderByDesc('created_at')
                    ->get();
            }
        }

        $breadcrumbs = [];
        $current = $activeFolder;
        while ($current) {
            array_unshift($breadcrumbs, $current);
            $current = $current->parent;
        }

        return view('buckets.index', compact(
            'buckets',
            'activeBucket',
            'activeFolder',
            'folders',
            'files',
            'breadcrumbs',
            'search',
            'totalBytes'
        ));
    }

    public function storeBucket(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100|unique:buckets,name',
            'description' => 'nullable|string|max:255',
        ]);

        $slug = Str::slug($request->name);

        Bucket::create([
            'name' => $slug,
            'description' => $request->description,
        ]);

        return redirect()->route('buckets.index', ['bucket' => $slug])
            ->with('success', "Bucket '{$slug}' berhasil dibuat.");
    }

    public function destroyBucket(Bucket $bucket)
    {
        foreach ($bucket->files as $file) {
            $this->deleteFromSupabase($file->storage_path);
        }
        $bucket->delete();

        return redirect()->route('buckets.index')
            ->with('success', "Bucket '{$bucket->name}' berhasil dihapus.");
    }

    public function storeFolder(Request $request, Bucket $bucket)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'parent_id' => 'nullable|exists:folders,id',
        ]);

        Folder::create([
            'bucket_id' => $bucket->id,
            'parent_id' => $request->parent_id,
            'name' => trim($request->name),
        ]);

        return back()->with('success', "Folder '{$request->name}' berhasil dibuat.");
    }

    public function destroyFolder(Folder $folder)
    {
        foreach ($folder->files as $file) {
            $this->deleteFromSupabase($file->storage_path);
        }
        $folder->delete();

        return back()->with('success', "Folder '{$folder->name}' berhasil dihapus.");
    }

    public function uploadFile(Request $request, Bucket $bucket)
    {
        $request->validate([
            'files' => 'required|array',
            'files.*' => 'file|max:51200', // 50 MB (catatan: lewat API Vercel max 4.5 MB)
            'folder_id' => 'nullable|exists:folders,id',
        ]);

        $folderId = $request->folder_id ?: null;
        $prefix = "buckets/{$bucket->name}" . ($folderId ? "/folder-{$folderId}" : '');

        foreach ($request->file('files') as $uploadedFile) {
            $originalName = $uploadedFile->getClientOriginalName();
            $ext = $uploadedFile->getClientOriginalExtension();
            $safeName = Str::uuid() . ($ext ? ".{$ext}" : '');
            $objectPath = "{$prefix}/{$safeName}";
            $mime = $uploadedFile->getClientMimeType() ?: 'application/octet-stream';

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->supabaseKey(),
                'apikey' => $this->supabaseKey(),
                'x-upsert' => 'true',
            ])->withBody(
                file_get_contents($uploadedFile->getRealPath()),
                $mime
            )->post("{$this->supabaseUrl()}/storage/v1/object/{$this->supabaseBucket()}/{$objectPath}");

            if ($response->failed()) {
                $msg = 'Gagal mengunggah ke Supabase Storage: ' . $response->body();
                if ($request->expectsJson()) {
                    return response()->json(['status' => 'error', 'message' => $msg], 500);
                }
                return back()->with('error', $msg);
            }

            StorageFile::create([
                'bucket_id' => $bucket->id,
                'folder_id' => $folderId,
                'original_name' => $originalName,
                'storage_path' => $objectPath,
                'mime_type' => $mime,
                'size' => $uploadedFile->getSize(),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'message' => 'File berhasil diunggah.']);
        }

        return back()->with('success', 'File berhasil diunggah.');
    }

    public function previewFile(StorageFile $file)
    {
        $publicUrl = "{$this->supabaseUrl()}/storage/v1/object/public/{$this->supabaseBucket()}/{$file->storage_path}";
        return redirect()->away($publicUrl);
    }

    public function downloadFile(StorageFile $file)
    {
        $downloadUrl = "{$this->supabaseUrl()}/storage/v1/object/public/{$this->supabaseBucket()}/{$file->storage_path}?download=" . urlencode($file->original_name);
        return redirect()->away($downloadUrl);
    }

    public function destroyFile(StorageFile $file)
    {
        $this->deleteFromSupabase($file->storage_path);
        $file->delete();

        return back()->with('success', "File '{$file->original_name}' berhasil dihapus.");
    }
}

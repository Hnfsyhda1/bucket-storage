<?php

namespace App\Http\Controllers;

use App\Models\Bucket;
use App\Models\Folder;
use App\Models\StorageFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BucketController extends Controller
{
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
                // Menggunakan 'ilike' agar pencarian tidak case-sensitive di PostgreSQL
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
        Storage::disk('public')->deleteDirectory("buckets/{$bucket->name}");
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
            Storage::disk('public')->delete($file->storage_path);
        }
        $folder->delete();

        return back()->with('success', "Folder '{$folder->name}' berhasil dihapus.");
    }

    public function uploadFile(Request $request, Bucket $bucket)
    {
        // Mendukung semua jenis file (foto, video, dokumen) hingga 100 MB (102400 KB)
        $request->validate([
            'files' => 'required|array',
            'files.*' => 'file|max:102400',
            'folder_id' => 'nullable|exists:folders,id',
        ]);

        $folderId = $request->folder_id ?: null;
        $directory = "buckets/{$bucket->name}";
        if ($folderId) {
            $directory .= "/folder-{$folderId}";
        }

        foreach ($request->file('files') as $uploadedFile) {
            $originalName = $uploadedFile->getClientOriginalName();
            $storedPath = $uploadedFile->store($directory, 'public');

            StorageFile::create([
                'bucket_id' => $bucket->id,
                'folder_id' => $folderId,
                'original_name' => $originalName,
                'storage_path' => $storedPath,
                'mime_type' => $uploadedFile->getClientMimeType(),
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
        if (!Storage::disk('public')->exists($file->storage_path)) {
            return back()->with('error', 'File tidak ditemukan di server.');
        }

        $path = Storage::disk('public')->path($file->storage_path);
        $mime = $file->mime_type ?: mime_content_type($path);

        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . $file->original_name . '"',
        ]);
    }

    public function downloadFile(StorageFile $file)
    {
        if (!Storage::disk('public')->exists($file->storage_path)) {
            return back()->with('error', 'File tidak ditemukan di server.');
        }

        return Storage::disk('public')->download($file->storage_path, $file->original_name);
    }

    public function destroyFile(StorageFile $file)
    {
        Storage::disk('public')->delete($file->storage_path);
        $file->delete();

        return back()->with('success', "File '{$file->original_name}' berhasil dihapus.");
    }
}

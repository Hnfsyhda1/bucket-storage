<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Bucket Storage — Cloud Computing</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased overflow-x-hidden">
@php
    function formatBytes($bytes, $precision = 2) {
        if ($bytes <= 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $pow = floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);
        return round($bytes / pow(1024, $pow), $precision) . ' ' . $units[$pow];
    }
@endphp

<!-- Mobile Header (Hanya muncul di HP) -->
<header class="md:hidden sticky top-0 z-30 bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between shadow-sm">
    <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-lg bg-teal-700 text-white flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/>
            </svg>
        </div>
        <div class="leading-tight">
            <h1 class="text-sm font-bold text-slate-900">Bucket Storage</h1>
            @if($activeBucket)
                <p class="text-[11px] text-teal-700 font-medium truncate max-w-[170px]">{{ $activeBucket->name }}</p>
            @endif
        </div>
    </div>
    <button type="button" onclick="toggleSidebar()" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100 active:bg-slate-200 transition" aria-label="Buka Menu">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
    </button>
</header>

<!-- Overlay gelap saat sidebar dibuka di HP -->
<div id="sidebarOverlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/50 z-40 hidden md:hidden backdrop-blur-[1px]"></div>

<div class="flex min-h-screen">
    <!-- Sidebar (Drawer di HP, Statis di Desktop) -->
    <aside id="sidebar"
           class="fixed md:static inset-y-0 left-0 z-50 w-72 bg-white border-r border-slate-200 flex flex-col justify-between p-5 shrink-0 transform -translate-x-full md:translate-x-0 transition-transform duration-200 ease-in-out">
        <div>
            <!-- Brand Header -->
            <div class="flex items-center justify-between mb-5">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-teal-700 text-white flex items-center justify-center shadow-sm">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/>
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-base font-bold text-slate-900 leading-tight">Bucket Storage</h1>
                        <p class="text-[11px] text-slate-400 font-medium">Cloud Document System</p>
                    </div>
                </div>
                <button type="button" onclick="toggleSidebar()" class="md:hidden p-1.5 text-slate-400 hover:text-slate-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Tombol Buat Bucket -->
            <button onclick="openModal('modalBucket')"
                    class="w-full flex items-center justify-center gap-2 bg-teal-700 hover:bg-teal-800 active:scale-[0.99] text-white text-sm font-medium py-2.5 px-4 rounded-xl shadow-sm transition mb-5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Buat bucket
            </button>

            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 px-3 mb-2">Daftar Bucket</p>

            <!-- Daftar Bucket -->
            <nav class="space-y-1 max-h-[55vh] overflow-y-auto pr-1">
                @forelse($buckets as $bucket)
                    @php $isActive = $activeBucket && $activeBucket->id === $bucket->id; @endphp
                    <a href="{{ route('buckets.index', ['bucket' => $bucket->name]) }}"
                       class="group flex items-center justify-between px-3 py-2.5 rounded-xl text-sm transition {{ $isActive ? 'bg-teal-50 text-teal-800 font-semibold ring-1 ring-teal-200/70' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900' }}">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-teal-700' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                            </svg>
                            <span class="truncate">{{ $bucket->name }}</span>
                        </div>
                        <span class="text-xs px-2 py-0.5 rounded-full {{ $isActive ? 'bg-teal-100 text-teal-800 font-semibold' : 'bg-slate-100 text-slate-500' }}">
                            {{ $bucket->files_count }}
                        </span>
                    </a>
                @empty
                    <p class="text-xs text-slate-400 px-3 py-3 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200">
                        Belum ada bucket.
                    </p>
                @endforelse
            </nav>
        </div>

        <!-- Ringkasan Total Terpakai -->
        <div class="mt-6 pt-4 border-t border-slate-100">
            <div class="bg-slate-50 border border-slate-200/70 rounded-xl p-3">
                <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                    <svg class="w-3.5 h-3.5 text-teal-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/>
                    </svg>
                    <span class="font-medium">Penyimpanan Cloud</span>
                </div>
                <p class="text-xs font-semibold text-slate-700">
                    Total terpakai: {{ formatBytes($totalBytes) }} di {{ $buckets->count() }} bucket
                </p>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-4 sm:p-6 md:p-8 min-w-0 w-full">
        <div class="max-w-6xl mx-auto">
            <!-- Flash Alerts -->
            @if(session('success'))
                <div class="mb-4 flex items-center gap-2.5 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm shadow-sm">
                    <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 flex items-center gap-2.5 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm shadow-sm">
                    <svg class="w-4 h-4 shrink-0 text-red-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @if($errors->any())
                <div class="mb-4 flex items-center gap-2.5 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm shadow-sm">
                    <svg class="w-4 h-4 shrink-0 text-red-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            @if($activeBucket)
                <!-- Top Bar: Breadcrumb & Toolbar -->
                <div class="bg-white border border-slate-200/80 rounded-2xl p-4 shadow-sm mb-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3.5">
                    <!-- Breadcrumb -->
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5 text-sm">
                            <a href="{{ route('buckets.index', ['bucket' => $activeBucket->name]) }}"
                               class="text-base font-bold text-teal-800 hover:text-teal-600 transition flex items-center gap-1.5">
                                {{ $activeBucket->name }}
                            </a>
                            @foreach($breadcrumbs as $crumb)
                                <svg class="w-4 h-4 text-slate-300 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                                <a href="{{ route('buckets.index', ['bucket' => $activeBucket->name, 'folder' => $crumb->id]) }}"
                                   class="font-medium text-slate-700 hover:text-teal-700 transition">
                                    {{ $crumb->name }}
                                </a>
                            @endforeach
                        </div>
                        @if($activeBucket->description)
                            <p class="text-xs text-slate-400 mt-0.5">{{ $activeBucket->description }}</p>
                        @endif
                    </div>

                    <!-- Actions -->
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 w-full lg:w-auto">
                        <form action="{{ route('buckets.index') }}" method="GET" class="relative flex items-center w-full sm:w-52">
                            <input type="hidden" name="bucket" value="{{ $activeBucket->name }}">
                            @if($activeFolder)
                                <input type="hidden" name="folder" value="{{ $activeFolder->id }}">
                            @endif
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                            </svg>
                            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama..."
                                   class="w-full pl-9 pr-3 py-2 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500/40 focus:border-teal-500 transition">
                        </form>

                        <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 w-full sm:w-auto">
                            <button onclick="openModal('modalFolder')"
                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs sm:text-sm font-medium border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 rounded-xl transition">
                                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                                </svg>
                                <span>Folder baru</span>
                            </button>

                            <button onclick="document.getElementById('fileInput').click()"
                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs sm:text-sm font-medium bg-teal-700 hover:bg-teal-800 text-white rounded-xl shadow-sm transition">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                </svg>
                                <span>Unggah file</span>
                            </button>

                            <form action="{{ route('buckets.destroy', $activeBucket) }}" method="POST"
                                  class="col-span-2 sm:col-span-1"
                                  onsubmit="return confirm('Hapus bucket {{ $activeBucket->name }} beserta seluruh isinya?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs sm:text-sm font-medium border border-red-200 text-red-600 bg-white hover:bg-red-50 rounded-xl transition">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                    <span>Hapus bucket</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Hidden Upload Form -->
                <form id="uploadForm" action="{{ route('files.upload', $activeBucket) }}" method="POST" enctype="multipart/form-data" class="hidden">
                    @csrf
                    <input type="hidden" name="folder_id" value="{{ $activeFolder?->id }}">
                    <input id="fileInput" type="file" name="files[]" multiple>
                </form>

                <!-- Drag & Drop Zone -->
                <div id="dropZone"
                     class="group border-2 border-dashed border-slate-200 hover:border-teal-500 bg-white hover:bg-teal-50/40 rounded-2xl p-5 sm:p-6 text-center mb-4 transition cursor-pointer">
                    <div class="w-10 h-10 sm:w-11 sm:h-11 mx-auto mb-2 rounded-full bg-teal-50 text-teal-700 flex items-center justify-center group-hover:scale-105 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                        </svg>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600">
                        Ketuk atau seret file ke sini untuk mengunggah ke
                        <strong class="text-teal-800 font-semibold break-all">
                            {{ $activeBucket->name }}/@if($activeFolder){{ $activeFolder->name }}/@endif
                        </strong>
                    </p>
                    <p class="text-[11px] sm:text-xs text-slate-400 mt-1">PDF, DOCX, XLSX, Foto, Video, dll. hingga 50 MB</p>
                    <div id="uploadStatus" class="text-xs text-teal-700 font-semibold mt-2.5 hidden">Mengunggah file...</div>
                </div>

                <!-- Content List -->
                @if($folders->isEmpty() && $files->isEmpty())
                    <div class="bg-white border border-slate-200/80 rounded-2xl p-10 sm:p-12 text-center shadow-sm">
                        <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                            </svg>
                        </div>
                        <p class="text-sm font-medium text-slate-600">
                            @if($search !== '')
                                Tidak ada file atau folder yang cocok dengan "{{ $search }}".
                            @else
                                Folder ini kosong.
                            @endif
                        </p>
                        <p class="text-xs text-slate-400 mt-1">Unggah file atau buat folder baru untuk mulai mengelola dokumen.</p>
                    </div>
                @else
                    <div class="bg-white border border-slate-200/80 rounded-2xl shadow-sm overflow-hidden">
                        <div class="px-4 sm:px-5 py-3 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                            <span>Nama Item</span>
                            <span class="hidden sm:inline">Aksi</span>
                        </div>

                        <div class="divide-y divide-slate-100">
                            <!-- Folders -->
                            @foreach($folders as $folder)
                                <div class="flex items-center justify-between px-4 sm:px-5 py-3.5 hover:bg-slate-50/80 transition gap-2">
                                    <a href="{{ route('buckets.index', ['bucket' => $activeBucket->name, 'folder' => $folder->id]) }}"
                                       class="flex items-center gap-3 min-w-0 group flex-1">
                                        <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center shrink-0">
                                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"/>
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-sm font-semibold text-slate-800 group-hover:text-teal-700 truncate transition">{{ $folder->name }}</p>
                                            <p class="text-[11px] text-slate-400">Folder</p>
                                        </div>
                                    </a>
                                    <form action="{{ route('folders.destroy', $folder) }}" method="POST"
                                          onsubmit="return confirm('Hapus folder {{ $folder->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2.5 py-1 text-xs font-medium text-red-600 hover:bg-red-50 rounded-lg transition">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            @endforeach

                            <!-- Files -->
                            @foreach($files as $file)
                                @php
                                    $ext = strtoupper(pathinfo($file->original_name, PATHINFO_EXTENSION) ?: 'FILE');
                                    $mime = (string) $file->mime_type;
                                    if (str_starts_with($mime, 'image/')) {
                                        $badgeClass = 'bg-blue-50 text-blue-600';
                                    } elseif (str_starts_with($mime, 'video/')) {
                                        $badgeClass = 'bg-purple-50 text-purple-600';
                                    } elseif ($ext === 'PDF') {
                                        $badgeClass = 'bg-rose-50 text-rose-600';
                                    } elseif (in_array($ext, ['XLS', 'XLSX', 'CSV'])) {
                                        $badgeClass = 'bg-emerald-50 text-emerald-600';
                                    } else {
                                        $badgeClass = 'bg-slate-100 text-slate-600';
                                    }
                                @endphp
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between px-4 sm:px-5 py-3.5 hover:bg-slate-50/80 gap-2.5 transition">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-9 h-9 rounded-xl {{ $badgeClass }} flex items-center justify-center shrink-0 text-[10px] font-bold tracking-tight">
                                            {{ substr($ext, 0, 4) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-sm font-medium text-slate-800 truncate">{{ $file->original_name }}</p>
                                            <p class="text-xs text-slate-400">
                                                {{ formatBytes($file->size) }} · {{ $file->created_at->format('d M Y, H:i') }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 sm:gap-1.5 pl-12 sm:pl-0 shrink-0">
                                        <a href="{{ route('files.preview', $file) }}" target="_blank"
                                           class="px-3 py-1.5 sm:py-1 text-xs font-medium text-slate-700 bg-slate-100 sm:bg-transparent hover:bg-slate-200 sm:hover:bg-slate-100 rounded-lg transition">
                                            Lihat
                                        </a>
                                        <a href="{{ route('files.download', $file) }}"
                                           class="px-3 py-1.5 sm:py-1 text-xs font-medium text-teal-700 bg-teal-50 sm:bg-transparent hover:bg-teal-100 sm:hover:bg-teal-50 rounded-lg transition">
                                            Unduh
                                        </a>
                                        <form action="{{ route('files.destroy', $file) }}" method="POST"
                                              onsubmit="return confirm('Hapus file {{ $file->original_name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-3 py-1.5 sm:py-1 text-xs font-medium text-red-600 bg-red-50 sm:bg-transparent hover:bg-red-100 sm:hover:bg-red-50 rounded-lg transition">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @else
                <div class="bg-white border border-slate-200 rounded-2xl p-10 text-center shadow-sm">
                    <p class="text-sm text-slate-500">Belum ada bucket. Buka menu lalu klik <strong class="text-teal-700">Buat bucket</strong> untuk memulai.</p>
                </div>
            @endif
        </div>
    </main>
</div>

<!-- Modal Buat Bucket -->
<div id="modalBucket" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px] flex items-center justify-center p-4 hidden z-50">
    <div class="bg-white rounded-2xl w-full max-w-sm p-6 shadow-2xl border border-slate-100">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900">Buat Bucket Baru</h2>
            <button type="button" onclick="closeModal('modalBucket')" class="text-slate-400 hover:text-slate-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <form action="{{ route('buckets.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nama Bucket</label>
                <input type="text" name="name" required placeholder="contoh: bucket-ujian"
                       class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500/40 focus:border-teal-500">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Deskripsi (Opsional)</label>
                <input type="text" name="description" placeholder="Fungsi bucket..."
                       class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500/40 focus:border-teal-500">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modalBucket')"
                        class="px-4 py-2 text-sm font-medium text-slate-600 border border-slate-200 rounded-xl hover:bg-slate-50">Batal</button>
                <button type="submit"
                        class="px-4 py-2 text-sm font-medium bg-teal-700 text-white rounded-xl hover:bg-teal-800 shadow-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Buat Folder -->
@if($activeBucket)
<div id="modalFolder" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px] flex items-center justify-center p-4 hidden z-50">
    <div class="bg-white rounded-2xl w-full max-w-sm p-6 shadow-2xl border border-slate-100">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-base font-bold text-slate-900">Folder Baru</h2>
            <button type="button" onclick="closeModal('modalFolder')" class="text-slate-400 hover:text-slate-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <form action="{{ route('folders.store', $activeBucket) }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="parent_id" value="{{ $activeFolder?->id }}">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nama Folder</label>
                <input type="text" name="name" required placeholder="contoh: Data Mahasiswa"
                       class="w-full px-3.5 py-2 text-sm border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-teal-500/40 focus:border-teal-500">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('modalFolder')"
                        class="px-4 py-2 text-sm font-medium text-slate-600 border border-slate-200 rounded-xl hover:bg-slate-50">Batal</button>
                <button type="submit"
                        class="px-4 py-2 text-sm font-medium bg-teal-700 text-white rounded-xl hover:bg-teal-800 shadow-sm">Buat</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        sidebar?.classList.toggle('-translate-x-full');
        overlay?.classList.toggle('hidden');
    }

    function openModal(id) {
        document.getElementById(id)?.classList.remove('hidden');
    }
    function closeModal(id) {
        document.getElementById(id)?.classList.add('hidden');
    }

    const fileInput = document.getElementById('fileInput');
    const uploadForm = document.getElementById('uploadForm');
    const dropZone = document.getElementById('dropZone');
    const uploadStatus = document.getElementById('uploadStatus');

    if (fileInput && uploadForm) {
        fileInput.addEventListener('change', () => {
            if (fileInput.files.length > 0) {
                uploadStatus.classList.remove('hidden');
                uploadForm.submit();
            }
        });
    }

    if (dropZone && fileInput) {
        dropZone.addEventListener('click', () => fileInput.click());

        ['dragenter', 'dragover'].forEach(evt => {
            dropZone.addEventListener(evt, e => {
                e.preventDefault();
                dropZone.classList.add('border-teal-600', 'bg-teal-50');
            });
        });

        ['dragleave', 'drop'].forEach(evt => {
            dropZone.addEventListener(evt, e => {
                e.preventDefault();
                dropZone.classList.remove('border-teal-600', 'bg-teal-50');
            });
        });

        dropZone.addEventListener('drop', async e => {
            const files = e.dataTransfer.files;
            if (!files.length) return;

            uploadStatus.classList.remove('hidden');
            const formData = new FormData();
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);
            formData.append('folder_id', '{{ $activeFolder?->id ?? '' }}');
            for (const f of files) {
                formData.append('files[]', f);
            }

            const res = await fetch("{{ $activeBucket ? route('files.upload', $activeBucket) : '' }}", {
                method: 'POST',
                headers: { 'Accept': 'application/json' },
                body: formData
            });

            if (res.ok) {
                window.location.reload();
            } else {
                uploadStatus.textContent = 'Gagal mengunggah file. Cek ukuran file / koneksi Supabase.';
                uploadStatus.classList.replace('text-teal-700', 'text-red-600');
            }
        });
    }
</script>
</body>
</html>

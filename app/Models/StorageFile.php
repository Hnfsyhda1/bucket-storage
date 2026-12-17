<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StorageFile extends Model
{
    protected $fillable = ['bucket_id', 'folder_id', 'original_name', 'storage_path', 'mime_type', 'size'];

    public function bucket()
    {
        return $this->belongsTo(Bucket::class);
    }

    public function folder()
    {
        return $this->belongsTo(Folder::class);
    }
}

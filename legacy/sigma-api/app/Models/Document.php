<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    protected $table = 'documentos';
    protected $fillable = [
        'title',
        'category',
        'asset_id',
        'category_asset_id',
        'file_path',
        'file_name',
        'file_size',
        'mime_type',
        'description',
        'tags',
        'uploaded_by',
    ];
    protected $casts = ['file_size' => 'integer'];

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

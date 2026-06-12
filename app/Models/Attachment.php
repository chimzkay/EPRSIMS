<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    protected $fillable = [
        'module_type',
        'module_id',
        'file_name',
        'file_path',
        'file_type',
        'document_category',
        'file_size',
        'uploaded_by',
        'is_mandatory',
    ];

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

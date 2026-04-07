<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TemplatePartition extends Model
{
    use HasFactory;

    protected $table = 'template_partitions';

    protected $fillable = [
        'template_id',
        'on_disk',
        'mount_point',
        'size_bytes',
        'is_grow',
        'file_system',
        'vg_name',
        'lv_name',
        'sort_order',
    ];

    protected $casts = [
        'is_grow' => 'boolean',
        'size_bytes' => 'integer',
        'sort_order' => 'integer',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class, 'template_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Template extends Model
{
    use HasFactory;

    protected $table = 'templates';

    protected $fillable = [
        'name', 
        'tag', 
        'hostname', 
        'root_pwd', 
        'version',
        'packages_json',
        'network_json'
    ];

    protected $casts = [
        'packages_json' => 'array',
        'network_json' => 'array',
    ];

    protected $hidden = [
        'root_pwd',
    ];

    public function partitions(): HasMany
    {
        return $this->hasMany(TemplatePartition::class, 'template_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}

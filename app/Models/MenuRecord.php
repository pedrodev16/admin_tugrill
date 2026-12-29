<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuRecord extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'type', 'data'];
    protected $casts = ['data' => 'array'];
}

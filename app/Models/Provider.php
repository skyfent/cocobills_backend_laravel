<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Provider extends Model
{
    use HasFactory;

    protected $table = 'coco_provider';
    protected $fillable = ['provider', 'providerName', 'providerCat', 'category', 'active'];
}

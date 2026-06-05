<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rate extends Model
{
    use HasFactory;

    protected $table = 'coco_rates';
    protected $fillable = ['provider', 'bundle', 'amount', 'status'];
}

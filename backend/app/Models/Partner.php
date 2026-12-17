<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;

/** Client / partner logo (website). */
class Partner extends Model
{
    use HasMeta;

    protected $table = 'partners';

    protected $guarded = ['id'];
}

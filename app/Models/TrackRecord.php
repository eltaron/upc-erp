<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/** Brochure track-record row: completed | progress | leadership. */
class TrackRecord extends Model
{
    use HasMeta, HasTranslations;

    protected $table = 'track_records';

    protected $guarded = ['id'];

    /** JSON {ar,en} columns — one column per field, no per-language duplication. */
    public array $translatable = ['project', 'location', 'scope'];
}

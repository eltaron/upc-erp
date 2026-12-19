<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Gallery image of a portfolio project. */
class PortfolioImage extends Model
{
    use BelongsToTenant;

    protected $table = 'portfolio_images';

    protected $guarded = ['id'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(PortfolioProject::class, 'portfolio_project_id');
    }

    public $timestamps = false;
}

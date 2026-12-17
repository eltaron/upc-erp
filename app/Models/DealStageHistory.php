<?php
namespace App\Models;
use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** One stage transition of a CRM deal. */
class DealStageHistory extends Model
{
    use HasMeta;
    protected $table = 'deal_stage_history';
    protected $guarded = ['id'];
    public function deal(): BelongsTo { return $this->belongsTo(Deal::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}

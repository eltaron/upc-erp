<?php
namespace App\Models;
use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Late fee assessed on an overdue installment (separate, waivable charge). */
class InstallmentLateFee extends Model
{
    use HasMeta;
    protected $table = 'installment_late_fees';
    protected $guarded = ['id'];
    protected $attributes = ['status' => 'pending', 'currency' => 'SAR'];
    protected function casts(): array { return ['amount' => 'decimal:2', 'assessed_at' => 'datetime', 'waived_at' => 'datetime', 'paid_date' => 'date']; }
    public function schedule(): BelongsTo { return $this->belongsTo(InstallmentSchedule::class, 'installment_schedule_id'); }
    public function saleContract(): BelongsTo { return $this->belongsTo(SaleContract::class); }
}

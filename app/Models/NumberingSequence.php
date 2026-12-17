<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Per-tenant document numbering sequence (prefix + next number + padding). */
class NumberingSequence extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array { return ['next_number' => 'integer', 'padding' => 'integer']; }
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function format(int $n): string { return $this->prefix.str_pad((string) $n, max(1, (int) $this->padding), '0', STR_PAD_LEFT); }
}

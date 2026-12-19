<?php

namespace App\Models;

use App\Models\Concerns\HasMeta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Contract e-signature request. The signer opens a tokenised link
 * (only the token hash is stored), signs typed or drawn, and the record
 * keeps an audit trail + SHA-256 document hash binding body, signer and
 * signing time.
 */
class SignatureRequest extends Model
{
    use HasMeta;

    protected $guarded = ['id'];

    public const STATUSES = ['sent', 'viewed', 'signed', 'declined', 'expired'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'viewed_at' => 'datetime',
            'signed_at' => 'datetime', 'audit' => 'array'];
    }

    /** Create a request and return [model, plainToken] — token shown once. */
    public static function issue(array $attributes): array
    {
        $token = Str::random(48);
        $attributes['token_hash'] = hash('sha256', $token);
        $attributes['expires_at'] ??= now()->addDays(14);
        $attributes['audit'] = [['event' => 'created', 'at' => now()->toIso8601String()]];
        $model = static::create($attributes);

        return [$model, $token];
    }

    public static function findByToken(string $token): ?self
    {
        return static::withoutTenantScope()
            ->where('token_hash', hash('sha256', $token))->first();
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast()
            && in_array($this->status, ['sent', 'viewed'], true);
    }

    public function recordEvent(string $event, ?string $ip = null): void
    {
        $audit = $this->audit ?? [];
        $audit[] = ['event' => $event, 'at' => now()->toIso8601String(), 'ip' => $ip];
        $this->forceFill(['audit' => $audit])->save();
    }

    public function sign(string $type, string $data, ?string $ip, ?string $userAgent): void
    {
        $signedAt = now();
        $this->forceFill([
            'status' => 'signed', 'signed_at' => $signedAt,
            'signature_type' => $type, 'signature_data' => $data,
            'signed_ip' => $ip, 'signed_user_agent' => mb_substr((string) $userAgent, 0, 255),
            'document_hash' => hash('sha256', implode('|', [
                (string) $this->title, (string) $this->body, $this->signer_name,
                $this->signer_email ?? '', $signedAt->toIso8601String(), $data,
            ])),
        ])->save();
        $this->recordEvent('signed', $ip);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Printable signed record (HTML) — the stored proof of signing. */
    public function signedRecordHtml(): string
    {
        $e = fn ($v) => e((string) $v);
        $signature = $this->signature_type === 'drawn'
            ? '<img src="'.$e($this->signature_data).'" alt="signature" style="max-width:320px">'
            : '<div style="font-family:cursive;font-size:28px">'.$e($this->signature_data).'</div>';

        return '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8">'
            .'<title>'.$e($this->title).'</title></head><body>'
            .'<h1>'.$e($this->title).'</h1><div>'.$this->body.'</div><hr>'
            .'<p>الموقّع: '.$e($this->signer_name).' ('.$e($this->signer_email).')</p>'
            .'<p>وقت التوقيع: '.$e($this->signed_at).' · IP: '.$e($this->signed_ip).'</p>'
            .$signature
            .'<p>SHA-256: <code>'.$e($this->document_hash).'</code></p>'
            .'</body></html>';
    }
}

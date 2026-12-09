<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

class SecurityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'email',
        'event_type',
        'ip_address',
        'user_agent',
        'method',
        'endpoint',
        'status_code',
        'description',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(
        string $eventType,
        string $description,
        ?Request $request = null,
        ?int $userId = null,
        ?string $email = null,
        ?int $statusCode = null
    ): void {
        try {
            $req = $request ?? request();
            $authUser = $req?->user();

            static::create([
                'user_id' => $userId ?? $authUser?->id,
                'email' => $email ?? $authUser?->email ?? $req?->input('email'),
                'event_type' => $eventType,
                'ip_address' => $req?->ip(),
                'user_agent' => substr((string) $req?->userAgent(), 0, 500),
                'method' => $req?->method(),
                'endpoint' => $req ? '/'.ltrim($req->path(), '/') : null,
                'status_code' => $statusCode,
                'description' => $description,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Pastikan error pencatatan log tidak memutus alur utama aplikasi
        }
    }
}
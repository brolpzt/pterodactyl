<?php

namespace Pterodactyl\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $mode
 * @property string $key_value
 * @property string $key_hash
 * @property string $status
 * @property bool $is_demo
 * @property int|null $server_id
 * @property string|null $note
 * @property \Carbon\CarbonImmutable|null $assigned_at
 * @property \Carbon\CarbonImmutable $created_at
 * @property \Carbon\CarbonImmutable $updated_at
 * @property Server|null $server
 */
class PlutoniumKey extends Model
{
    public const RESOURCE_NAME = 'plutonium_key';

    public const STATUS_AVAILABLE = 'available';
    public const STATUS_ASSIGNED = 'assigned';
    public const STATUS_DISABLED = 'disabled';

    protected $table = 'plutonium_keys';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'server_id' => 'integer',
        'is_demo' => 'boolean',
        'key_value' => 'encrypted',
        'assigned_at' => 'datetime',
    ];

    protected $hidden = ['key_value', 'key_hash'];

    public static array $validationRules = [
        'mode' => 'required|string|max:32',
        'key_value' => 'required|string|max:128',
        'key_hash' => 'required|string|size:64',
        'status' => 'required|string|in:available,assigned,disabled',
        'is_demo' => 'boolean',
        'server_id' => 'nullable|integer|exists:servers,id',
        'note' => 'nullable|string|max:191',
    ];

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Pterodactyl\Models\Server, $this>
     */
    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }

    public function masked(): string
    {
        $value = (string) $this->key_value;
        $len = strlen($value);
        if ($len <= 8) {
            return str_repeat('•', max($len, 4));
        }

        return substr($value, 0, 4) . str_repeat('•', $len - 8) . substr($value, -4);
    }

    public static function hashFor(string $key): string
    {
        return hash('sha256', $key);
    }
}

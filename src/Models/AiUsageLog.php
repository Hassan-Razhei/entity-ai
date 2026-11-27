<?php

declare(strict_types=1);

namespace EntityAi\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string|null $actor_type
 * @property string|null $actor_id
 * @property int $total_tokens
 * @property float $estimated_cost_usd
 */
class AiUsageLog extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected $casts = [
        'input_tokens' => 'integer',
        'output_tokens' => 'integer',
        'cache_read_tokens' => 'integer',
        'reasoning_tokens' => 'integer',
        'total_tokens' => 'integer',
        'estimated_cost_usd' => 'float',
    ];

    public function getTable(): string
    {
        return (string) config('entity-ai.tables.usage_logs', 'ai_usage_logs');
    }
}

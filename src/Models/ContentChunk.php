<?php

declare(strict_types=1);

namespace EntityAi\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Generic chunk row. Table name is configurable; no host relations are assumed.
 *
 * @property string $id
 * @property string $document_id
 * @property string|null $entity_type
 * @property string|null $entity_id
 * @property int $chunk_index
 * @property string $content
 * @property string $normalized_content
 * @property array<int, float>|null $embedding
 * @property array<string, mixed>|null $metadata
 */
class ContentChunk extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected $casts = [
        'chunk_index' => 'integer',
        'estimated_tokens' => 'integer',
        'embedding' => 'array',
        'metadata' => 'array',
    ];

    public function getTable(): string
    {
        return (string) config('entity-ai.tables.chunks', 'content_chunks');
    }
}

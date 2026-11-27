<?php

declare(strict_types=1);

namespace EntityAi\Rag;

use EntityAi\Contracts\ProvidesIndexableContent;

/**
 * No-op provider: a host that wants RAG must bind its own implementation.
 */
class NullContentProvider implements ProvidesIndexableContent
{
    public function documentsFor(object $entity): iterable
    {
        return [];
    }
}

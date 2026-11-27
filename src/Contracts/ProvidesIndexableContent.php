<?php

declare(strict_types=1);

namespace EntityAi\Contracts;

use EntityAi\Rag\IndexableDocument;

interface ProvidesIndexableContent
{
    /**
     * @return iterable<IndexableDocument>
     */
    public function documentsFor(object $entity): iterable;
}

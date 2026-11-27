<?php

declare(strict_types=1);

namespace EntityAi\Tests\Support\Fakes;

use EntityAi\Contracts\ProvidesIndexableContent;
use EntityAi\Rag\IndexableDocument;

class FakeContentProvider implements ProvidesIndexableContent
{
    /** @var array<IndexableDocument> */
    public array $documents = [];

    public function documentsFor(object $entity): iterable
    {
        return $this->documents;
    }
}

<?php

declare(strict_types=1);

namespace BlackCat\Community\Forums;

use InvalidArgumentException;

final class ForumRegistry
{
    /**
     * @var array<string,ForumCategory>
     */
    private array $categories = [];

    /**
     * @param ForumCategory[] $categories
     */
    public function __construct(array $categories)
    {
        foreach ($categories as $category) {
            $this->categories[$category->id()] = $category;
        }
        ksort($this->categories);
    }

    /**
     * @return ForumCategory[]
     */
    public function all(): array
    {
        return array_values($this->categories);
    }

    public function get(string $id): ForumCategory
    {
        if (!isset($this->categories[$id])) {
            throw new InvalidArgumentException("Forum category {$id} not found");
        }

        return $this->categories[$id];
    }
}

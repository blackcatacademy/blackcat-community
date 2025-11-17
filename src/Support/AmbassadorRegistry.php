<?php

declare(strict_types=1);

namespace BlackCat\Community\Support;

final class AmbassadorRegistry
{
    /**
     * @var AmbassadorProfile[]
     */
    private array $profiles;

    /**
     * @param AmbassadorProfile[] $profiles
     */
    public function __construct(array $profiles)
    {
        $this->profiles = $profiles;
        usort(
            $this->profiles,
            static fn (AmbassadorProfile $a, AmbassadorProfile $b) => strcmp($a->handle(), $b->handle())
        );
    }

    /**
     * @return AmbassadorProfile[]
     */
    public function all(): array
    {
        return $this->profiles;
    }
}

<?php

declare(strict_types=1);

namespace BlackCat\Community\Events;

use DateTimeImmutable;
use InvalidArgumentException;

final class EventCalendar
{
    /**
     * @var EventDefinition[]
     */
    private array $events;

    /**
     * @param EventDefinition[] $events
     */
    public function __construct(array $events)
    {
        $this->events = $events;
        usort($this->events, static fn (EventDefinition $a, EventDefinition $b) => strcmp($a->start(), $b->start()));
    }

    /**
     * @return EventDefinition[]
     */
    public function all(): array
    {
        return $this->events;
    }

    /**
     * @return EventDefinition[]
     */
    public function upcoming(?string $from = null): array
    {
        $fromTs = $from ? $this->parseTime($from) : time();

        return array_values(array_filter($this->events, static function (EventDefinition $event) use ($fromTs): bool {
            return strtotime($event->end()) >= $fromTs;
        }));
    }

    public function get(string $id): EventDefinition
    {
        foreach ($this->events as $event) {
            if ($event->id() === $id) {
                return $event;
            }
        }

        throw new InvalidArgumentException("Event {$id} not found");
    }

    private function parseTime(string $time): int
    {
        $dt = DateTimeImmutable::createFromFormat(DateTimeImmutable::ATOM, $time);
        if ($dt === false) {
            $timestamp = strtotime($time);
            if ($timestamp === false) {
                throw new InvalidArgumentException("Invalid datetime {$time}");
            }
            return $timestamp;
        }

        return $dt->getTimestamp();
    }
}

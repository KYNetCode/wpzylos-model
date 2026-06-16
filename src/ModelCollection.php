<?php

declare(strict_types=1);

namespace WPZylos\Framework\Model;

use ArrayAccess;
use ArrayIterator;
use Countable;
use IteratorAggregate;
use JsonSerializable;
use Traversable;

/**
 * Simple collection wrapper for model arrays.
 *
 * Provides a fluent, iterable, countable wrapper around an array of
 * models with convenience methods like pluck, map, filter, etc.
 *
 * @package WPZylos\Framework\Model
 *
 * @template T
 * @implements ArrayAccess<int, T>
 * @implements IteratorAggregate<int, T>
 */
class ModelCollection implements ArrayAccess, Countable, IteratorAggregate, JsonSerializable
{
    /**
     * The underlying items.
     *
     * @var array<int, T>
     */
    protected array $items;

    /**
     * Create a new collection.
     *
     * @param array<int, T> $items
     */
    public function __construct(array $items = [])
    {
        $this->items = array_values($items);
    }

    /**
     * Get all items as a plain array.
     *
     * @return array<int, T>
     */
    public function all(): array
    {
        return $this->items;
    }

    /**
     * Get the first item.
     *
     * @return T|null
     */
    public function first(): mixed
    {
        return $this->items[0] ?? null;
    }

    /**
     * Get the last item.
     *
     * @return T|null
     */
    public function last(): mixed
    {
        if (empty($this->items)) {
            return null;
        }

        return $this->items[array_key_last($this->items)];
    }

    /**
     * Get the number of items.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->items);
    }

    /**
     * Check if the collection is empty.
     *
     * @return bool
     */
    public function isEmpty(): bool
    {
        return empty($this->items);
    }

    /**
     * Check if the collection is not empty.
     *
     * @return bool
     */
    public function isNotEmpty(): bool
    {
        return !empty($this->items);
    }

    /**
     * Pluck a single attribute from each item.
     *
     * @param string $key Attribute name to pluck
     * @return array<int, mixed>
     */
    public function pluck(string $key): array
    {
        return array_map(static function (mixed $item) use ($key): mixed {
            if ($item instanceof Model) {
                return $item->getAttribute($key);
            }

            if (is_object($item)) {
                return $item->{$key} ?? null;
            }

            if (is_array($item)) {
                return $item[$key] ?? null;
            }

            return null;
        }, $this->items);
    }

    /**
     * Apply a callback to each item and return a new collection.
     *
     * @param callable $callback
     * @return static
     */
    public function map(callable $callback): static
    {
        return new static(array_map($callback, $this->items));
    }

    /**
     * Filter items using a callback and return a new collection.
     *
     * @param callable|null $callback Returns true to keep item
     * @return static
     */
    public function filter(?callable $callback = null): static
    {
        if ($callback === null) {
            return new static(array_filter($this->items));
        }

        return new static(array_values(array_filter($this->items, $callback)));
    }

    /**
     * Run a callback on each item.
     *
     * @param callable $callback
     * @return static
     */
    public function each(callable $callback): static
    {
        foreach ($this->items as $key => $item) {
            if ($callback($item, $key) === false) {
                break;
            }
        }

        return $this;
    }

    /**
     * Check if any item matches the callback.
     *
     * @param callable $callback
     * @return bool
     */
    public function contains(callable $callback): bool
    {
        foreach ($this->items as $item) {
            if ($callback($item)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Convert all items to arrays.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toArray(): array
    {
        return array_map(static function (mixed $item): array {
            if ($item instanceof Model) {
                return $item->toArray();
            }

            if (is_object($item)) {
                return (array) $item;
            }

            return (array) $item;
        }, $this->items);
    }

    /**
     * Convert to JSON string.
     *
     * @param int $options JSON encode options
     * @return string
     */
    public function toJson(int $options = 0): string
    {
        return (string) json_encode($this->jsonSerialize(), $options);
    }

    /**
     * {@inheritDoc}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * {@inheritDoc}
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }

    /**
     * {@inheritDoc}
     */
    public function offsetExists(mixed $offset): bool
    {
        return isset($this->items[$offset]);
    }

    /**
     * {@inheritDoc}
     */
    public function offsetGet(mixed $offset): mixed
    {
        return $this->items[$offset] ?? null;
    }

    /**
     * {@inheritDoc}
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        if ($offset === null) {
            $this->items[] = $value;
        } else {
            $this->items[$offset] = $value;
        }
    }

    /**
     * {@inheritDoc}
     */
    public function offsetUnset(mixed $offset): void
    {
        unset($this->items[$offset]);
        $this->items = array_values($this->items);
    }
}

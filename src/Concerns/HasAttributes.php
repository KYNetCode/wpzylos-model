<?php

declare(strict_types=1);

namespace WPZylos\Framework\Model\Concerns;

use DateTimeImmutable;
use DateTimeInterface;

/**
 * Attribute casting, accessors, and mutators.
 *
 * Provides type-casting for model attributes, custom accessor/mutator
 * methods (getXxxAttribute / setXxxAttribute), and dirty tracking.
 *
 * @package WPZylos\Framework\Model
 */
trait HasAttributes
{
    /**
     * The model's raw attributes.
     *
     * @var array<string, mixed>
     */
    protected array $attributes = [];

    /**
     * The model's original attributes (from database).
     *
     * @var array<string, mixed>
     */
    protected array $original = [];

    /**
     * Get a raw or accessor-transformed attribute.
     *
     * @param string $key Attribute name
     * @return mixed
     */
    public function getAttribute(string $key): mixed
    {
        $accessor = 'get' . str_replace('_', '', ucwords($key, '_')) . 'Attribute';

        if (method_exists($this, $accessor)) {
            return $this->{$accessor}($this->attributes[$key] ?? null);
        }

        $value = $this->attributes[$key] ?? null;

        return $this->castAttribute($key, $value);
    }

    /**
     * Set a raw or mutator-transformed attribute.
     *
     * @param string $key Attribute name
     * @param mixed $value Attribute value
     * @return static
     */
    public function setAttribute(string $key, mixed $value): static
    {
        $mutator = 'set' . str_replace('_', '', ucwords($key, '_')) . 'Attribute';

        if (method_exists($this, $mutator)) {
            $this->{$mutator}($value);

            return $this;
        }

        $this->attributes[$key] = $value;

        return $this;
    }

    /**
     * Get all raw attributes.
     *
     * @return array<string, mixed>
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    /**
     * Get the original attributes snapshot.
     *
     * @return array<string, mixed>
     */
    public function getOriginal(): array
    {
        return $this->original;
    }

    /**
     * Sync the original attributes to the current state.
     *
     * @return static
     */
    public function syncOriginal(): static
    {
        $this->original = $this->attributes;

        return $this;
    }

    /**
     * Get attributes that have been changed since last sync.
     *
     * @return array<string, mixed>
     */
    public function getDirty(): array
    {
        $dirty = [];

        foreach ($this->attributes as $key => $value) {
            if (!array_key_exists($key, $this->original) || $this->original[$key] !== $value) {
                $dirty[$key] = $value;
            }
        }

        return $dirty;
    }

    /**
     * Check if the model or a specific attribute is dirty.
     *
     * @param string|null $key Attribute name or null for any
     * @return bool
     */
    public function isDirty(?string $key = null): bool
    {
        $dirty = $this->getDirty();

        if ($key === null) {
            return !empty($dirty);
        }

        return array_key_exists($key, $dirty);
    }

    /**
     * Cast a single attribute value according to $casts definition.
     *
     * @param string $key Attribute name
     * @param mixed $value Raw value
     * @return mixed Cast value
     */
    protected function castAttribute(string $key, mixed $value): mixed
    {
        if ($value === null || !isset($this->casts[$key])) {
            return $value;
        }

        return match ($this->casts[$key]) {
            'int', 'integer' => (int) $value,
            'float', 'double', 'real' => (float) $value,
            'bool', 'boolean' => (bool) $value,
            'string' => (string) $value,
            'array' => is_array($value) ? $value : (array) json_decode((string) $value, true),
            'json' => is_string($value) ? json_decode($value, true) : $value,
            'datetime' => $value instanceof DateTimeInterface
                ? $value
                : new DateTimeImmutable((string) $value),
            default => $value,
        };
    }

    /**
     * Serialize a cast attribute for storage.
     *
     * @param string $key Attribute name
     * @param mixed $value Value to serialize
     * @return mixed Serialized value
     */
    protected function serializeAttribute(string $key, mixed $value): mixed
    {
        if (!isset($this->casts[$key])) {
            return $value;
        }

        return match ($this->casts[$key]) {
            'array', 'json' => is_string($value) ? $value : json_encode($value),
            'datetime' => $value instanceof DateTimeInterface
                ? $value->format('Y-m-d H:i:s')
                : $value,
            'bool', 'boolean' => $value ? 1 : 0,
            default => $value,
        };
    }

    /**
     * Fill attributes from a database row (stdClass object).
     *
     * @param object $row Database row
     * @return static
     */
    protected function fillFromRow(object $row): static
    {
        $this->attributes = (array) $row;
        $this->syncOriginal();

        return $this;
    }

    /**
     * Get attributes serialized for database storage.
     *
     * @return array<string, mixed>
     */
    protected function serializeAttributes(): array
    {
        $serialized = [];

        foreach ($this->attributes as $key => $value) {
            $serialized[$key] = $this->serializeAttribute($key, $value);
        }

        return $serialized;
    }

    /**
     * Get only dirty attributes serialized for database storage.
     *
     * @return array<string, mixed>
     */
    protected function serializeDirty(): array
    {
        $serialized = [];

        foreach ($this->getDirty() as $key => $value) {
            $serialized[$key] = $this->serializeAttribute($key, $value);
        }

        return $serialized;
    }
}

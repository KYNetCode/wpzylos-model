<?php

declare(strict_types=1);

namespace WPZylos\Framework\Model\Concerns;

use WPZylos\Framework\Model\ModelCollection;

/**
 * Relationship definitions for models.
 *
 * Provides hasOne, hasMany, and belongsTo lazy-loaded relationship
 * methods. Relations are resolved on first access and cached on the
 * model instance.
 *
 * @package WPZylos\Framework\Model
 */
trait HasRelationships
{
    /**
     * Cached relation results.
     *
     * @var array<string, mixed>
     */
    protected array $relations = [];

    /**
     * Define a has-one relationship.
     *
     * @param class-string $related Related model class
     * @param string|null $foreignKey Foreign key on the related table (defaults to thismodel_id)
     * @param string|null $localKey Local key (defaults to primary key)
     * @return object|null
     */
    public function hasOne(string $related, ?string $foreignKey = null, ?string $localKey = null): ?object
    {
        $localKey ??= static::$primaryKey;
        $foreignKey ??= $this->guessForeignKey();

        $localValue = $this->attributes[$localKey] ?? null;

        if ($localValue === null) {
            return null;
        }

        /** @var \WPZylos\Framework\Model\Model $related */
        $row = $related::query()
            ->where($foreignKey, $localValue)
            ->first();

        return $row !== null ? $related::newFromRow($row) : null;
    }

    /**
     * Define a has-many relationship.
     *
     * @param class-string $related Related model class
     * @param string|null $foreignKey Foreign key on the related table
     * @param string|null $localKey Local key (defaults to primary key)
     * @return ModelCollection
     */
    public function hasMany(string $related, ?string $foreignKey = null, ?string $localKey = null): ModelCollection
    {
        $localKey ??= static::$primaryKey;
        $foreignKey ??= $this->guessForeignKey();

        $localValue = $this->attributes[$localKey] ?? null;

        if ($localValue === null) {
            return new ModelCollection([]);
        }

        /** @var \WPZylos\Framework\Model\Model $related */
        $rows = $related::query()
            ->where($foreignKey, $localValue)
            ->get();

        $models = array_map(
            static fn(object $row) => $related::newFromRow($row),
            $rows
        );

        return new ModelCollection($models);
    }

    /**
     * Define a belongs-to (inverse) relationship.
     *
     * @param class-string $related Related (parent) model class
     * @param string|null $foreignKey Foreign key on this table (defaults to related_id)
     * @param string|null $ownerKey Owner key on the related table (defaults to related primary key)
     * @return object|null
     */
    public function belongsTo(string $related, ?string $foreignKey = null, ?string $ownerKey = null): ?object
    {
        /** @var \WPZylos\Framework\Model\Model $related */
        $ownerKey ??= $related::getPrimaryKey();
        $foreignKey ??= $this->guessBelongsToForeignKey($related);

        $foreignValue = $this->attributes[$foreignKey] ?? null;

        if ($foreignValue === null) {
            return null;
        }

        $row = $related::query()
            ->where($ownerKey, $foreignValue)
            ->first();

        return $row !== null ? $related::newFromRow($row) : null;
    }

    /**
     * Get a cached relation or resolve it.
     *
     * @param string $name Relation method name
     * @return mixed
     */
    protected function getRelation(string $name): mixed
    {
        if (array_key_exists($name, $this->relations)) {
            return $this->relations[$name];
        }

        if (method_exists($this, $name)) {
            $result = $this->{$name}();

            if ($result instanceof \stdClass) {
                // Hydrate raw row into model
                $result = $this->hydrateRelation($result);
            }

            $this->relations[$name] = $result;

            return $result;
        }

        return null;
    }

    /**
     * Set a relation value on the model.
     *
     * @param string $name Relation name
     * @param mixed $value Relation value
     * @return static
     */
    public function setRelation(string $name, mixed $value): static
    {
        $this->relations[$name] = $value;

        return $this;
    }

    /**
     * Guess the foreign key name for a hasOne/hasMany relationship.
     *
     * Derives from the current model's class name: "UserOrder" → "user_order_id".
     *
     * @return string
     */
    protected function guessForeignKey(): string
    {
        $class = (new \ReflectionClass(static::class))->getShortName();

        return $this->toSnakeCase($class) . '_id';
    }

    /**
     * Guess the foreign key name for a belongsTo relationship.
     *
     * Derives from the related model's class name: "User" → "user_id".
     *
     * @param class-string $related Related model class
     * @return string
     */
    protected function guessBelongsToForeignKey(string $related): string
    {
        $class = (new \ReflectionClass($related))->getShortName();

        return $this->toSnakeCase($class) . '_id';
    }

    /**
     * Convert a PascalCase string to snake_case.
     *
     * @param string $value Input string
     * @return string
     */
    private function toSnakeCase(string $value): string
    {
        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $value));
    }

    /**
     * Attempt to hydrate a stdClass row into a model (no-op base).
     *
     * @param object $row Raw database row
     * @return object
     */
    protected function hydrateRelation(object $row): object
    {
        return $row;
    }
}

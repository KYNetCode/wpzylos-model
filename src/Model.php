<?php

declare(strict_types=1);

namespace WPZylos\Framework\Model;

use JsonSerializable;
use WPZylos\Framework\Core\Contracts\ApplicationInterface;
use WPZylos\Framework\Database\Connection;
use WPZylos\Framework\Database\QueryBuilder;
use WPZylos\Framework\Model\Concerns\HasAttributes;
use WPZylos\Framework\Model\Concerns\HasEvents;
use WPZylos\Framework\Model\Concerns\HasRelationships;
use WPZylos\Framework\Model\Concerns\HasTimestamps;

/**
 * Base model for WPZylos ORM.
 *
 * Lightweight Active Record implementation wrapping the existing
 * QueryBuilder and Connection classes. Provides CRUD, attribute
 * casting, timestamps, events, relationships, scopes, and
 * soft deletes (via trait).
 *
 * Usage:
 *   class Order extends Model {
 *       protected static string $table = 'orders';
 *       protected array $fillable = ['customer_id', 'total', 'status'];
 *       protected array $casts = ['total' => 'float', 'is_paid' => 'bool'];
 *   }
 *
 *   $order = Order::create(['customer_id' => 1, 'total' => 99.50]);
 *   $order = Order::find(1);
 *   $orders = Order::where('status', 'pending')->get();
 *
 * @package WPZylos\Framework\Model
 */
abstract class Model implements JsonSerializable
{
    use HasAttributes;
    use HasTimestamps;
    use HasEvents;
    use HasRelationships;

    /**
     * The table name without the WP prefix.
     *
     * @var string
     */
    protected static string $table = '';

    /**
     * The primary key column name.
     *
     * @var string
     */
    protected static string $primaryKey = 'id';

    /**
     * Mass-assignable attributes.
     *
     * @var string[]
     */
    protected array $fillable = [];

    /**
     * Non-mass-assignable attributes.
     *
     * @var string[]
     */
    protected array $guarded = ['id'];

    /**
     * Attribute casts.
     *
     * @var array<string, string>
     */
    protected array $casts = [];

    /**
     * Attributes hidden from serialization.
     *
     * @var string[]
     */
    protected array $hidden = [];

    /**
     * Whether to auto-manage timestamps.
     *
     * @var bool
     */
    protected bool $timestamps = true;

    /**
     * The created_at column name (null to disable).
     *
     * @var string|null
     */
    protected ?string $createdAtColumn = 'created_at';

    /**
     * The updated_at column name (null to disable).
     *
     * @var string|null
     */
    protected ?string $updatedAtColumn = 'updated_at';

    /**
     * Whether this model instance exists in the database.
     *
     * @var bool
     */
    public bool $exists = false;

    /**
     * The application instance.
     *
     * @var ApplicationInterface|null
     */
    protected static ?ApplicationInterface $app = null;

    /**
     * Create a new model instance.
     *
     * @param array<string, mixed> $attributes Initial attributes
     */
    public function __construct(array $attributes = [])
    {
        $this->bootIfNotBooted();
        $this->fill($attributes);
    }

    /**
     * Set the application instance for all models.
     *
     * Called by ModelServiceProvider during boot to inject the container.
     *
     * @param ApplicationInterface $app
     * @return void
     */
    public static function setApplication(ApplicationInterface $app): void
    {
        static::$app = $app;
    }

    /**
     * Get the application instance.
     *
     * @return ApplicationInterface
     * @throws \RuntimeException If application not set
     */
    public static function getApplication(): ApplicationInterface
    {
        if (static::$app === null) {
            throw new \RuntimeException(
                'Model application instance has not been set. Ensure ModelServiceProvider is registered.'
            );
        }

        return static::$app;
    }

    /**
     * Get the database connection from the container.
     *
     * @return Connection
     */
    protected static function resolveConnection(): Connection
    {
        return static::getApplication()->make(Connection::class);
    }

    /**
     * Resolve the full table name with WP prefix.
     *
     * @return string
     */
    public static function resolveTableName(): string
    {
        return static::getApplication()->context()->tableName(static::$table);
    }

    /**
     * Get the primary key column name.
     *
     * @return string
     */
    public static function getPrimaryKey(): string
    {
        return static::$primaryKey;
    }

    /**
     * Get the primary key value.
     *
     * @return mixed
     */
    public function getKey(): mixed
    {
        return $this->attributes[static::$primaryKey] ?? null;
    }

    // -------------------------------------------------------------------------
    //  Mass assignment
    // -------------------------------------------------------------------------

    /**
     * Fill the model with an array of attributes, respecting fillable/guarded.
     *
     * @param array<string, mixed> $attributes
     * @return static
     */
    public function fill(array $attributes): static
    {
        foreach ($attributes as $key => $value) {
            if ($this->isFillable($key)) {
                $this->setAttribute($key, $value);
            }
        }

        return $this;
    }

    /**
     * Force-fill the model (ignores guarded).
     *
     * @param array<string, mixed> $attributes
     * @return static
     */
    public function forceFill(array $attributes): static
    {
        foreach ($attributes as $key => $value) {
            $this->setAttribute($key, $value);
        }

        return $this;
    }

    /**
     * Determine if a key is mass-assignable.
     *
     * @param string $key
     * @return bool
     */
    protected function isFillable(string $key): bool
    {
        // If fillable is defined, attribute must be in it
        if (!empty($this->fillable)) {
            return in_array($key, $this->fillable, true);
        }

        // Otherwise, check that it's not guarded
        return !in_array($key, $this->guarded, true) && $this->guarded !== ['*'];
    }

    // -------------------------------------------------------------------------
    //  Magic accessors
    // -------------------------------------------------------------------------

    /**
     * Magic getter for attribute access.
     *
     * @param string $key
     * @return mixed
     */
    public function __get(string $key): mixed
    {
        // Check relations first
        if (method_exists($this, $key)) {
            return $this->getRelation($key);
        }

        return $this->getAttribute($key);
    }

    /**
     * Magic setter for attribute access.
     *
     * @param string $key
     * @param mixed $value
     * @return void
     */
    public function __set(string $key, mixed $value): void
    {
        $this->setAttribute($key, $value);
    }

    /**
     * Magic isset check.
     *
     * @param string $key
     * @return bool
     */
    public function __isset(string $key): bool
    {
        return isset($this->attributes[$key]) || array_key_exists($key, $this->relations);
    }

    /**
     * Magic unset.
     *
     * @param string $key
     * @return void
     */
    public function __unset(string $key): void
    {
        unset($this->attributes[$key], $this->relations[$key]);
    }

    // -------------------------------------------------------------------------
    //  Query methods
    // -------------------------------------------------------------------------

    /**
     * Create a new QueryBuilder for this model's table.
     *
     * If the model uses SoftDeletes, a `deleted_at IS NULL` scope is
     * applied automatically.
     *
     * @return QueryBuilder
     */
    public static function query(): QueryBuilder
    {
        $connection = static::resolveConnection();
        $tableName = static::resolveTableName();

        $query = new QueryBuilder($connection, $tableName);

        // Apply soft-delete global scope
        $instance = new static();
        if (!$instance->usesSoftDeletes()) {
            return $query;
        }

        /** @var \WPZylos\Framework\Model\Concerns\SoftDeletes $instance */
        return $query->where($instance->deletedAtColumn, '');
    }

    /**
     * Create a raw QueryBuilder without any global scopes.
     *
     * @return QueryBuilder
     */
    public static function newQueryWithoutScopes(): QueryBuilder
    {
        $connection = static::resolveConnection();
        $tableName = static::resolveTableName();

        return new QueryBuilder($connection, $tableName);
    }

    /**
     * Proxy static where() calls to a new query builder.
     *
     * @param string $column
     * @param mixed $operator
     * @param mixed $value
     * @return QueryBuilder
     */
    public static function where(string $column, mixed $operator, mixed $value = null): QueryBuilder
    {
        return static::query()->where($column, $operator, $value);
    }

    /**
     * Get all records.
     *
     * @return ModelCollection
     */
    public static function all(): ModelCollection
    {
        $rows = static::query()->get();

        $models = array_map(
            static fn(object $row) => static::newFromRow($row),
            $rows
        );

        return new ModelCollection($models);
    }

    // -------------------------------------------------------------------------
    //  Scopes
    // -------------------------------------------------------------------------

    /**
     * Handle static scope calls.
     *
     * If a `scopeXxx($query)` method exists, calling `Model::xxx()`
     * will proxy to it with a fresh QueryBuilder.
     *
     * @param string $method
     * @param array<int, mixed> $args
     * @return mixed
     */
    public static function __callStatic(string $method, array $args): mixed
    {
        $scopeMethod = 'scope' . ucfirst($method);

        $instance = new static();

        if (method_exists($instance, $scopeMethod)) {
            $query = static::query();

            return $instance->{$scopeMethod}($query, ...$args);
        }

        throw new \BadMethodCallException(
            sprintf('Call to undefined method %s::%s()', static::class, $method)
        );
    }

    // -------------------------------------------------------------------------
    //  CRUD
    // -------------------------------------------------------------------------

    /**
     * Find a model by its primary key.
     *
     * @param int|string $id
     * @return static|null
     */
    public static function find(int|string $id): ?static
    {
        $row = static::query()
            ->where(static::$primaryKey, $id)
            ->first();

        if ($row === null) {
            return null;
        }

        return static::newFromRow($row);
    }

    /**
     * Find a model by primary key or throw an exception.
     *
     * @param int|string $id
     * @return static
     * @throws \RuntimeException If not found
     */
    public static function findOrFail(int|string $id): static
    {
        $model = static::find($id);

        if ($model === null) {
            throw new \RuntimeException(
                sprintf('%s with %s [%s] not found.', static::class, static::$primaryKey, $id)
            );
        }

        return $model;
    }

    /**
     * Create a new model and persist it to the database.
     *
     * @param array<string, mixed> $attributes
     * @return static
     */
    public static function create(array $attributes): static
    {
        $model = new static($attributes);
        $model->save();

        return $model;
    }

    /**
     * Save the model (insert or update).
     *
     * @return bool
     */
    public function save(): bool
    {
        if (!$this->fireModelEvent('saving')) {
            return false;
        }

        $result = $this->exists ? $this->performUpdate() : $this->performInsert();

        if ($result) {
            $this->fireModelEvent('saved');
        }

        return $result;
    }

    /**
     * Update the model with the given attributes.
     *
     * @param array<string, mixed> $attributes
     * @return bool
     */
    public function update(array $attributes): bool
    {
        $this->fill($attributes);

        return $this->save();
    }

    /**
     * Delete the model from the database.
     *
     * If the model uses SoftDeletes, this is overridden by that trait.
     *
     * @return bool
     */
    public function delete(): bool
    {
        if (!$this->exists) {
            return false;
        }

        if (!$this->fireModelEvent('deleting')) {
            return false;
        }

        $query = static::newQueryWithoutScopes();
        $query->where(static::$primaryKey, $this->attributes[static::$primaryKey]);
        $result = $query->delete();

        if ($result !== false) {
            $this->exists = false;
            $this->fireModelEvent('deleted');

            return true;
        }

        return false;
    }

    /**
     * Perform an INSERT operation.
     *
     * @return bool
     */
    protected function performInsert(): bool
    {
        if (!$this->fireModelEvent('creating')) {
            return false;
        }

        $this->touchTimestamps();

        $data = $this->serializeAttributes();

        // Remove empty primary key for auto-increment
        if (isset($data[static::$primaryKey]) && ($data[static::$primaryKey] === null || $data[static::$primaryKey] === '')) {
            unset($data[static::$primaryKey]);
        }

        $query = static::newQueryWithoutScopes();
        $insertId = $query->insert($data);

        if ($insertId === false) {
            return false;
        }

        $this->attributes[static::$primaryKey] = $insertId;
        $this->exists = true;
        $this->syncOriginal();

        $this->fireModelEvent('created');

        return true;
    }

    /**
     * Perform an UPDATE operation.
     *
     * @return bool
     */
    protected function performUpdate(): bool
    {
        $dirty = $this->serializeDirty();

        // Nothing to update
        if (empty($dirty)) {
            return true;
        }

        if (!$this->fireModelEvent('updating')) {
            return false;
        }

        $this->touchUpdatedAt();

        // Re-serialize to include the updated timestamp
        $dirty = $this->serializeDirty();

        $query = static::newQueryWithoutScopes();
        $query->where(static::$primaryKey, $this->attributes[static::$primaryKey]);
        $result = $query->update($dirty);

        if ($result === false) {
            return false;
        }

        $this->syncOriginal();
        $this->fireModelEvent('updated');

        return true;
    }

    // -------------------------------------------------------------------------
    //  Hydration
    // -------------------------------------------------------------------------

    /**
     * Create a model instance from a database row.
     *
     * @param object $row Database row (stdClass)
     * @return static
     */
    public static function newFromRow(object $row): static
    {
        $model = new static();
        $model->fillFromRow($row);
        $model->exists = true;

        return $model;
    }

    // -------------------------------------------------------------------------
    //  Serialization
    // -------------------------------------------------------------------------

    /**
     * Convert the model to an array, excluding hidden attributes.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $attributes = [];

        foreach ($this->attributes as $key => $value) {
            if (in_array($key, $this->hidden, true)) {
                continue;
            }

            $attributes[$key] = $this->getAttribute($key);
        }

        return $attributes;
    }

    /**
     * Convert the model to a JSON string.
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
     * String representation.
     *
     * @return string
     */
    public function __toString(): string
    {
        return $this->toJson();
    }

    // -------------------------------------------------------------------------
    //  Soft deletes check
    // -------------------------------------------------------------------------

    /**
     * Determine if this model uses soft deletes.
     *
     * Overridden by the SoftDeletes trait to return true.
     *
     * @return bool
     */
    protected function usesSoftDeletes(): bool
    {
        return false;
    }
}

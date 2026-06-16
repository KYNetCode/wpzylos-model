<?php

declare(strict_types=1);

namespace WPZylos\Framework\Model\Concerns;

use WPZylos\Framework\Database\QueryBuilder;

/**
 * Soft delete functionality.
 *
 * Adds deleted_at column support so records are "trashed" rather than
 * permanently removed. Provides restore, forceDelete, withTrashed,
 * and onlyTrashed query scopes.
 *
 * @package WPZylos\Framework\Model
 */
trait SoftDeletes
{
    /**
     * The column name for soft delete timestamp.
     *
     * @var string
     */
    protected string $deletedAtColumn = 'deleted_at';

    /**
     * Check if the model instance is soft-deleted.
     *
     * @return bool
     */
    public function trashed(): bool
    {
        $deletedAt = $this->attributes[$this->deletedAtColumn] ?? null;

        return $deletedAt !== null && $deletedAt !== '';
    }

    /**
     * Soft-delete the model by setting deleted_at.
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

        $this->attributes[$this->deletedAtColumn] = $this->freshTimestamp();

        $query = static::newQueryWithoutScopes();
        $query->where(static::$primaryKey, $this->attributes[static::$primaryKey]);
        $result = $query->update([
            $this->deletedAtColumn => $this->attributes[$this->deletedAtColumn],
        ]);

        if ($result !== false) {
            $this->syncOriginal();
            $this->fireModelEvent('deleted');

            return true;
        }

        return false;
    }

    /**
     * Restore a soft-deleted model.
     *
     * @return bool
     */
    public function restore(): bool
    {
        if (!$this->exists) {
            return false;
        }

        if (!$this->fireModelEvent('restoring')) {
            return false;
        }

        $this->attributes[$this->deletedAtColumn] = '';

        $query = static::newQueryWithoutScopes();
        $query->where(static::$primaryKey, $this->attributes[static::$primaryKey]);
        $result = $query->update([
            $this->deletedAtColumn => '',
        ]);

        if ($result !== false) {
            $this->syncOriginal();
            $this->fireModelEvent('restored');

            return true;
        }

        return false;
    }

    /**
     * Permanently delete the model from the database.
     *
     * @return bool
     */
    public function forceDelete(): bool
    {
        if (!$this->exists) {
            return false;
        }

        if (!$this->fireModelEvent('forceDeleting')) {
            return false;
        }

        $query = static::newQueryWithoutScopes();
        $query->where(static::$primaryKey, $this->attributes[static::$primaryKey]);
        $result = $query->delete();

        if ($result !== false) {
            $this->exists = false;
            $this->fireModelEvent('forceDeleted');

            return true;
        }

        return false;
    }

    /**
     * Query scope to include soft-deleted records.
     *
     * @param QueryBuilder $query
     * @return QueryBuilder
     */
    public function scopeWithTrashed(QueryBuilder $query): QueryBuilder
    {
        // Return query without adding the soft-delete constraint.
        // The caller must use this on a raw query (newQueryWithoutScopes).
        return $query;
    }

    /**
     * Query scope to return only soft-deleted records.
     *
     * @param QueryBuilder $query
     * @return QueryBuilder
     */
    public function scopeOnlyTrashed(QueryBuilder $query): QueryBuilder
    {
        return $query->where($this->deletedAtColumn, '!=', '');
    }

    /**
     * Get a query that includes trashed records.
     *
     * @return QueryBuilder
     */
    public static function withTrashed(): QueryBuilder
    {
        return static::newQueryWithoutScopes();
    }

    /**
     * Get a query that returns only trashed records.
     *
     * @return QueryBuilder
     */
    public static function onlyTrashed(): QueryBuilder
    {
        $instance = new static();
        $query = static::newQueryWithoutScopes();

        return $query->where($instance->deletedAtColumn, '!=', '');
    }

    /**
     * Check if the model uses soft deletes.
     *
     * @return bool
     */
    protected function usesSoftDeletes(): bool
    {
        return true;
    }
}

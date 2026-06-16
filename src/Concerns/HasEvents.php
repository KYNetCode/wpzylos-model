<?php

declare(strict_types=1);

namespace WPZylos\Framework\Model\Concerns;

/**
 * Model event/hook system.
 *
 * Allows registering callbacks for lifecycle events: creating, created,
 * updating, updated, deleting, deleted, saving, saved. Uses a static
 * boot pattern so each model class can define its own listeners.
 *
 * @package WPZylos\Framework\Model
 */
trait HasEvents
{
    /**
     * Registered event listeners per model class.
     *
     * @var array<string, array<string, callable[]>>
     */
    protected static array $eventListeners = [];

    /**
     * Track which model classes have been booted.
     *
     * @var array<string, bool>
     */
    protected static array $booted = [];

    /**
     * Boot the model if it hasn't been booted yet.
     *
     * Calls the static boot() method on first instantiation.
     *
     * @return void
     */
    protected function bootIfNotBooted(): void
    {
        $class = static::class;

        if (!isset(static::$booted[$class])) {
            static::$booted[$class] = true;
            static::boot();
        }
    }

    /**
     * Bootstrap the model.
     *
     * Override in child classes to register model events.
     *
     * @return void
     */
    protected static function boot(): void
    {
        // Child classes override this to register events.
    }

    /**
     * Register an event listener for this model.
     *
     * @param string $event Event name (creating, created, updating, etc.)
     * @param callable $callback Callback function
     * @return void
     */
    public static function registerModelEvent(string $event, callable $callback): void
    {
        static::$eventListeners[static::class][$event][] = $callback;
    }

    /**
     * Fire a model event and return whether it should proceed.
     *
     * "before" events (creating, updating, deleting, saving) can cancel
     * the operation by returning false. "after" events are informational.
     *
     * @param string $event Event name
     * @return bool True if operation should proceed
     */
    protected function fireModelEvent(string $event): bool
    {
        $class = static::class;

        if (!isset(static::$eventListeners[$class][$event])) {
            return true;
        }

        foreach (static::$eventListeners[$class][$event] as $callback) {
            $result = $callback($this);

            // "Before" events can cancel by returning false
            if ($result === false && in_array($event, ['creating', 'updating', 'deleting', 'saving', 'restoring', 'forceDeleting'], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Register a "creating" event listener.
     *
     * @param callable $callback
     * @return void
     */
    public static function creating(callable $callback): void
    {
        static::registerModelEvent('creating', $callback);
    }

    /**
     * Register a "created" event listener.
     *
     * @param callable $callback
     * @return void
     */
    public static function created(callable $callback): void
    {
        static::registerModelEvent('created', $callback);
    }

    /**
     * Register an "updating" event listener.
     *
     * @param callable $callback
     * @return void
     */
    public static function updating(callable $callback): void
    {
        static::registerModelEvent('updating', $callback);
    }

    /**
     * Register an "updated" event listener.
     *
     * @param callable $callback
     * @return void
     */
    public static function updated(callable $callback): void
    {
        static::registerModelEvent('updated', $callback);
    }

    /**
     * Register a "deleting" event listener.
     *
     * @param callable $callback
     * @return void
     */
    public static function deleting(callable $callback): void
    {
        static::registerModelEvent('deleting', $callback);
    }

    /**
     * Register a "deleted" event listener.
     *
     * @param callable $callback
     * @return void
     */
    public static function deleted(callable $callback): void
    {
        static::registerModelEvent('deleted', $callback);
    }

    /**
     * Register a "saving" event listener (fires on both create and update).
     *
     * @param callable $callback
     * @return void
     */
    public static function saving(callable $callback): void
    {
        static::registerModelEvent('saving', $callback);
    }

    /**
     * Register a "saved" event listener (fires on both create and update).
     *
     * @param callable $callback
     * @return void
     */
    public static function saved(callable $callback): void
    {
        static::registerModelEvent('saved', $callback);
    }

    /**
     * Clear all registered events for this model.
     *
     * @return void
     */
    public static function flushEventListeners(): void
    {
        unset(static::$eventListeners[static::class]);
        unset(static::$booted[static::class]);
    }
}

<?php

declare(strict_types=1);

namespace WPZylos\Framework\Model;

use WPZylos\Framework\Core\Contracts\ApplicationInterface;

/**
 * Model resolver.
 *
 * Resolves model class names and creates new model instances from
 * the container. Serves as a central factory registered as a singleton.
 *
 * @package WPZylos\Framework\Model
 */
class ModelResolver
{
    /**
     * @var ApplicationInterface
     */
    private ApplicationInterface $app;

    /**
     * Create resolver.
     *
     * @param ApplicationInterface $app
     */
    public function __construct(ApplicationInterface $app)
    {
        $this->app = $app;
    }

    /**
     * Resolve a model instance by class name.
     *
     * @template T of Model
     * @param class-string<T> $modelClass
     * @param array<string, mixed> $attributes
     * @return T
     */
    public function resolve(string $modelClass, array $attributes = []): Model
    {
        return new $modelClass($attributes);
    }

    /**
     * Find a model by class and primary key.
     *
     * @template T of Model
     * @param class-string<T> $modelClass
     * @param int|string $id
     * @return T|null
     */
    public function find(string $modelClass, int|string $id): ?Model
    {
        return $modelClass::find($id);
    }

    /**
     * Get the application instance.
     *
     * @return ApplicationInterface
     */
    public function getApplication(): ApplicationInterface
    {
        return $this->app;
    }
}

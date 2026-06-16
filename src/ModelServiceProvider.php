<?php

declare(strict_types=1);

namespace WPZylos\Framework\Model;

use WPZylos\Framework\Core\Contracts\ApplicationInterface;
use WPZylos\Framework\Core\ServiceProvider;

/**
 * Model service provider.
 *
 * Registers the Model resolver in the container and injects the
 * Application instance into the base Model class during boot so
 * that models can resolve the database Connection and table names.
 *
 * @package WPZylos\Framework\Model
 */
class ModelServiceProvider extends ServiceProvider
{
    /**
     * Register model bindings in the container.
     *
     * @param ApplicationInterface $app
     * @return void
     */
    public function register(ApplicationInterface $app): void
    {
        parent::register($app);

        $this->singleton('model.resolver', fn(): ModelResolver => new ModelResolver($app));
    }

    /**
     * Boot the model layer.
     *
     * Injects the Application instance into the base Model class
     * so all models can access the container, Connection, and Context.
     *
     * @param ApplicationInterface $app
     * @return void
     */
    public function boot(ApplicationInterface $app): void
    {
        Model::setApplication($app);
    }
}

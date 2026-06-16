<?php

declare(strict_types=1);

namespace WPZylos\Framework\Model\Concerns;

/**
 * Automatic timestamp management.
 *
 * Auto-sets created_at and updated_at columns on create/update operations.
 *
 * @package WPZylos\Framework\Model
 */
trait HasTimestamps
{
    /**
     * Get the current timestamp string.
     *
     * @return string MySQL-formatted timestamp
     */
    protected function freshTimestamp(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    /**
     * Set the created_at timestamp on the model.
     *
     * @return void
     */
    protected function touchCreatedAt(): void
    {
        if (!$this->timestamps || $this->createdAtColumn === null) {
            return;
        }

        $this->attributes[$this->createdAtColumn] = $this->freshTimestamp();
    }

    /**
     * Set the updated_at timestamp on the model.
     *
     * @return void
     */
    protected function touchUpdatedAt(): void
    {
        if (!$this->timestamps || $this->updatedAtColumn === null) {
            return;
        }

        $this->attributes[$this->updatedAtColumn] = $this->freshTimestamp();
    }

    /**
     * Set both created_at and updated_at timestamps.
     *
     * @return void
     */
    protected function touchTimestamps(): void
    {
        $this->touchCreatedAt();
        $this->touchUpdatedAt();
    }

    /**
     * Touch only the updated_at timestamp and persist.
     *
     * @return bool
     */
    public function touch(): bool
    {
        $this->touchUpdatedAt();

        return $this->save();
    }
}

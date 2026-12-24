<?php

namespace Orchid\Screen\Concerns;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Queue\QueueableCollection;
use Illuminate\Contracts\Queue\QueueableEntity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\Attributes\WithoutRelations;
use Illuminate\Queue\SerializesAndRestoresModelIdentifiers;
use Laravel\SerializableClosure\SerializableClosure;
use ReflectionClass;
use ReflectionProperty;

/**
 * This trait is designed for managing the state of Eloquent models. It uses
 * the SerializesModels functionality to ensure proper serialization of the model
 * when working with queues and allows loading the state of the model from the database.
 *
 * Use this trait in classes where you need to load the model's state
 * from the database, such as in screens or other components that work with models.
 */
trait ModelStateRetrievable
{
    use SerializesAndRestoresModelIdentifiers;

    /**
     * Prepare the instance values for serialization.
     *
     * @return array<string, mixed>
     */
    public function __serialize()
    {
        $values = [];
        $screen = new ReflectionClass($this);

        foreach ($screen->getProperties(ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->isStatic() || ! $property->isInitialized($this)) {
                continue;
            }

            $value = $this->getPropertyValue($property);

            if ($property->hasDefaultValue() && $value === $property->getDefaultValue()) {
                continue;
            }

            $values[$property->getName()] = $this->serializeScreenValue($value, $property, $screen);
        }

        return $values;
    }

    /** @param ReflectionClass<object> $screen */
    private function serializeScreenValue(
        mixed $value,
        ReflectionProperty $property,
        ReflectionClass $screen,
    ): mixed {
        // Unsaved models have no identifier to restore from the database.
        if ($value instanceof Model && ! $value->exists) {
            return $value;
        }

        if ($value instanceof \Closure) {
            return new SerializableClosure($value);
        }

        if ($value instanceof QueueableEntity || $value instanceof QueueableCollection) {
            return $this->getSerializedPropertyValue(
                $value,
                $screen->getAttributes(WithoutRelations::class) === []
                    && $property->getAttributes(WithoutRelations::class) === []
            );
        }

        return new SignedValue($value);
    }

    /**
     * Restore the model after serialization.
     *
     *
     * @param array<string, mixed> $values
     *
     * @throws BindingResolutionException
     * @throws \ReflectionException
     *
     * @return void
     */
    public function __unserialize(array $values)
    {
        $default = $this->getDefaultPropertyWithConstructor();

        $values = array_merge($default, $values);

        $properties = (new ReflectionClass($this))->getProperties();

        foreach ($properties as $property) {
            if ($property->isStatic()) {
                continue;
            }

            $name = $property->getName();

            if (! array_key_exists($name, $values)) {
                continue;
            }

            $value = $values[$name];

            if ($value instanceof SignedValue) {
                $restored = $value->restore();
            } elseif ($value instanceof SerializableClosure) {
                $restored = $value->getClosure();
            } else {
                $restored = $this->getRestoredPropertyValue($value);
            }

            $property->setValue($this, $restored);
        }
    }

    /**
     * Get the property value for the given property.
     *
     *
     * @return mixed
     */
    protected function getPropertyValue(ReflectionProperty $property)
    {
        return $property->getValue($this);
    }

    /**
     * @throws BindingResolutionException
     * @throws \ReflectionException
     *
     * @return array<string, mixed>
     */
    protected function getDefaultPropertyWithConstructor(): array
    {
        $default = app()->make(static::class);

        $defaultReflection = (new ReflectionClass($default))->getProperties();

        return collect($defaultReflection)
            ->filter(fn (ReflectionProperty $property): bool => $property->isInitialized($default))
            ->mapWithKeys(fn (ReflectionProperty $property): array => [
                $property->getName() => $property->getValue($default),
            ])
            ->all();
    }
}

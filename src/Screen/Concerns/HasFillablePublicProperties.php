<?php

namespace Orchid\Screen\Concerns;

use Illuminate\Support\Collection;
use Orchid\Screen\Repository;
use Orchid\Screen\Screen;

trait HasFillablePublicProperties
{
    /**
     * Fills the public properties of the object with values from the given repository.
     *
     * @param Repository $repository The repository containing the values to fill the properties with.
     */
    protected function fillPublicProperty(Repository $repository): void
    {
        $this->getPublicPropertyNames()
            ->each(function (string $property) use ($repository): void {
                $default = property_exists($this, $property) && isset($this->$property)
                    ? $this->$property
                    : null;

                $this->$property = $repository->get($property, $default);
            });
    }

    /**
     * Retrieves the names of all public properties of the object.
     *
     * @return Collection<int, string> The names of the public properties.
     */
    protected function getPublicPropertyNames(): Collection
    {
        $properties = (new \ReflectionClass(static::class))->getProperties(
            \ReflectionProperty::IS_PUBLIC
        );
        $baseProperties = (new \ReflectionClass(Screen::class))->getProperties(
            \ReflectionProperty::IS_PUBLIC
        );

        return collect($properties)
            ->mapWithKeys(fn (\ReflectionProperty $property): array => [$property->getName() => $property])
            ->filter(fn (\ReflectionProperty $property): bool => ! $property->isStatic())
            ->except(array_map(
                fn (\ReflectionProperty $property): string => $property->getName(),
                $baseProperties
            ))
            ->keys();
    }
}

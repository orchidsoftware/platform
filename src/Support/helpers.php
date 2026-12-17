<?php

declare(strict_types=1);

use Orchid\Alert\Alert;
use Orchid\Filters\HttpFilter;
use Orchid\Support\Color;

if (! function_exists('alert')) {
    /**
     * Helper function to send an alert.
     */
    function alert(?string $message = null, Color $color = Color::INFO): Alert
    {
        $notifier = app(Alert::class);

        if ($message !== null) {
            return $notifier->message($message, $color);
        }

        return $notifier;
    }
}

if (! function_exists('is_sort')) {
    function is_sort(string $property): bool
    {
        return (new HttpFilter)->isSortedBy($property);
    }
}

if (! function_exists('get_sort')) {
    function get_sort(string $property): ?string
    {
        return (new HttpFilter)->sortDirection($property);
    }
}

if (! function_exists('get_filter')) {
    /**
     * @return string|array<array-key, mixed>|null
     */
    function get_filter(string $property)
    {
        return (new HttpFilter)->filterValue($property);
    }
}

if (! function_exists('get_filter_string')) {
    /**
     * @return string
     */
    function get_filter_string(string $property): ?string
    {
        $filter = get_filter($property);

        if (is_array($filter) && (isset($filter['from']) || isset($filter['to']))) {
            return sprintf('%s - %s', $filter['from'] ?? '', $filter['to'] ?? '');
        }

        if (is_array($filter)) {
            return implode(', ', $filter);
        }

        return $filter;
    }
}

if (! function_exists('revert_sort')) {
    function revert_sort(string $property): string
    {
        return get_sort($property) === 'asc' ? '-'.$property : $property;
    }
}

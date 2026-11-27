<?php

declare(strict_types=1);

namespace App\Models;

final class TrainRoute extends Model
{
    public static function fromSoapResponse(object $raw): static
    {
        $root = $raw->return ?? $raw;

        $description = isset($root->train_description) && is_object($root->train_description)
            ? self::mapDescription($root->train_description)
            : null;

        $routes = array_map(
            static fn (object $route): array => self::mapRoute($route),
            self::normalizeList($root->route_list ?? null),
        );
        $routes = array_values($routes);

        return new static([
            'train_description' => $description,
            'routes' => $routes,
        ]);
    }

    /** @return array<string, mixed>|null */
    public function description(): ?array
    {
        return $this->get('train_description');
    }

    /** @return list<array<string, mixed>> */
    public function routes(): array
    {
        return $this->get('routes', []);
    }

    /** @return array<string, mixed> */
    private static function mapDescription(object $description): array
    {
        return [
            'number' => self::str($description->number ?? null),
            'name' => self::str($description->name ?? null),
            'from' => self::str($description->from ?? null),
            'to' => self::str($description->to ?? null),
            'departure_date' => self::str($description->departure_date ?? null),
            'arrival_date' => self::str($description->arrival_date ?? null),
            'travel_time' => self::str($description->travel_time ?? null),
            'distance' => self::str($description->distance ?? null),
            'schedule' => self::str($description->schedule ?? null),
            'category' => self::str($description->category ?? null),
            'category_desc' => self::str($description->category_desc ?? null),
            'checkin' => self::str($description->checkin ?? null),
            'note' => self::str($description->note ?? null),
        ];
    }

    /** @return array<string, mixed> */
    private static function mapRoute(object $route): array
    {
        $stops = array_map(
            static fn (object $stop): array => [
                'stop' => self::str($stop->stop ?? null),
                'arrival_time' => self::str($stop->arrival_time ?? null),
                'departure_time' => self::str($stop->departure_time ?? null),
                'stop_time' => self::str($stop->stop_time ?? null),
            ],
            self::normalizeList($route->stop_list ?? null),
        );

        return [
            'name' => self::str($route->name ?? null),
            'from' => self::str($route->from ?? null),
            'to' => self::str($route->to ?? null),
            'stops' => $stops,
        ];
    }

    /**
     * SoapClient collapses a maxOccurs="unbounded" element to a single object when
     * only one instance is present, instead of an array with one item.
     *
     * @return list<object>
     */
    private static function normalizeList(mixed $value): array
    {
        if ($value === null) {
            return [];
        }

        $items = is_array($value) ? array_values($value) : [$value];

        return array_values(array_filter($items, 'is_object'));
    }

    private static function str(mixed $value): ?string
    {
        return is_scalar($value) ? (string) $value : null;
    }
}

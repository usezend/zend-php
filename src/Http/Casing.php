<?php

declare(strict_types=1);

namespace UseZend\Http;

/**
 * Key conversion between the SDK's camelCase arrays and the API's snake_case
 * JSON, plus response normalisation (`_id` → `id`, drop `__v`).
 *
 * @internal
 */
final class Casing
{
    /**
     * camelCase keys → snake_case, recursively. Keys already in snake_case are
     * left as they are. Values under a $passThrough key (e.g. templateParams,
     * whose keys are the caller's template variable names) are not converted.
     *
     * @param list<string> $passThrough
     */
    public static function toSnake(mixed $value, array $passThrough = []): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if (array_is_list($value)) {
            return array_map(static fn ($v) => self::toSnake($v, $passThrough), $value);
        }
        $out = [];
        foreach ($value as $key => $v) {
            $key = (string) $key;
            $out[self::snakeKey($key)] = in_array($key, $passThrough, true) ? self::asObject($v) : self::toSnake($v, $passThrough);
        }
        return $out;
    }

    /** snake_case keys → camelCase, recursively. */
    public static function toCamel(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if (array_is_list($value)) {
            return array_map(static fn ($v) => self::toCamel($v), $value);
        }
        $out = [];
        foreach ($value as $key => $v) {
            $out[self::camelKey((string) $key)] = self::toCamel($v);
        }
        return $out;
    }

    /**
     * Map `_id` to `id` and drop the internal `__v` key, recursively, so callers
     * always get `id` even when an endpoint returns a raw database document. An
     * existing `id` wins over a sibling `_id`.
     */
    public static function normalize(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if (array_is_list($value)) {
            return array_map(static fn ($v) => self::normalize($v), $value);
        }
        $out = [];
        foreach ($value as $key => $v) {
            if ($key === '__v') {
                continue;
            }
            if ($key === '_id') {
                if (!array_key_exists('id', $value)) {
                    $out['id'] = self::normalize($v);
                }
                continue;
            }
            $out[$key] = self::normalize($v);
        }
        return $out;
    }

    private static function snakeKey(string $key): string
    {
        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $key));
    }

    private static function camelKey(string $key): string
    {
        return (string) preg_replace_callback('/_([a-z0-9])/', static fn (array $m) => strtoupper($m[1]), $key);
    }

    /** An empty PHP array would encode as a JSON list; pass-through values are objects. */
    private static function asObject(mixed $value): mixed
    {
        return $value === [] ? new \stdClass() : $value;
    }
}

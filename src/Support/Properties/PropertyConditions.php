<?php

namespace Trinavo\LivewirePageBuilder\Support\Properties;

/**
 * Decides whether a property is shown, from the values the block has right now.
 *
 * A condition is ['property' => name, 'values' => [...], 'not' => bool] as written by
 * BlockProperty::visibleWhen() / hiddenWhen(). Every condition on a property must pass.
 * Hiding never clears a value: switching back shows the field with what it had.
 */
final class PropertyConditions
{
    /**
     * Matches any value that is not empty: visibleWhen('backgroundImage', PropertyConditions::FILLED).
     */
    public const FILLED = '__pb_filled__';

    /**
     * @param  array<int, array{property: string, values: array, not?: bool}>  $conditions
     * @param  array<string, mixed>  $values  current values, defaults already merged in
     */
    public static function passes(array $conditions, array $values): bool
    {
        foreach ($conditions as $condition) {
            $matches = self::matches($condition['values'] ?? [], $values[$condition['property']] ?? null);

            if ($matches === ($condition['not'] ?? false)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The names of the properties these conditions read.
     *
     * @return array<int, string>
     */
    public static function controllers(array $conditions): array
    {
        return array_values(array_unique(array_column($conditions, 'property')));
    }

    /**
     * Loose on purpose: a select stores '3' where the block author wrote 3, and a
     * checkbox can come back from the browser as true, 1 or "1".
     */
    private static function matches(array $expected, mixed $actual): bool
    {
        foreach ($expected as $value) {
            if ($value === self::FILLED) {
                if (self::filled($actual)) {
                    return true;
                }

                continue;
            }

            if (is_bool($value)) {
                if ((bool) filter_var($actual, FILTER_VALIDATE_BOOLEAN) === $value) {
                    return true;
                }

                continue;
            }

            if (! is_array($actual) && (string) ($actual ?? '') === (string) ($value ?? '')) {
                return true;
            }
        }

        return false;
    }

    private static function filled(mixed $value): bool
    {
        if (is_array($value)) {
            // Multilingual content: filled when any language has text.
            if (isset($value['values']) && is_array($value['values'])) {
                return array_filter($value['values'], fn ($v) => trim(strip_tags((string) $v)) !== '') !== [];
            }

            return $value !== [];
        }

        return $value !== null && $value !== false && trim((string) $value) !== '';
    }
}

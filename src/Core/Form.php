<?php

declare(strict_types=1);

namespace App\Core;

/** Accessible form fields: every input has a label, and errors are linked to it. */
final class Form
{
    /**
     * @param array<string, string> $errors
     * @param array<array-key, mixed> $old
     */
    public function __construct(private readonly string $csrf, private readonly array $errors, private readonly array $old)
    {
    }

    public function open(string $action, bool $files = false, string $class = 'form'): string
    {
        return sprintf(
            '<form method="post" action="%s" class="%s"%s><input type="hidden" name="_csrf" value="%s">',
            e(url($action)),
            e($class),
            $files ? ' enctype="multipart/form-data"' : '',
            e($this->csrf),
        );
    }

    /** One-button form, for actions that change something. */
    public function button(string $action, string $label, string $class = 'button button-quiet', string $confirm = ''): string
    {
        $ask = $confirm === '' ? '' : ' data-confirm="' . e($confirm) . '"';

        return $this->open($action, false, 'inline-form') . sprintf('<button class="%s"%s>%s</button></form>', e($class), $ask, e($label));
    }

    /** @param array<string, string|int> $attributes */
    public function input(string $name, string $label, string $type = 'text', mixed $value = '', string $hint = '', array $attributes = []): string
    {
        $shown = in_array($type, ['password', 'file'], true) ? '' : sprintf(' value="%s"', e($this->value($name, $value)));

        return $this->wrap($name, $label, $hint, static fn (string $aria): string => sprintf(
            '<input type="%s" id="%s" name="%s"%s%s%s>',
            e($type),
            e($name),
            e($name),
            $shown,
            $aria,
            self::attributes($attributes),
        ));
    }

    public function textarea(string $name, string $label, mixed $value = '', string $hint = '', int $rows = 4): string
    {
        return $this->wrap($name, $label, $hint, fn (string $aria): string => sprintf(
            '<textarea id="%s" name="%s" rows="%d"%s>%s</textarea>',
            e($name),
            e($name),
            $rows,
            $aria,
            e($this->value($name, $value)),
        ));
    }

    /**
     * @param array<array-key, string> $options value => label
     * @param array<string, string|int> $attributes
     */
    public function select(string $name, string $label, array $options, mixed $value = '', string $hint = '', string $empty = 'Choose one', array $attributes = []): string
    {
        $current = $this->value($name, $value);
        $html = $empty === '' ? '' : '<option value="">' . e($empty) . '</option>';
        foreach ($options as $key => $text) {
            $html .= sprintf('<option value="%s"%s>%s</option>', e($key), (string) $key === $current ? ' selected' : '', e($text));
        }

        return $this->wrap($name, $label, $hint, static fn (string $aria): string => sprintf(
            '<select id="%s" name="%s"%s%s>%s</select>',
            e($name),
            e($name),
            $aria,
            self::attributes($attributes),
            $html,
        ));
    }

    public function summary(): string
    {
        if ($this->errors === []) {
            return '';
        }
        $items = '';
        foreach ($this->errors as $field => $message) {
            $items .= sprintf('<li><a href="#%s">%s</a></li>', e($field), e($message));
        }

        return '<div class="notice notice-error" role="alert"><p>Check these details:</p><ul>' . $items . '</ul></div>';
    }

    private function value(string $name, mixed $fallback): string
    {
        $value = $this->old[$name] ?? $fallback;

        return is_scalar($value) ? (string) $value : '';
    }

    /** @param callable(string): string $control */
    private function wrap(string $name, string $label, string $hint, callable $control): string
    {
        $error = $this->errors[$name] ?? '';
        $described = array_filter([$hint === '' ? '' : "{$name}-hint", $error === '' ? '' : "{$name}-error"]);
        $aria = ($described === [] ? '' : ' aria-describedby="' . e(implode(' ', $described)) . '"') . ($error === '' ? '' : ' aria-invalid="true"');

        return '<div class="field"><label for="' . e($name) . '">' . e($label) . '</label>'
            . ($hint === '' ? '' : '<p class="hint" id="' . e($name) . '-hint">' . e($hint) . '</p>')
            . $control($aria)
            . ($error === '' ? '' : '<p class="field-error" id="' . e($name) . '-error">' . e($error) . '</p>')
            . '</div>';
    }

    /** @param array<string, string|int> $attributes */
    private static function attributes(array $attributes): string
    {
        $html = '';
        foreach ($attributes as $key => $value) {
            $html .= sprintf(' %s="%s"', $key, e($value));
        }

        return $html;
    }
}

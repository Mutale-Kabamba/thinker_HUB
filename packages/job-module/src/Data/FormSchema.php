<?php

namespace Thinker\JobModule\Data;

use Illuminate\Support\Str;

/**
 * Turns the raw form_fields / document_requests JSON stored on a listing into
 * validated value objects with stable keys, and builds validation rules.
 */
final class FormSchema
{
    /**
     * @param  array<int, FormField>  $fields
     * @param  array<int, DocumentRequest>  $documents
     */
    public function __construct(
        public readonly array $fields = [],
        public readonly array $documents = [],
    ) {}

    /**
     * @param  array<int, mixed>|null  $rawFields
     * @param  array<int, mixed>|null  $rawDocuments
     */
    public static function fromArrays(?array $rawFields, ?array $rawDocuments): self
    {
        return new self(self::normalizeFields($rawFields ?? []), self::normalizeDocuments($rawDocuments ?? []));
    }

    /**
     * Stable key from a label: lowercased, non-alphanumerics to "_", duplicates suffixed _2, _3, ...
     *
     * @param  array<string, true>  $used
     */
    public static function keyFor(string $label, int $index, string $fallbackPrefix, array &$used): string
    {
        $base = Str::snake(Str::slug($label, '_')) ?: ($fallbackPrefix.'_'.$index);
        $key = $base;
        $suffix = 2;
        while (isset($used[$key])) {
            $key = $base.'_'.$suffix++;
        }
        $used[$key] = true;

        return $key;
    }

    /**
     * @param  array<int, mixed>  $raw
     * @return array<int, FormField>
     */
    public static function normalizeFields(array $raw): array
    {
        $out = [];
        $used = [];

        foreach (array_values($raw) as $index => $item) {
            if ($item instanceof FormField) {
                $item = $item->toArray();
            }
            if (! is_array($item)) {
                continue;
            }

            $label = trim((string) ($item['label'] ?? ''));
            if ($label === '') {
                continue;
            }

            $type = (string) ($item['type'] ?? 'text');
            if (! in_array($type, FormField::TYPES, true)) {
                $type = 'text';
            }

            $rawOptions = $item['options'] ?? '';
            $options = is_array($rawOptions)
                ? $rawOptions
                : explode(',', (string) $rawOptions);
            $options = array_values(array_filter(array_map(fn ($v) => trim((string) $v), $options), fn ($v) => $v !== ''));

            $out[] = new FormField(
                key: self::keyFor($label, $index, 'field', $used),
                label: $label,
                type: $type,
                options: $options,
                placeholder: trim((string) ($item['placeholder'] ?? '')),
                required: (bool) ($item['required'] ?? false),
            );
        }

        return $out;
    }

    /**
     * @param  array<int, mixed>  $raw
     * @return array<int, DocumentRequest>
     */
    public static function normalizeDocuments(array $raw): array
    {
        $out = [];
        $used = [];
        $ceiling = max(1, (int) config('job-module.documents.max_size_mb', 20));

        foreach (array_values($raw) as $index => $item) {
            if ($item instanceof DocumentRequest) {
                $item = $item->toArray();
            }
            if (! is_array($item)) {
                continue;
            }

            $label = trim((string) ($item['label'] ?? ''));
            if ($label === '') {
                continue;
            }

            $types = (string) ($item['accepted_types'] ?? 'pdf_doc');
            if (! array_key_exists($types, DocumentRequest::TYPE_RULES)) {
                $types = 'pdf_doc';
            }

            $out[] = new DocumentRequest(
                key: self::keyFor($label, $index, 'doc', $used),
                label: $label,
                acceptedTypes: $types,
                maxSizeMb: max(1, min($ceiling, (int) ($item['max_size_mb'] ?? 5))),
                required: (bool) ($item['required'] ?? false),
            );
        }

        return $out;
    }

    /**
     * Validation rules for an application against this schema.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:60'],
        ];

        foreach ($this->fields as $field) {
            $rules['answers.'.$field->key] = $field->rules();
        }

        foreach ($this->documents as $doc) {
            $rules['documents.'.$doc->key] = $doc->rules();
        }

        return $rules;
    }

    /** @return array<string, string> Friendly attribute names for validation messages. */
    public function attributes(): array
    {
        $attrs = [];
        foreach ($this->fields as $field) {
            $attrs['answers.'.$field->key] = $field->label;
        }
        foreach ($this->documents as $doc) {
            $attrs['documents.'.$doc->key] = $doc->label;
        }

        return $attrs;
    }

    /**
     * Snapshot answers as {key,label,type,value} rows, so later form edits don't change past answers.
     *
     * @param  array<string, mixed>  $answers
     * @return array<int, array{key: string, label: string, type: string, value: mixed}>
     */
    public function snapshotAnswers(array $answers): array
    {
        $rows = [];
        foreach ($this->fields as $field) {
            $value = $answers[$field->key] ?? null;
            if ($field->type === 'checkbox') {
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            } elseif (is_string($value)) {
                $value = trim($value);
            }

            $rows[] = ['key' => $field->key, 'label' => $field->label, 'type' => $field->type, 'value' => $value];
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'fields' => array_map(fn (FormField $f) => $f->toArray(), $this->fields),
            'documents' => array_map(fn (DocumentRequest $d) => $d->toArray(), $this->documents),
        ];
    }
}

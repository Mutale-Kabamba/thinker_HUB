<?php

namespace Thinker\JobModule\Data;

use Illuminate\Validation\Rule;

final class FormField
{
    public const TYPES = ['text', 'email', 'phone', 'url', 'number', 'textarea', 'select', 'checkbox'];

    /** @param array<int, string> $options */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $type = 'text',
        public readonly array $options = [],
        public readonly string $placeholder = '',
        public readonly bool $required = false,
    ) {}

    /** @return array<int, mixed> */
    public function rules(): array
    {
        $rules = [$this->required ? 'required' : 'nullable'];

        return array_merge($rules, match ($this->type) {
            'textarea' => ['string', 'max:5000'],
            'email' => ['email', 'max:190'],
            'url' => ['url', 'max:500'],
            'number' => ['numeric'],
            'select' => ['string', Rule::in($this->options)],
            'checkbox' => $this->required ? ['accepted'] : ['boolean'],
            default => ['string', 'max:500'],
        });
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'type' => $this->type,
            'options' => $this->options,
            'placeholder' => $this->placeholder,
            'required' => $this->required,
        ];
    }
}

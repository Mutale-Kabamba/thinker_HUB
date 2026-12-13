<?php

namespace Thinker\JobModule\Data;

final class DocumentRequest
{
    public const TYPE_RULES = [
        'pdf' => ['label' => 'PDF (.pdf)', 'mimes' => ['pdf']],
        'pdf_doc' => ['label' => 'PDF or Word (.pdf, .doc, .docx)', 'mimes' => ['pdf', 'doc', 'docx']],
        'image' => ['label' => 'Image (.png, .jpg, .jpeg, .webp)', 'mimes' => ['png', 'jpg', 'jpeg', 'webp']],
        'any_archive' => ['label' => 'PDF, Office, Image, or ZIP', 'mimes' => ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg', 'zip']],
    ];

    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $acceptedTypes = 'pdf_doc',
        public readonly int $maxSizeMb = 5,
        public readonly bool $required = false,
    ) {}

    /** @return array<int, string> */
    public function mimes(): array
    {
        return self::TYPE_RULES[$this->acceptedTypes]['mimes'];
    }

    public function typesLabel(): string
    {
        return self::TYPE_RULES[$this->acceptedTypes]['label'];
    }

    /** Value for an <input accept="..."> attribute. */
    public function accept(): string
    {
        return implode(',', array_map(fn ($m) => '.'.$m, $this->mimes()));
    }

    /** @return array<int, string> */
    public function rules(): array
    {
        return [
            $this->required ? 'required' : 'nullable',
            'file',
            'mimes:'.implode(',', $this->mimes()),
            'max:'.($this->maxSizeMb * 1024),
        ];
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'accepted_types' => $this->acceptedTypes,
            'accept' => $this->accept(),
            'types_label' => $this->typesLabel(),
            'max_size_mb' => $this->maxSizeMb,
            'required' => $this->required,
        ];
    }
}

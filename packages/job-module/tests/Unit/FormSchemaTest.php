<?php

namespace Thinker\JobModule\Tests\Unit;

use Thinker\JobModule\Data\FormSchema;
use Thinker\JobModule\Tests\TestCase;

class FormSchemaTest extends TestCase
{
    public function test_keys_are_stable_and_deduplicated_and_empty_labels_skipped(): void
    {
        $schema = FormSchema::fromArrays([
            ['label' => 'Years of Experience', 'type' => 'number'],
            ['label' => 'Years of experience!', 'type' => 'weird'],
            ['label' => '   '],
            'not-an-array',
        ], [
            ['label' => 'CV', 'accepted_types' => 'nope', 'max_size_mb' => 999],
            ['label' => 'CV', 'max_size_mb' => 0],
        ]);

        $this->assertSame(['years_of_experience', 'years_of_experience_2'], array_map(fn ($f) => $f->key, $schema->fields));
        $this->assertSame('text', $schema->fields[1]->type, 'unknown types fall back to text');

        $this->assertSame(['cv', 'cv_2'], array_map(fn ($d) => $d->key, $schema->documents));
        $this->assertSame('pdf_doc', $schema->documents[0]->acceptedTypes);
        $this->assertSame(20, $schema->documents[0]->maxSizeMb, 'clamped to 20');
        $this->assertSame(1, $schema->documents[1]->maxSizeMb, 'clamped to 1');
    }

    public function test_rules_follow_field_types(): void
    {
        $schema = FormSchema::fromArrays([
            ['label' => 'Email', 'type' => 'email', 'required' => true],
            ['label' => 'Bio', 'type' => 'textarea'],
            ['label' => 'Agree', 'type' => 'checkbox', 'required' => true],
            ['label' => 'Level', 'type' => 'select', 'options' => 'Junior, Senior'],
        ], [['label' => 'Photo', 'accepted_types' => 'image', 'max_size_mb' => 3, 'required' => true]]);

        $rules = $schema->rules();

        $this->assertSame(['required', 'email', 'max:190'], $rules['answers.email']);
        $this->assertSame(['nullable', 'string', 'max:5000'], $rules['answers.bio']);
        $this->assertSame(['required', 'accepted'], $rules['answers.agree']);
        $this->assertSame(['Junior', 'Senior'], $schema->fields[3]->options);
        $this->assertSame(['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:3072'], $rules['documents.photo']);
    }

    public function test_answers_are_snapshotted_with_labels(): void
    {
        $schema = FormSchema::fromArrays([
            ['label' => 'Agree', 'type' => 'checkbox'],
            ['label' => 'Name', 'type' => 'text'],
        ], []);

        $this->assertSame([
            ['key' => 'agree', 'label' => 'Agree', 'type' => 'checkbox', 'value' => true],
            ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'value' => 'Ada'],
        ], $schema->snapshotAnswers(['agree' => '1', 'name' => '  Ada ']));
    }
}

<div class="job-module-apply">
    @if ($submitted)
        <div role="status">
            <h3>Application received</h3>
            @if ($referenceCode)
                <p>Your reference code is <strong>{{ $referenceCode }}</strong>. We've emailed you a copy.</p>
                @if ($trackingUrl)
                    <p><a href="{{ $trackingUrl }}">Track your application</a></p>
                @endif
            @else
                <p>Thank you. We've received your application.</p>
            @endif
        </div>
    @elseif (! $open)
        <p role="alert">This opportunity is no longer accepting applications.</p>
    @else
        <form wire:submit="submit" novalidate>
            @error('listing') <p role="alert">{{ $message }}</p> @enderror

            <div style="position:absolute;left:-10000px" aria-hidden="true">
                <label>Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
            </div>

            <label>Full name *
                <input type="text" wire:model="name" autocomplete="name" required>
            </label>
            @error('name') <p role="alert">{{ $message }}</p> @enderror

            <label>Email *
                <input type="email" wire:model="email" autocomplete="email" required>
            </label>
            @error('email') <p role="alert">{{ $message }}</p> @enderror

            <label>Phone
                <input type="tel" wire:model="phone" autocomplete="tel">
            </label>
            @error('phone') <p role="alert">{{ $message }}</p> @enderror

            @foreach ($schema->fields as $field)
                <div wire:key="field-{{ $field->key }}">
                    @if ($field->type === 'checkbox')
                        <label><input type="checkbox" wire:model="answers.{{ $field->key }}"> {{ $field->label }}{{ $field->required ? ' *' : '' }}</label>
                    @else
                        <label>{{ $field->label }}{{ $field->required ? ' *' : '' }}
                            @if ($field->type === 'textarea')
                                <textarea wire:model="answers.{{ $field->key }}" rows="4" placeholder="{{ $field->placeholder }}"></textarea>
                            @elseif ($field->type === 'select')
                                <select wire:model="answers.{{ $field->key }}">
                                    <option value="">Choose…</option>
                                    @foreach ($field->options as $option)
                                        <option value="{{ $option }}">{{ $option }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="{{ ['phone' => 'tel', 'url' => 'url', 'email' => 'email', 'number' => 'number'][$field->type] ?? 'text' }}"
                                       wire:model="answers.{{ $field->key }}" placeholder="{{ $field->placeholder }}">
                            @endif
                        </label>
                    @endif
                    @error('answers.'.$field->key) <p role="alert">{{ $message }}</p> @enderror
                </div>
            @endforeach

            @foreach ($schema->documents as $doc)
                <div wire:key="doc-{{ $doc->key }}">
                    <label>{{ $doc->label }}{{ $doc->required ? ' *' : '' }}
                        <input type="file" wire:model="documents.{{ $doc->key }}" accept="{{ $doc->accept() }}">
                    </label>
                    <small>{{ $doc->typesLabel() }}, up to {{ $doc->maxSizeMb }} MB</small>
                    @error('documents.'.$doc->key) <p role="alert">{{ $message }}</p> @enderror
                </div>
            @endforeach

            <button type="submit" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="submit">Submit application</span>
                <span wire:loading wire:target="submit">Submitting…</span>
            </button>
        </form>
    @endif
</div>

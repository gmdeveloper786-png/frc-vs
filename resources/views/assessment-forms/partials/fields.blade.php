@php
    $values = $values ?? [];
    $lockedFieldNames = array_map('strval', (array) ($lockedFieldNames ?? []));
    $normalizeChoiceValue = function ($value): string {
        if (is_array($value)) {
            $value = collect($value)->first(fn ($item) => filled($item));
        }

        return is_scalar($value) ? trim((string) $value) : '';
    };
@endphp

@foreach((array) ($schema['sections'] ?? []) as $section)
    @php
        $sectionFields = collect((array) ($section['fields'] ?? []));
    @endphp
    <section class="assessment-form-section">
        <h6>{{ $section['title'] ?? 'Section' }}</h6>
        <div class="assessment-form-grid">
            @foreach($sectionFields as $field)
                @php
                    $name = (string) ($field['name'] ?? '');
                    $type = (string) ($field['type'] ?? 'text');
                    $label = (string) ($field['label'] ?? $name);
                    $options = (array) ($field['options'] ?? []);
                    if (array_key_exists('other', $options)) {
                        $otherOptionLabel = $options['other'];
                        unset($options['other']);
                        $options['other'] = $otherOptionLabel;
                    }
                    $fieldError = $errors->first("data.$name");
                    $isLocked = in_array($name, $lockedFieldNames, true)
                        || (bool) ($field['locked'] ?? false)
                        || (bool) ($field['readonly'] ?? false);
                    $groupWith = (string) ($field['group_with'] ?? '');
                    $inferredParent = str_ends_with($name, '_detail') ? substr($name, 0, -7) : '';
                    $isGroupedChild = $groupWith !== ''
                        || ($inferredParent !== '' && $sectionFields->contains(fn ($candidate) => (string) ($candidate['name'] ?? '') === $inferredParent));
                    $childFields = $sectionFields
                        ->filter(fn ($candidate) => (string) ($candidate['group_with'] ?? '') === $name || (string) ($candidate['name'] ?? '') === $name.'_detail')
                        ->values();
                @endphp
                @continue($name === '' || $isGroupedChild)

                <div class="assessment-form-field {{ $type === 'textarea' ? 'assessment-form-field--wide' : '' }}">
                    <label class="form-label">{{ $label }}</label>

                    @if($isLocked)
                        @if($type === 'checkbox_group')
                            @php
                                $selected = (array) old("data.$name", data_get($values, $name, []));
                                foreach ($childFields as $childField) {
                                    $showWhen = (array) ($childField['show_when'] ?? []);
                                    $showWhenContains = (string) ($showWhen['contains'] ?? '');
                                    $childNameForSelection = (string) ($childField['name'] ?? '');
                                    if (
                                        (string) ($showWhen['field'] ?? '') === $name
                                        && $showWhenContains !== ''
                                        && filled(old("data.$childNameForSelection", data_get($values, $childNameForSelection)))
                                    ) {
                                        $selected[] = $showWhenContains;
                                    }
                                }
                                $selected = array_values(array_unique(array_map('strval', $selected)));
                                $selectedLabels = collect($selected)
                                    ->map(fn ($item) => $options[$item] ?? ucfirst(str_replace('_', ' ', (string) $item)))
                                    ->filter()
                                    ->values();
                            @endphp
                            @foreach($selected as $lockedValue)
                                <input type="hidden" name="data[{{ $name }}][]" value="{{ $lockedValue }}">
                            @endforeach
                            @if($selectedLabels->isNotEmpty())
                                <div class="assessment-form-readonly-chip-list">
                                    @foreach($selectedLabels as $selectedLabel)
                                        <span class="assessment-form-readonly-chip">{{ $selectedLabel }}</span>
                                    @endforeach
                                </div>
                            @else
                                <div class="assessment-form-readonly-value">-</div>
                            @endif
                        @elseif(in_array($type, ['radio', 'select'], true))
                            @php
                                $selected = $normalizeChoiceValue(old("data.$name", data_get($values, $name, '')));
                                $selectedLabel = filled($selected)
                                    ? ($options[$selected] ?? ucfirst(str_replace('_', ' ', (string) $selected)))
                                    : '-';
                            @endphp
                            <input type="hidden" name="data[{{ $name }}]" value="{{ $selected }}">
                            <div class="assessment-form-readonly-value">{{ $selectedLabel }}</div>
                        @else
                            @php
                                $lockedValue = old("data.$name", data_get($values, $name, ''));
                            @endphp
                            <input type="hidden" name="data[{{ $name }}]" value="{{ $lockedValue }}">
                            <div class="assessment-form-readonly-value">{{ filled($lockedValue) ? $lockedValue : '-' }}</div>
                        @endif
                    @elseif($type === 'textarea')
                        @php
                            $textareaValue = old("data.$name", data_get($values, $name, ''));
                        @endphp
                        <textarea name="data[{{ $name }}]" rows="4" class="form-control @if($fieldError) is-invalid @endif">{{ $textareaValue }}</textarea>
                    @elseif($type === 'checkbox_group')
                        @php
                            $selected = (array) old("data.$name", data_get($values, $name, []));
                            foreach ($childFields as $childField) {
                                $showWhen = (array) ($childField['show_when'] ?? []);
                                $showWhenContains = (string) ($showWhen['contains'] ?? '');
                                $childNameForSelection = (string) ($childField['name'] ?? '');
                                if (
                                    (string) ($showWhen['field'] ?? '') === $name
                                    && $showWhenContains !== ''
                                    && filled(old("data.$childNameForSelection", data_get($values, $childNameForSelection)))
                                ) {
                                    $selected[] = $showWhenContains;
                                }
                            }
                            $selected = array_values(array_unique(array_map('strval', $selected)));
                        @endphp
                        <div class="assessment-form-check-grid @if($fieldError) is-invalid @endif">
                            @foreach($options as $value => $optionLabel)
                                <label class="assessment-form-check">
                                    <input type="checkbox" name="data[{{ $name }}][]" value="{{ $value }}" data-assessment-form-field="{{ $name }}" data-assessment-form-value="{{ $value }}" @checked(in_array((string) $value, $selected, true))>
                                    <span>{{ $optionLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    @elseif($type === 'radio')
                        @php
                            $selected = $normalizeChoiceValue(old("data.$name", data_get($values, $name, '')));
                        @endphp
                        <div class="assessment-form-check-grid @if($fieldError) is-invalid @endif">
                            @foreach($options as $value => $optionLabel)
                                <label class="assessment-form-check">
                                    <input type="radio" name="data[{{ $name }}]" value="{{ $value }}" @checked((string) $selected === (string) $value)>
                                    <span>{{ $optionLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    @elseif($type === 'select')
                        @php
                            $selected = $normalizeChoiceValue(old("data.$name", data_get($values, $name, '')));
                        @endphp
                        <select name="data[{{ $name }}]" class="form-control @if($fieldError) is-invalid @endif">
                            <option value="">Select</option>
                            @foreach($options as $value => $optionLabel)
                                <option value="{{ $value }}" @selected((string) $selected === (string) $value)>{{ $optionLabel }}</option>
                            @endforeach
                        </select>
                    @else
                        @php
                            $textValue = old("data.$name", data_get($values, $name, ''));
                        @endphp
                        <input type="text" name="data[{{ $name }}]" value="{{ $textValue }}" class="form-control @if($fieldError) is-invalid @endif">
                    @endif

                    @if($childFields->isNotEmpty())
                        <div class="assessment-form-nested-fields">
                            @foreach($childFields as $childField)
                                @php
                                    $childName = (string) ($childField['name'] ?? '');
                                    $childType = (string) ($childField['type'] ?? 'text');
                                    $childLabel = (string) ($childField['label'] ?? $childName);
                                    $childError = $errors->first("data.$childName");
                                    $showWhen = (array) ($childField['show_when'] ?? []);
                                    $showWhenField = (string) ($showWhen['field'] ?? '');
                                    $showWhenContains = (string) ($showWhen['contains'] ?? '');
                                    $childValue = old("data.$childName", data_get($values, $childName, ''));
                                    $isConditional = $showWhenField !== '' && $showWhenContains !== '';
                                    $isVisible = ! $isConditional
                                        || in_array($showWhenContains, $selected ?? [], true)
                                        || filled($childValue);
                                @endphp
                                @continue($childName === '')

                                <div class="assessment-form-nested-field @if($isConditional) assessment-form-conditional-field @endif"
                                     @if($isConditional)
                                         data-show-when-field="{{ $showWhenField }}"
                                         data-show-when-contains="{{ $showWhenContains }}"
                                         style="{{ $isVisible ? '' : 'display:none;' }}"
                                     @endif>
                                    <label class="form-label">{{ $childLabel }}</label>
                                    @if($childType === 'textarea')
                                        <textarea name="data[{{ $childName }}]" rows="3" class="form-control @if($childError) is-invalid @endif" @disabled(! $isVisible)>{{ $childValue }}</textarea>
                                    @else
                                        <input type="text" name="data[{{ $childName }}]" value="{{ $childValue }}" class="form-control @if($childError) is-invalid @endif" @disabled(! $isVisible)>
                                    @endif
                                    @if($childError)
                                        <div class="invalid-feedback d-block">{{ $childError }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($fieldError)
                        <div class="invalid-feedback d-block">{{ $fieldError }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endforeach

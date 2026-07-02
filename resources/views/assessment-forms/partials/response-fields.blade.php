@php
    $values = $values ?? [];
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
        $visibleFields = $sectionFields
            ->filter(function (array $field) use ($values, $sectionFields): bool {
                $name = (string) ($field['name'] ?? '');
                $type = (string) ($field['type'] ?? 'text');
                $value = data_get($values, $name);

                if ($name === '') {
                    return false;
                }

                if ($type === 'checkbox_group') {
                    $hasVisibleChild = $sectionFields
                        ->filter(fn ($candidate) => (string) ($candidate['group_with'] ?? '') === $name || (string) ($candidate['name'] ?? '') === $name.'_detail')
                        ->contains(function ($candidate) use ($values): bool {
                            return filled(data_get($values, (string) ($candidate['name'] ?? '')));
                        });

                    if ($hasVisibleChild) {
                        return true;
                    }

                    return collect((array) $value)->filter(fn ($item) => filled($item))->isNotEmpty();
                }

                return filled($value);
            })
            ->values();
    @endphp
    @continue($visibleFields->isEmpty())

    <section class="assessment-form-section">
        <h6>{{ $section['title'] ?? 'Section' }}</h6>
        <div class="assessment-form-response-grid">
            @foreach($visibleFields as $field)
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
                    $value = data_get($values, $name);
                    $groupWith = (string) ($field['group_with'] ?? '');
                    $inferredParent = str_ends_with($name, '_detail') ? substr($name, 0, -7) : '';
                    $isGroupedChild = $groupWith !== ''
                        || ($inferredParent !== '' && $sectionFields->contains(fn ($candidate) => (string) ($candidate['name'] ?? '') === $inferredParent));
                    $childFields = $visibleFields
                        ->filter(fn ($candidate) => (string) ($candidate['group_with'] ?? '') === $name || (string) ($candidate['name'] ?? '') === $name.'_detail')
                        ->values();
                @endphp
                @continue($name === '' || $isGroupedChild)

                <div class="assessment-form-response-item {{ $type === 'textarea' ? 'assessment-form-response-item--wide' : '' }}">
                    <div class="assessment-form-response-label">{{ $label }}</div>
                    <div class="assessment-form-response-value">
                        @if($type === 'checkbox_group')
                            @php
                                $chipChildFields = $childFields
                                    ->filter(function ($childField) use ($values): bool {
                                        $childName = (string) ($childField['name'] ?? '');
                                        return filled(data_get($values, $childName))
                                            && (
                                                ($childField['display_as'] ?? '') === 'chip'
                                                || str_ends_with($childName, '_detail')
                                            );
                                    })
                                    ->values();
                                $chipChildTriggerValues = $chipChildFields
                                    ->map(fn ($childField) => (string) data_get($childField, 'show_when.contains', ''))
                                    ->filter()
                                    ->all();
                                $selectedValues = array_map('strval', (array) $value);
                                $selectedLabels = collect($options)
                                    ->filter(fn ($optionLabel, $optionKey) => in_array((string) $optionKey, $selectedValues, true)
                                        && ! in_array((string) $optionKey, $chipChildTriggerValues, true))
                                    ->map(fn ($optionLabel) => $optionLabel)
                                    ->filter()
                                    ->values();
                                $childChipLabels = $chipChildFields
                                    ->map(function ($childField) use ($values): string {
                                        $childName = (string) ($childField['name'] ?? '');
                                        return trim((string) data_get($values, $childName, ''));
                                    })
                                    ->filter()
                                    ->values();
                                $allChipLabels = $selectedLabels->merge($childChipLabels);
                            @endphp
                            @if($allChipLabels->isNotEmpty())
                                <div class="assessment-form-chip-list">
                                    @foreach($allChipLabels as $selectedLabel)
                                        <span class="assessment-form-chip">{{ $selectedLabel }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        @elseif(in_array($type, ['radio', 'select'], true))
                            @php
                                $choiceValue = $normalizeChoiceValue($value);
                            @endphp
                            {{ $choiceValue ? ($options[$choiceValue] ?? ucfirst(str_replace('_', ' ', $choiceValue))) : '-' }}
                        @else
                            <span style="white-space:pre-wrap;overflow-wrap:anywhere;">{{ filled($value) ? $value : '-' }}</span>
                        @endif
                    </div>

                    @if($childFields->isNotEmpty())
                        @php
                            $nestedChildFields = $childFields
                                ->reject(function ($childField) use ($type): bool {
                                    $childName = (string) ($childField['name'] ?? '');
                                    return $type === 'checkbox_group'
                                        && (
                                            ($childField['display_as'] ?? '') === 'chip'
                                            || str_ends_with($childName, '_detail')
                                        );
                                })
                                ->values();
                        @endphp
                        @if($nestedChildFields->isNotEmpty())
                            <div class="assessment-form-response-nested">
                            @foreach($nestedChildFields as $childField)
                                @php
                                    $childName = (string) ($childField['name'] ?? '');
                                    $childType = (string) ($childField['type'] ?? 'text');
                                    $childLabel = (string) ($childField['label'] ?? $childName);
                                    $childOptions = (array) ($childField['options'] ?? []);
                                    $childValue = data_get($values, $childName);
                                @endphp
                                @continue($childName === '')

                                <div class="assessment-form-response-nested-item">
                                    <div class="assessment-form-response-label">{{ $childLabel }}</div>
                                    <div class="assessment-form-response-value">
                                        @if($childType === 'checkbox_group')
                                            @php
                                                $childSelectedLabels = collect((array) $childValue)
                                                    ->map(fn ($item) => $childOptions[$item] ?? ucfirst(str_replace('_', ' ', (string) $item)))
                                                    ->filter()
                                                    ->values();
                                            @endphp
                                            <div class="assessment-form-chip-list">
                                                @foreach($childSelectedLabels as $childSelectedLabel)
                                                    <span class="assessment-form-chip">{{ $childSelectedLabel }}</span>
                                                @endforeach
                                            </div>
                                        @elseif(in_array($childType, ['radio', 'select'], true))
                                            @php
                                                $childChoiceValue = $normalizeChoiceValue($childValue);
                                            @endphp
                                            {{ $childChoiceValue ? ($childOptions[$childChoiceValue] ?? ucfirst(str_replace('_', ' ', $childChoiceValue))) : '-' }}
                                        @else
                                            <span style="white-space:pre-wrap;overflow-wrap:anywhere;">{{ $childValue }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @endif
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endforeach

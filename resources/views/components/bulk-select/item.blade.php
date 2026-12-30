@props([
    'value',
])

<td
    {{ $attributes->class('bulk-select__item') }}
    x-bind="selectItem"
>
    <input type="checkbox" value="{{ $value }}" />
</td>

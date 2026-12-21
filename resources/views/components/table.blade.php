<table class="md-table">
    <thead>
        <tr>
            @foreach(($columns ?? []) as $column)
                <th @class([
                    'md-number' => $column['numeric'] ?? false,
                    'md-center' => ($column['align'] ?? null) === 'center',
                    'md-start' => ($column['align'] ?? null) === 'start',
                    'md-end' => ($column['align'] ?? null) === 'end',
                ])>{{ $column['label'] }}</th>
            @endforeach
        </tr>
    </thead>

    <tbody>
        @forelse(($rows ?? []) as $row)
            <tr>
                @foreach(($columns ?? []) as $column)
                    <td @class([
                        'md-number' => $column['numeric'] ?? false,
                        'md-center' => ($column['align'] ?? null) === 'center',
                        'md-start' => ($column['align'] ?? null) === 'start',
                        'md-end' => ($column['align'] ?? null) === 'end',
                    ])>
                        {{ $row[$column['key']] ?? '' }}
                    </td>
                @endforeach
            </tr>
        @empty
            @if(isset($emptyMessage) && $emptyMessage !== '')
                <tr>
                    <td class="md-table-empty md-center"
                        colspan="{{ max(1, count($columns ?? [])) }}">
                        {{ $emptyMessage }}
                    </td>
                </tr>
            @endif
        @endforelse
    </tbody>
</table>

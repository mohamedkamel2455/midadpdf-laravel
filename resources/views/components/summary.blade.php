<section class="md-summary md-keep-together">
    @foreach(($totals ?? []) as $item)
        <div @class([
            'md-summary-row',
            'md-summary-final' => $item['highlight'] ?? false
        ])>
            <span>{{ $item['label'] }}</span>
            <strong class="md-number">
                {{ $item['value'] }}
            </strong>
        </div>
    @endforeach
</section>

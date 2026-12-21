<section class="md-panel md-information">
    @if(!empty($heading))
        <h3>{{ $heading }}</h3>
    @endif

    @foreach(($fields ?? []) as $label => $value)
        <div class="md-information-row">
            <span class="md-muted">{{ $label }}</span>
            <strong>{{ $value }}</strong>
        </div>
    @endforeach
</section>

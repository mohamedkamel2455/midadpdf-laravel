<div class="md-branding">
    @if(!empty($company['logo']))
        <img class="md-logo"
             src="{{ $company['logo'] }}"
             alt="{{ $company['name'] ?? '' }}">
    @endif

    <div class="md-brand-details">
        <h2>{{ $company['name'] ?? '' }}</h2>

        @foreach(['address', 'phone', 'email', 'website'] as $field)
            @if(!empty($company[$field]))
                <div class="md-muted">
                    {{ $company[$field] }}
                </div>
            @endif
        @endforeach
    </div>
</div>

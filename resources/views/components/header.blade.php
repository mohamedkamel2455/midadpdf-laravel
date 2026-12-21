<header class="md-document-header">
    @include('midadpdf::components.branding', [
        'company' => $company ?? []
    ])

    <div class="md-header-details">
        <h1>{{ $documentTitle ?? '' }}</h1>

        @foreach(($documentMeta ?? []) as $label => $value)
            <div class="md-muted">
                {{ $label }}: {{ $value }}
            </div>
        @endforeach
    </div>
</header>

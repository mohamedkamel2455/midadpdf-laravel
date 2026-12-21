<section class="md-signatures md-keep-together">
    @foreach(($signatures ?? []) as $signature)
        <div class="md-signature">
            <div class="md-signature-line"></div>
            <strong>{{ $signature['label'] ?? '' }}</strong>

            @if(!empty($signature['name']))
                <div>{{ $signature['name'] }}</div>
            @endif
        </div>
    @endforeach
</section>

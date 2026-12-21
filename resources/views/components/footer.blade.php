<footer class="md-document-footer">
    @foreach(($footerLines ?? []) as $line)
        <div>{{ $line }}</div>
    @endforeach
</footer>

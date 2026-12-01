<footer class="classic-footer">
    <div class="classic-container classic-footer-inner">
        <div>
            <strong>{{ setting('general.identity.name') }}</strong>
            @if ($address = setting('general.identity.address'))<p>{{ $address }}</p>@endif
        </div>
        <nav class="classic-nav">
            @foreach (menu('footer') as $item)
                <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <x-dk::credit class="classic-credit" />
    </div>
</footer>

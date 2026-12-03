<footer class="minimal-footer">
    <p>
        <strong>{{ setting('general.identity.name') }}</strong>
        @if ($address = setting('general.identity.address'))<br>{{ $address }}@endif
        @if ($phone = setting('general.identity.phone'))<br>{{ $phone }}@endif
        @if ($email = setting('general.identity.email'))<br><a href="mailto:{{ $email }}">{{ $email }}</a>@endif
    </p>
    <nav class="minimal-nav">
        @foreach (menu('footer') as $item)
            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
        @endforeach
    </nav>
    <x-dk::credit class="minimal-credit" />
</footer>

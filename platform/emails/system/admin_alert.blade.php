<h2 style="font-family:Arial,sans-serif">{{ $heading }}</h2>
@foreach ($details as $label => $value)
    <p style="font-family:Arial,sans-serif;white-space:pre-line"><strong>{{ $label }}:</strong> {{ $value }}</p>
@endforeach
<p style="font-family:Arial,sans-serif"><a href="{{ url('/manage') }}">Open the admin area</a></p>

@if ($summaryHtml !== '')
    <div class="leading-relaxed [&_a]:underline [&_blockquote]:border-l-2 [&_blockquote]:pl-3 [&_h2]:font-semibold [&_h3]:font-semibold [&_ol]:list-decimal [&_ul]:list-disc [&_ol]:pl-5 [&_ul]:pl-5 {{ $class ?? '' }}">
        {!! $summaryHtml !!}
    </div>
@endif

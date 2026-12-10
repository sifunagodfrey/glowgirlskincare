@php($grade = $score ?? null)
<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $grade !== null && $grade >= \App\Services\AiSeo\BlogGrade::TARGET ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-50 text-amber-900' }}">
    @if($grade !== null){{ $grade }}/100 · @endif{{ \App\Services\AiSeo\BlogGrade::label($grade) }}
</span>

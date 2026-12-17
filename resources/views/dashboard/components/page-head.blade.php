{{-- With $countId the line under the title is the page script's to fill, holding $subtitle until then
     so it starts near its final height; with $buttonId the head carries the page's one action. --}}
<header class="dash-head">
    <div class="dash-head-text">
        <p class="eyebrow d-none d-lg-block mb-1">{{ $eyebrow }}</p>
        <h1 class="store-heading">{{ $title }}</h1>
        @isset($countId)
        <p class="dash-head-line" id="{{ $countId }}" aria-live="polite">{{ $subtitle ?? "\u{00A0}" }}</p>
        @elseif (! empty($subtitle))
        <p class="dash-head-line">{{ $subtitle }}</p>
        @endisset
    </div>
    @isset($buttonId)
    <button class="btn btn-primary dash-head-action" id="{{ $buttonId }}">
        <x-icon name="plus"/><span class="d-none d-sm-inline">{{ $buttonLabel }}</span><span class="d-sm-none">{{ Str::before($buttonLabel, ' ') }}</span>
    </button>
    @endisset
    <button class="disc disc-md disc-calm border-0 d-lg-none dash-head-account" type="button"
            data-bs-toggle="offcanvas" data-bs-target="#moreSheet"
            aria-label="Conta de {{ auth()->user()->username }}">{{ mb_strtoupper(mb_substr(auth()->user()->username, 0, 1)) }}</button>
</header>

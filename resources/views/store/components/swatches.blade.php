<span class="swatch-set">@foreach ($colorSet->colors as $color)@if ($hex = $color->cssHex())<span class="swatch" style="background:{{ $hex }}"></span>@endif @endforeach</span>

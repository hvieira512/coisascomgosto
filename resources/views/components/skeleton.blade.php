{{-- Pulsing rows standing in for what the page's script loads; it replaces them
     wholesale. With $cols they are table rows. --}}
@props(['rows' => 4, 'cols' => null])
@for ($i = 0; $i < $rows; $i++)
@if ($cols)
<tr class="placeholder-glow" aria-hidden="true"><td colspan="{{ $cols }}"><span class="placeholder placeholder-row"></span></td></tr>
@else
<span class="placeholder-glow d-block mb-2" aria-hidden="true"><span class="placeholder placeholder-row"></span></span>
@endif
@endfor

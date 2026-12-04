{{-- Rows in the shape of the real ones, pulsing until the page's script replaces them. As many as
     the route says there will be ($rows), up to what fills a screen, so the page under them keeps its place. --}}
@for ($i = 0; $i < min($rows ?? 6, 8); $i++)
<tr class="placeholder-glow dash-rows-loading" aria-hidden="true">
    <td class="dash-row-lead"><span class="placeholder dash-row-thumb"></span></td>
    <td><span class="placeholder col-6 d-block mb-2"></span><span class="placeholder col-3 d-block"></span></td>
    <td class="dash-row-wide" colspan="{{ ($columns ?? 4) - 2 }}"><span class="placeholder rounded-pill col-4" style="height:28px"></span></td>
</tr>
@endfor

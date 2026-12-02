{{-- Rows in the shape of the real ones, pulsing until the page's script replaces them. As many as
     the route says there will be ($rows), up to what fills a screen, so the page under them keeps its place. --}}
@for ($i = 0; $i < min($rows ?? 6, 8); $i++)
<li class="dash-row placeholder-glow dash-rows-loading" aria-hidden="true" style="--dash-cols: 64px minmax(0,1fr) 120px 100px">
    <span class="placeholder dash-row-thumb"></span>
    <span><span class="placeholder col-6 d-block mb-2"></span><span class="placeholder col-3 d-block"></span></span>
    <span class="placeholder rounded-pill dash-row-wide" style="height:28px"></span>
    <span class="placeholder rounded-pill dash-row-wide" style="height:28px"></span>
</li>
@endfor

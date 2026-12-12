@php($pageGuide = app(\App\Services\PageGuide::class)->forCurrentPage())
<button type="button" class="fl-guide-launcher" data-guide-open aria-label="Open this page’s guide" aria-haspopup="dialog" aria-controls="page-guide" title="Page guide" hidden>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5.5C9 3.5 5.5 3.5 3 4.5v15c2.5-1 6-1 9 1 3-2 6.5-2 9-1v-15c-2.5-1-6-1-9 1Zm0 0v15"/><path d="M6 8h3M6 11h3m6-3h3m-3 3h3"/></svg>
</button>
<dialog id="page-guide" class="fl-guide-dialog" data-guide-dialog aria-labelledby="page-guide-title">
    <header class="fl-guide-header"><div><span>FIRST LOVE · A LITTLE GUIDANCE</span><h2 id="page-guide-title">Your page companion.</h2></div><button type="button" data-guide-close aria-label="Close page guide" autofocus>×</button></header>
    <div class="fl-guide-content">{!! $pageGuide['html'] !!}</div>
    <footer class="fl-guide-footer">SSMG · SSSHABBIE SHEPHERDING MUUSSSTTT GO.</footer>
</dialog>

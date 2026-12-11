<!doctype html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $ui['page_title'] }}: {{ $status }} {{ $statusText }}">
    <title>{{ $ui['page_title'] }} — {{ $status }} {{ $statusText }}</title>
    <style>
        :root { color-scheme: light; font: 14px/1.5 system-ui, sans-serif; color: #1e293b; background: #f1f5f9; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; }
        main { max-width: 1440px; margin: auto; display: grid; gap: 16px; }
        header, section, #jsonViewer, .response-message { background: #fff; border: 1px solid #dbe3ee; border-radius: 12px; }
        header { padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; }
        .request, .tools { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .method { padding: 4px 9px; border-radius: 5px; background: #4f46e5; color: white; font-size: 11px; font-weight: 700; }
        .path { font: 600 14px ui-monospace, monospace; overflow-wrap: anywhere; }
        .status { padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; }
        .status-success { color: #047857; background: #ecfdf5; }
        .status-danger { color: #b91c1c; background: #fef2f2; }
        input, button { padding: 7px 10px; border: 1px solid #cbd5e1; border-radius: 7px; background: white; color: inherit; font: inherit; }
        button { cursor: pointer; }
        button:hover { background: #f8fafc; }
        .response-message { padding: 12px 16px; }
        .security-notice { border-color: #fbbf24; background: #fffbeb; color: #92400e; }
        section { overflow: hidden; }
        .section-head { padding: 12px 16px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; gap: 12px; }
        h2 { margin: 0; font-size: 12px; text-transform: uppercase; letter-spacing: .05em; }
        .text-danger { color: #b91c1c; }
        .count { color: #4f46e5; font: 12px ui-monospace, monospace; }
        .table-responsive { overflow-x: auto; }
        .data-table { width: 100%; border-collapse: collapse; text-align: left; }
        html[dir="rtl"] body { text-align: right; }
        html[dir="rtl"] .path, .data-table, #jsonViewer pre { direction: ltr; text-align: left; }
        html[dir="rtl"] input { text-align: right; }
        .data-table th, .data-table td { padding: 9px 12px; border-bottom: 1px solid #e8edf4; vertical-align: top; }
        .data-table th { background: #f8fafc; color: #64748b; font-size: 11px; text-transform: uppercase; }
        .data-table tbody tr:hover { background: #f8fafc; }
        .kv-key { width: 220px; background: #f8fafc; }
        .col-index { width: 42px; color: #94a3b8; text-align: center; }
        .val-null { color: #94a3b8; font-style: italic; }
        .val-num { color: #2563eb; font-family: ui-monospace, monospace; }
        .val-link { color: #4f46e5; overflow-wrap: anywhere; }
        .badge { display: inline-block; padding: 1px 7px; border-radius: 5px; font-size: 11px; }
        .badge-success { color: #047857; background: #ecfdf5; }
        .badge-danger { color: #b91c1c; background: #fef2f2; }
        .badge-subtle { color: #475569; background: #f1f5f9; }
        .badge-list { display: flex; gap: 4px; flex-wrap: wrap; }
        .val-empty { color: #64748b; }
        .empty-state, .scalar-data-card { padding: 18px; }
        .truncation-notice { padding: 8px 12px; color: #92400e; background: #fffbeb; border-top: 1px solid #fde68a; font-size: 12px; }
        .nested-details { margin: 3px 0; border: 1px solid #e2e8f0; border-radius: 7px; }
        .nested-summary { padding: 6px 9px; background: #f8fafc; cursor: pointer; }
        .nested-content { padding: 5px; }
        #jsonViewer { padding: 14px; }
        #jsonViewer pre { margin: 10px 0 0; overflow: auto; white-space: pre; }
        @media (max-width: 640px) { body { padding: 10px; } header { align-items: stretch; } .tools { width: 100%; } input { flex: 1; min-width: 120px; } }
    </style>
</head>
<body>
<main>
    <header>
        <div class="request">
            <span class="method">{{ $reqMethod }}</span>
            <span class="path">{{ $reqPath }}</span>
            <span class="status {{ $statusClass }}">{{ $status }} {{ $statusText }}</span>
        </div>
        <div class="tools">
            <input id="tableFilter" type="search" placeholder="{{ $ui['filter_placeholder'] }}" aria-label="{{ $ui['filter_aria_label'] }}">
            <button id="collapseToggle" type="button">{{ $ui['collapse_all'] }}</button>
            <button id="jsonToggle" type="button">{{ $ui['show_json'] }}</button>
        </div>
    </header>

    @if(!empty($message))
        <div class="response-message">{{ $message }}</div>
    @endif

    @if($hasRedactions)
        <div class="response-message security-notice" role="status">{{ $ui['redacted_notice'] }}</div>
    @endif

    @foreach($sections as $section)
        <section>
            <div class="section-head">
                <h2 class="{{ $section['titleClass'] ?? '' }}">{{ $section['title'] }}</h2>
                @if(!empty($section['badge']))<span class="count">{{ $section['badge'] }}</span>@endif
            </div>
            <div class="section-content">{!! $section['content'] !!}</div>
        </section>
    @endforeach

    <section id="jsonViewer" hidden>
        <h2>{{ $ui['raw_json'] }}</h2>
        <pre><code>{{ $jsonRaw }}</code></pre>
    </section>
</main>
<script>
(() => {
    const labels = @json($ui);
    const filter = document.getElementById('tableFilter');
    filter.addEventListener('input', () => {
        const query = filter.value.trim().toLocaleLowerCase();
        document.querySelectorAll('.data-table tbody tr').forEach(row => {
            row.hidden = !row.innerText.toLocaleLowerCase().includes(query);
        });
    });

    const nested = [...document.querySelectorAll('.nested-details')];
    const collapse = document.getElementById('collapseToggle');
    collapse.addEventListener('click', () => {
        const open = nested.some(item => !item.open);
        nested.forEach(item => { item.open = open; });
        collapse.textContent = open ? labels.collapse_all : labels.expand_all;
    });

    const json = document.getElementById('jsonViewer');
    const jsonToggle = document.getElementById('jsonToggle');
    jsonToggle.addEventListener('click', () => {
        json.hidden = !json.hidden;
        jsonToggle.textContent = json.hidden ? labels.show_json : labels.hide_json;
    });
})();
</script>
</body>
</html>

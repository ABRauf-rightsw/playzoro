@if(($creative->settings['provider']??'banner')==='direct')
    <a data-sponsor-link rel="sponsored noopener noreferrer" target="_blank" href="{{ $creative->settings['url'] }}" style="display:flex;flex-direction:column;align-items:center;gap:10px;padding:22px 14px;text-align:center;border-radius:12px;background:#13232a">
        <img src="/sponsor-link.svg" width="38" height="38" alt="">
        <b style="color:#eefaf8">{{ $creative->name }}</b>
        <span>Visit sponsor ↗</span>
        <small style="color:#b4c5ca">{{ parse_url($creative->settings['url'], PHP_URL_HOST) }} · Opens in a new tab</small>
    </a>
@elseif(($creative->settings['provider']??'banner')==='adsterra')
    @php
        $script=$creative->settings['script'];
        $unit=basename(dirname($script));
        $html='<html><head><meta name="referrer" content="origin"><style>body{margin:0}</style></head><body><script>var atOptions='.json_encode(['key'=>$unit,'format'=>'iframe','width'=>300,'height'=>250,'params'=>(object)[]],JSON_HEX_TAG).';</script><script src="'.e($script).'" onerror="parent.postMessage(&quot;zoro-ad-error&quot;,&quot;*&quot;)" onload="parent.postMessage(&quot;zoro-ad-loaded&quot;,&quot;*&quot;)"></script></body></html>';
    @endphp
    <iframe class="network-banner" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox" title="Advertisement" referrerpolicy="origin" width="300" height="250" loading="lazy" srcdoc="{{ $html }}"></iframe>
@else
    <a data-sponsor-link rel="sponsored noopener noreferrer" target="_blank" href="{{ $creative->settings['url'] }}"><img loading="lazy" src="{{ $creative->settings['banner'] }}" alt="{{ $creative->name }}"></a>
@endif
@if(($creative->settings['provider']??'banner')==='adsterra')
    @php
        $script=$creative->settings['script'];
        $unit=basename(dirname($script));
        $html='<html><head><meta name="referrer" content="origin"><style>body{margin:0}</style></head><body><script>var atOptions='.json_encode(['key'=>$unit,'format'=>'iframe','width'=>300,'height'=>250,'params'=>(object)[]],JSON_HEX_TAG).';</script><script src="'.e($script).'" onerror="parent.postMessage(&quot;zoro-ad-error&quot;,&quot;*&quot;)" onload="parent.postMessage(&quot;zoro-ad-loaded&quot;,&quot;*&quot;)"></script></body></html>';
    @endphp
    <iframe class="network-banner" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox" title="Advertisement" referrerpolicy="origin" width="300" height="250" loading="lazy" srcdoc="{{ $html }}"></iframe>
@else
    <a data-sponsor-link rel="sponsored noopener noreferrer" target="_blank" href="{{ $creative->settings['url'] }}"><img loading="lazy" src="{{ $creative->settings['banner'] }}" alt="{{ $creative->name }}"></a>
@endif
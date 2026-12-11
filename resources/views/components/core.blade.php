<div class="core" data-core aria-hidden="true">
    <div class="halo"></div><div class="stars"></div>
    <div class="orbit"><i></i><i></i><i></i></div>
    <img class="machine" fetchpriority="high" src="/machine.svg" alt="">
    <div class="token"><img fetchpriority="high" src="/coin.svg" alt=""></div>
    @foreach([1,2,3,4] as $n)<img class="sat sat{{ $n }}" src="/coin.svg" alt="">@endforeach
</div>
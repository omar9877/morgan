@php $m = \App\Models\Ajuste::first(); @endphp
<span class="marca">
  @if ($m && $m->logo)<img src="{{ asset('storage/'.$m->logo) }}" alt="">@endif
  <span>{{ $m->nombre ?? config('app.name') }}</span>
</span>

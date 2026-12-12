@section('paging')
<p>
  @if ($back === 0)
  <span class="se">[{{ $ui['page_start'] }}]</span>
  @else
  <span class="se">&lt;&lt;<a href="{{$self}}?page={{$back}}">[{{ $ui['page_back'] }}]</a></span>
  @endif
  @foreach ($paging as $pp)
  @if ($pp['p'] == $nowpage)
  <em class="thispage">[{{$pp['p']}}]</em>
  @else
  <a href="{{$self}}?page={{$pp['p']}}">[{{$pp['p']}}]</a>
  @endif
  @endforeach
  @if ($next == ($max_page + 1))
  <span class="se">[{{ $ui['page_end'] }}]</span>
  @else
  <span class="se"><a href="{{$self}}?page={{$next}}">[{{ $ui['page_next'] }}]</a>&gt;&gt;</span>
  @endif
</p>
@show

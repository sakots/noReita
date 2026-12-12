<ul>
  <li>{{ $ui['board_info'] }}</li>
  @foreach ($addinfo as $info)
    @if (!empty($info[$loop->index]))
    <li>{!! $addinfo[$loop->index] !!}</li>
    @endif
  @endforeach
</ul>

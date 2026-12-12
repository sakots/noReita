<h3 class="oyat">
  [{{$bbsline['tid']}}] {{$bbsline['sub']}}
  @if ($bbsline['will_delete'])
  <span class="will-delete" title="{{ $ui['will_delete'] }}">⚠️ {{ $ui['will_delete'] }}</span>
  @endif
</h3>
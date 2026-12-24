<span class="sodane"><a href="{{$self}}?mode=sodane&amp;resto={{$post['tid']}}" data-sodane-error="{{ $ui['sodane_error'] }}" data-sodane-network="{{ $ui['sodane_network'] }}" data-sodane-token="{{$sodane_token}}">
  {{ $ui['sodane_label'] ?? $sodane }}
  @if ($post['sodane'] != 0)
    x{{$post['sodane']}}
  @else
    +
  @endif
</a></span>

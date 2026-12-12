<h3>
  <span class="resTitle">[{{$res['tid']}}] {{$res['sub']}}</span>：
  <span class="resname"><a href="{{$self}}?mode=search&amp;similar=exact&amp;search={{$res['a_name']}}">{{$res['a_name']}}</a></span>
    @if ($res['admins'] == 1)
      <span class="mingcute--user-star-fill"></span>
    @endif
  </span>：
  @if ($res['modified'] == $res['created'])
    {{$res['modified']}}
  @else
    {{$res['created']}} {{$updatemark}} {{$res['modified']}}
  @endif
  @if ($res['mail'])
    <span class="mail"><a href="mailto:{{$res['mail']}}">[{{ $ui['email_link'] }}]</a></span>
  @endif
  @if ($res['a_url'])
    <span class="url"><a href="{{$res['a_url']}}" target="_blank" rel="nofollow noopener noreferrer">[URL]</a></span>
  @endif
  @if ($display_id)
    <span class="id">ID：{{$res['id']}}</span>
  @endif
    <span class="sodane">
    <a href="{{$self}}?mode=sodane&amp;resto={{$res['tid']}}" data-sodane-error="{{ $ui['sodane_error'] }}" data-sodane-network="{{ $ui['sodane_network'] }}" data-sodane-token="{{$sodane_token}}">{{ $ui['sodane_label'] ?? $sodane }}
      @if ($res['sodane'] != 0)
        x{{$res['sodane']}}
      @else
        +
      @endif
    </a>
  </span>
</h3>

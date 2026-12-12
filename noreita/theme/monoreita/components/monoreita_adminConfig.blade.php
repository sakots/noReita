<section class="thread">
  <h2>{{ $ui['admin_config'] }}</h2>
  <p>{!! strtr(htmlspecialchars($ui['admin_config_intro'], ENT_QUOTES, 'UTF-8'), ['{defaults}' => '<code>config.php</code>', '{local}' => '<code>config.local.php</code>']) !!}</p>
  <p>{!! strtr(htmlspecialchars($ui['admin_config_warning'], ENT_QUOTES, 'UTF-8'), ['{local}' => '<code>config.local.php</code>']) !!}</p>
  @if (!empty($config_message))<p class="sysmsg">{{$config_message}}</p>@endif
  <form action="{{$self}}?mode=admin_config_save" method="post">
    <input type="hidden" name="token" value="{{$token}}">
    <p><label for="configuration">{{ $ui['admin_config_array'] }}</label></p>
    <p><textarea class="form" id="configuration" name="configuration" rows="36" cols="100" spellcheck="false">{{$config_php}}</textarea></p>
    <p><button class="button" type="submit" data-confirm="{{ $ui['admin_config_confirm'] }}" onclick="return confirm(this.dataset.confirm);">{{ $ui['admin_config_save'] }}</button>
      <a href="{{$self}}?mode=admin">[{{ $ui['admin_back'] }}]</a></p>
  </form>
</section>

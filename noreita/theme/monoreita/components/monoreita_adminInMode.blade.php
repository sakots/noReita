<section>
  <div class="thread">
    <h1 class="oekaki">{{ $ui['admin_login'] }}</h1>
    <hr>
    <form action="{{$self}}?mode=admin_login" method="post">
      <input type="hidden" name="token" value="{{$token}}">
      <label>{{ $ui['admin_password'] }} <input class="form" type="password" name="adminpass" size="8" autocomplete="current-password" required></label>
      <input class="button" type="submit" value="{{ $ui['admin_login_submit'] }}">
    </form>
    <hr>
    <p>
      <img alt="{{ $ui['admin_latest_release'] }}" src="https://img.shields.io/github/v/release/sakots/noReita?label={{ rawurlencode($ui['admin_release_badge']) }}">
    </p>
    <p>
      <a href="#" onclick="javascript:window.history.back(-1);return false;">[{{ $ui['go_back'] }}]</a>
    </p>
  </div>
</section>

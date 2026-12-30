<!DOCTYPE html>
<html lang="{{ $ui_locale ?? 'ja' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  @include('components.monoreita_headCss')
  <style>
    form.form_radio_sns_server {
      margin: 1em 0 0;
    }
    input[type=submit]{
      font-size: 18px;
    }
    .form_radio_sns_server label {
      display: block;
      margin: 0 0 5px;
      padding: 2px;
      border-radius: 5px;
    }
    .form_radio_sns_server input[type="text"] {
      margin: 3px 0;
    }
    input.post_share_button {
      width: 100%;
      margin: 8px 0 0;
    }
    :not(input){
      -moz-user-select: none;
      -webkit-user-select: none;
      -ms-user-select: none;
      user-select: none;
    }
  </style>
  <title>Share</title>
  @include('components.monoreita_customCss')
</head>
<body>
  <form action="{{$self}}" method="POST" class="form_radio_sns_server">
    @foreach($servers as $i => $server)
    <label for="{{$i}}">
      @if($i===0||$server[1]===$sns_server_radio_cookie)
      <input type="radio" name="sns_server_radio" value="{{$server[1]}}" id="{{$i}}" checked="checked">
      @else
      <input type="radio" name="sns_server_radio" value="{{$server[1]}}" id="{{$i}}">
      @endif
      {{$server[0]}}
    </label>
    @endforeach
    <input type="text" name="sns_server_direct_input" value="{{$sns_server_direct_input_cookie}}">
    <br>
    {{ $ui['sns_example'] }} https://mstdn.jp/
    <br>
    <input type="hidden" name="encoded_t" value="{{$encoded_t}}">
    <input type="hidden" name="encoded_u" value="{{$encoded_u}}">
    <input type="hidden" name="mode" value="post_share_server">
    <input type="hidden" name="token" value="{{$token}}">
    <input type="submit" value="{{ $ui['sns_share_button'] }}" class="post_share_button">
  </form>
</body>
</html>

<!DOCTYPE html>
<html lang="{{ $ui_locale ?? 'ja' }}">

<head>
  <meta charset="utf-8">
  <title>{{ strtr($ui['admin_post_details'], ['{post}' => $admin_post['tid']]) }} - {{$board_title}}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  @include('components.monoreita_headCss')
  @include('components.monoreita_customCss')
</head>

<body>
  <header id="header">
    <h1><a href="{{$self}}">{{$board_title}}</a></h1>
    <p class="top menu">
      <a href="{{$self}}?mode=admin">[{{ $ui['admin_back'] }}]</a>
      <a href="{{$self}}">[{{ $ui['admin_board'] }}]</a>
    </p>
    @include('components.monoreita_localePicker')
    <hr>
    <section class="epost">
      <p>{{ $ui['admin_heading'] }} / {{ strtr($ui['admin_post_details'], ['{post}' => $admin_post['tid']]) }}</p>
      <form action="{{$self}}?mode=admin_logout" method="post">
        <input type="hidden" name="token" value="{{$token}}">
        <input class="button" type="submit" value="{{ $ui['admin_logout'] }}">
      </form>
    </section>
  </header>

  <main>
    <section class="thread">
      <h2>{{ $ui['admin_post_info'] }}</h2>
      <table class="delfo">
        <tr><th>{{ $ui['admin_post_number'] }}</th><td>{{$admin_post['tid']}}</td></tr>
        <tr>
          <th>{{ $ui['admin_type'] }}</th>
          <td>
            @if ((int)$admin_post['thread'] === 1)
              {{ $ui['thread'] }}
            @else
              {{ $ui['reply_option'] }}
              @if ($admin_parent)
                {{ $ui['admin_parent_prefix'] }}<a href="{{$self}}?mode=admin_post&amp;id={{$admin_parent['tid']}}">{{ strtr($ui['admin_post_reference'], ['{post}' => $admin_parent['tid']]) }}</a>{{ $ui['admin_parent_suffix'] }}
              @else
                {{ $ui['admin_no_parent'] }}
              @endif
            @endif
          </td>
        </tr>
        <tr><th>{{ $ui['admin_author'] }}</th><td>{{$admin_post['a_name']}}</td></tr>
        <tr><th>{{ $ui['admin_email'] }}</th><td>{{$admin_post['mail']}}</td></tr>
        <tr><th>URL</th><td>{{$admin_post['a_url']}}</td></tr>
        <tr><th>{{ $ui['admin_subject'] }}</th><td>{{$admin_post['sub']}}</td></tr>
        <tr><th>{{ $ui['search_comment'] }}</th><td>{!! $admin_post['com_html'] !!}</td></tr>
        <tr><th>{{ $ui['admin_created'] }}</th><td>{{$admin_post['created']}}</td></tr>
        <tr><th>{{ $ui['admin_updated'] }}</th><td>{{$admin_post['modified']}}</td></tr>
        <tr><th>{{ $ui['admin_ip_host'] }}</th><td>{{$admin_post['host']}}</td></tr>
        <tr><th>{{ $ui['admin_author_id'] }}</th><td>{{$admin_post['id']}}</td></tr>
        <tr><th>{{ $ui['admin_administrator_post'] }}</th><td>@if ((int)$admin_post['admins'] === 1) {{ $ui['admin_yes'] }} @else {{ $ui['admin_no'] }} @endif</td></tr>
        <tr><th>{{ $ui['admin_visibility'] }}</th><td>@if ((int)$admin_post['invz'] === 1) {{ $ui['admin_hidden'] }} @else {{ $ui['admin_visible'] }} @endif</td></tr>
        <tr><th>NSFW</th><td>@if ((int)$admin_post['nsfw'] === 1) NSFW @else {{ $ui['admin_not_nsfw'] }} @endif</td></tr>
        <tr><th>{{ $ui['sodane_label'] }}</th><td>{{$admin_post['sodane']}}</td></tr>
        <tr><th>{{ $ui['admin_drawing_tool'] }}</th><td>{{$admin_post['tool']}}</td></tr>
        <tr><th>{{ $ui['admin_drawing_time'] }}</th><td>{{$admin_post['utime']}}</td></tr>
        <tr><th>{{ $ui['admin_image_dimensions'] }}</th><td>{{$admin_post['img_w']}} × {{$admin_post['img_h']}}</td></tr>
        <tr><th>{{ $ui['admin_image_file'] }}</th><td>{{$admin_post['picfile']}}</td></tr>
        <tr><th>{{ $ui['admin_thumbnail'] }}</th><td>{{$admin_post['thumbnail']}}</td></tr>
        <tr><th>{{ $ui['admin_animation_file'] }}</th><td>{{$admin_post['pchfile']}}</td></tr>
        <tr><th>UUID</th><td>{{$admin_post['uuid']}}</td></tr>
      </table>

      @if ($admin_pic_url !== '')
        <p><a href="{{$admin_pic_url}}" target="_blank" rel="noopener"><img src="{{$admin_thumbnail_url !== '' ? $admin_thumbnail_url : $admin_pic_url}}" alt="{{ strtr($ui['admin_post_image'], ['{post}' => $admin_post['tid']]) }}" style="max-width:100%;height:auto;"></a></p>
      @endif
      @if ($admin_pch_playback_url !== '')
        <p><a href="{{$admin_pch_playback_url}}" target="_blank" rel="noopener">{{ $ui['admin_play_animation'] }}</a></p>
      @endif
    </section>

    <section class="thread">
      <h2>{{ $ui['admin_actions'] }}</h2>
      <p><a class="button" href="{{$self}}?mode=admin_edit&amp;id={{$admin_post['tid']}}">{{ $ui['admin_edit_comment'] }}</a></p>
      <form action="{{$self}}?mode=admin_manage" method="post">
        <input type="hidden" name="token" value="{{$token}}">
        <input type="hidden" name="delno[]" value="{{$admin_post['tid']}}">
        @if ((int)$admin_post['invz'] === 1)
          <button class="button" type="submit" name="operation" value="show">{{ $ui['admin_show_post'] }}</button>
        @else
          <button class="button" type="submit" name="operation" value="hide">{{ $ui['admin_hide_post'] }}</button>
        @endif
        <button class="button" type="submit" name="operation" value="delete"
          data-confirm="{{ $ui['admin_confirm_delete_post'] }}" onclick="return confirm(this.dataset.confirm);">{{ $ui['admin_delete_post'] }}</button>
      </form>
    </section>

    @if ((int)$admin_post['thread'] === 1)
      <section class="thread">
        <h2>{{ strtr($ui['admin_reply_count'], ['{count}' => count($admin_replies)]) }}</h2>
        @if (empty($admin_replies))
          <p>{{ $ui['admin_no_replies'] }}</p>
        @else
          <ul>
            @foreach ($admin_replies as $reply)
              <li>
                <a href="{{$self}}?mode=admin_post&amp;id={{$reply['tid']}}">{{ strtr($ui['admin_post_reference'], ['{post}' => $reply['tid']]) }}</a>
                {{$reply['a_name']}} / {{$reply['modified']}}
                @if ((int)$reply['invz'] === 1){{ $ui['admin_hidden_reply'] }}@endif
              </li>
            @endforeach
          </ul>
        @endif
      </section>
    @endif
  </main>

  <footer id="footer">
    @include('components.monoreita_footerCopy')
  </footer>
</body>

</html>

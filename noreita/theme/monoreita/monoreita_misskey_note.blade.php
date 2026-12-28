@php
  $post_image_alt = ($post['image_alt'] ?? '') !== '' ? $post['image_alt'] : ($post['sub'] ?? '');
@endphp
<!DOCTYPE html>
<html lang="{{ $ui_locale ?? 'ja' }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{$board_title}}</title>
  @include('components.monoreita_headCss')
  <style>
    .comment { white-space: pre-wrap; }
    .form-group {
      margin: 1em 0;
    }
    .form-group label {
      display: block;
      margin-bottom: 0.5em;
    }
    .form-group textarea,
    .form-group input[type="text"] {
      width: 100%;
      max-width: 500px;
      padding: 0.5em;
      border: 1px solid #ccc;
      border-radius: 4px;
    }
    .server-option {
      display: flex;
      align-items: center;
      gap: 0.5em;
    }
    .server-option input[type="text"] {
      margin-left: 1em;
    }
    .cw-input {
      margin-top: 0.5em;
      padding: 0.5em;
      border-radius: 4px;
    }
  </style>
  @include('components.monoreita_customCss')
</head>
<body>
  <header id="header">
    <h1><a href="{{$self}}">{{$board_title}}</a></h1>
    <div>
      <a href="{{$home}}" target="_top">[{{ $ui['home'] }}]</a>
      @include('components.monoreita_adminSession')
    </div>
    <hr>
    <div>
      <section>
        <p class="top menu">
          <a href="{{$self}}">[{{ $ui['top'] }}]</a>
          <a href="{{$self}}?mode=catalog">[{{ $ui['catalog'] }}]</a>
          <a href="#footer">[↓]</a>
        </p>
      </section>
      <section>
        <p class="sysmsg">{{$message ?? ''}}</p>
      </section>
    </div>
    <hr>
  </header>

  @if ($misskey_mode == 'authorize')
  <main>
    <div>
      <section class="thread">
        <h3 class="oyat">{{ $ui['misskey_password_prompt'] }}</h3>
        <form action="./" method="POST">
          <input type="hidden" name="mode" value="misskey_note_edit_form">
          <input type="hidden" name="no" value="{{ $no }}">
          <input type="hidden" name="token" value="{{ $token }}">
          <label>{{ $ui['delete_password'] }} <input type="password" name="pwd" autocomplete="off"></label>
          <button type="submit"><span class="simple-icons--misskey"></span> {{ $ui['misskey_note'] }}</button>
        </form>
      </section>
    </div>
  </main>
  @endif

  @if ($misskey_mode == 'note_edit_form')
  <main>
    <div>
      <section class="thread">
        <h3 class="oyat">{{ $ui['misskey_edit'] }}</h3>
        <hr>
        {{-- 投稿情報の表示 --}}
        <div class="post">
          <h4>
            <span class="oyaname">{{ $post['a_name'] }}</span>
            {{ $post['created'] }}
          </h4>
          @if (!empty($post['picfile']))
          <div class="image">
            <a href="{{ $path }}{{ $post['picfile'] }}" target="_blank">
              <img src="{{ $path }}{{ $post['picfile'] }}" alt="{{ $post_image_alt }}" width="{{ $post['img_w'] }}" height="{{ $post['img_h'] }}">
            </a>
          </div>
          @endif
          <p class="comment">{{ $post['com'] }}</p>
          <p class="painttime">{{ $ui['draw_time'] }}{{ $post['utime'] }} tool : {{ $post['tool'] }}</p>
        </div>
        <hr>
        <div class="thfoot">
          <form action="./" method="POST" id="misskey_note_form" enctype="multipart/form-data">
            <input type="hidden" name="mode" value="create_misskey_note_sessiondata">
            <input type="hidden" name="no" value="{{ $post['tid'] }}">
            <input type="hidden" name="src_image" value="{{ $post['picfile'] }}">
            <input type="hidden" name="id_and_no" value="{{ $post['id'] }},{{ $post['tid'] }}">
            <input type="hidden" name="abbr_toolname" value="{{ $post['tool'] }}">
            <input type="hidden" name="paintsec" value="{{ $post['utime'] }}">
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="form-group">
              <label for="com">{{ $ui['comment'] }}</label>
              <textarea name="com" id="com" rows="5" cols="48" wrap="soft">{{ $post['com'] }}</textarea>
            </div>

            <div class="form-group">
              <label>
                <input type="checkbox" name="show_painttime" value="1" checked>
                {{ $ui['misskey_show_time'] }}
              </label>
            </div>

            <div class="form-group">
              <label>
                <input type="checkbox" name="article_url_link" value="1" checked>
                {{ $ui['misskey_show_link'] }}
              </label>
            </div>

            @if ($use_nsfw)
            <div class="form-group">
              <label>
                <input type="checkbox" name="hide_thumbnail" value="1" {{$misskey_sensitive_checked}} {{$misskey_sensitive_disabled}}>
                {{ $ui['misskey_sensitive'] }}
              </label>
              <small>{{ $ui['misskey_sensitive_help'] }}</small>
              <div class="cw-input" style="display: none;">
                <label for="cw">{{ $ui['misskey_cw'] }}</label>
                <input type="text" name="cw" id="cw" size="48" maxlength="100" placeholder="{{ $ui['misskey_cw_placeholder'] }}">
              </div>
            </div>
            @endif

            <div class="form-group">
              <h3 class="oyat">{{ $ui['misskey_server'] }}</h3>
              <div class="server-list">
                @foreach ($misskey_servers as $server)
                <div class="server-option">
                  <input type="radio" name="misskey_server_radio" value="{{$server[1]}}" id="server_{{$loop->index}}" @if ($loop->first) checked @endif>
                  <label for="server_{{$loop->index}}">{{$server[0]}}</label>
                </div>
                @endforeach
                <div class="server-option">
                  <input type="radio" name="misskey_server_radio" value="direct" id="server_direct">
                  <label for="server_direct">{{ $ui['misskey_direct'] }}</label>
                  <input type="text" name="misskey_server_direct_input" placeholder="https://example.com">
                </div>
              </div>
            </div>

            <div class="form-group">
              <button type="submit">
                <span class="simple-icons--misskey"></span> {{ $ui['share_misskey'] }}
              </button>
            </div>
          </form>
        </div>
      </section>
    </div>
  </main>

  <script>
    // センシティブ設定の表示/非表示
    (() => {
      const checkbox = document.querySelector('input[name="hide_thumbnail"]');
      const cwInput = document.querySelector('.cw-input');
      if (!checkbox || !cwInput) return;
      const update = () => { cwInput.style.display = checkbox.checked ? 'block' : 'none'; };
      checkbox.addEventListener('change', update);
      update();
    })();
  </script>
  @endif

  @if ($misskey_mode == 'success')
  <main>
    <div>
      <section class="thread">
        <h3 class="oyat">{{ $ui['misskey_done_title'] }}</h3>
        <hr>
        <div class="thfoot">
          <p>{{ $ui['misskey_done'] }}</p>
          <p>
            <a href="{{$self}}?mode=res&amp;res={{$no}}">{{ $ui['misskey_back_post'] }}</a>
          </p>
          <p>
            <a href="{{$self}}">{{ $ui['misskey_back_board'] }}</a>
          </p>
        </div>
      </section>
    </div>
  </main>
  @endif

  @if ($misskey_mode == 'before')
  <main>
    <div>
      <section class="thread">
        <h3 class="oyat">{{ $ui['misskey_image_prompt'] }}</h3>
        <hr>
        @if (isset($post['picfile']))
        <div class="post">
          <h4>
            <span class="oyaname">{{$post['a_name']}}</span>
            {{$post['created']}}
          </h4>
          <div class="image">
            <a href="{{$path}}{{$post['picfile']}}" target="_blank">
              <img src="{{$path}}{{$post['picfile']}}" alt="{{$post_image_alt}}" width="{{$post['img_w']}}" height="{{$post['img_h']}}">
            </a>
          </div>
          <p class="comment">{{ $post['com'] }}</p>
        </div>
        <hr>
        @endif
        <div class="thfoot">
          <form action="./" method="POST" id="before_delete">
            <input type="hidden" name="no" value="{{$post['tid']}}">
            <input type="hidden" name="id_and_no" value="{{$post['id']}},{{$post['tid']}}">
            <input type="hidden" name="created" value="{{$post['created']}}">
            <input type="hidden" name="modified" value="{{$post['modified']}}">
            <input type="hidden" name="token" value="{{$token}}">
            <input type="password" name="pwd" value="{{$pwd_cookie}}" autocomplete="off">
            <input type="hidden" name="mode" value="misskey_note_edit_form">
            <button type="submit">
              <span class="simple-icons--misskey"></span> {{ $ui['misskey_note'] }}
            </button>
          </form>
        </div>
      </section>
    </div>
  </main>
  @endif

  <footer id="footer">
    @include('components.monoreita_footerCopy')
  </footer>
</body>
</html>

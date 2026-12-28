<!DOCTYPE html>
<html lang="{{ $ui_locale ?? 'ja' }}">
<head>
  <meta charset="utf-8">
  <title>{{$board_title}}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  @include('components.monoreita_customCss')
  <script defer src="theme/react/assets/react-board.js?v={{$theme_active_asset_version}}"></script>
</head>
<body>
  <main class="react-board-shell">
    <header class="react-board-header">
      <h1><a href="{{$self}}">{{$board_title}}</a></h1>
      <nav aria-label="{{ $ui['react_menu'] }}">
        <a href="{{$self}}?mode=piccom">{{ $ui['react_post'] }}</a>
        <a href="{{$self}}?mode=catalog">{{ $ui['catalog'] }}</a>
        <a href="{{$self}}?mode=pictmp">{{ $ui['pending'] }}</a>
      </nav>
      @include('components.monoreita_localePicker')
    </header>
    <div id="react-board" data-api-url="api.php" data-labels="{{ json_encode([
      'loadFailed' => $ui['react_load_failed'], 'loading' => $ui['react_loading'], 'next' => $ui['react_next'],
      'pages' => $ui['react_pages'], 'previous' => $ui['react_prev'], 'replies' => $ui['react_replies'],
      'threadCount' => $ui['react_thread_count'],
    ]) }}">
      <p>{{ $ui['react_loading'] }}</p>
    </div>
    <noscript>
      <p>{{ $ui['react_noscript'] }} <a href="{{$self}}?mode=catalog">{{ $ui['catalog'] }}</a></p>
    </noscript>
  </main>
</body>
</html>

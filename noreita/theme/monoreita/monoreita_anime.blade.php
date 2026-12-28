<!DOCTYPE html>
<html lang="ja">

<head>
  <meta charset="utf-8">
  <title>{{$board_title}}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  @include('components.monoreita_headCss')
  <script>
    document.paintBBSCallback = function (str) {
      console.log('paintBBSCallback', str)
      if (str == 'check') {
        return true;
      } else {
      return;
      }
    }
	</script>
  @if ($tool === 'sneo')
    <link rel="stylesheet" href="{{$shipainter_neo_dir}}s-neo.css?{{$a_stime}}">
    <script src="{{$shipainter_neo_dir}}s-neo.js?{{$a_stime}}" defer></script>
  @else
    <script src="assets/js/neoLoader.js?{{$a_stime}}" charset="utf-8"></script>
  @endif
  @include('components.monoreita_customCss')
</head>

<body id="paintmode">
  <header>
    <h1><a href="{{$self}}">{{$board_title}}</a></h1>
    <div>
      <a href="{{$home}}" target="_top">[ホーム]</a>
      @include('components.monoreita_adminSession')
    </div>
    <hr>
    <section>
      <p class="top menu">
        <a href="{{$self}}">[トップ]</a>
      </p>
    </section>
    <hr>
    <h2 class="oekaki">PCH MODE</h2>
    <hr>
  </header>
  <main>
    <section id="appstage">
      @if ($tool === 'sneo')
      <div class="neo-applet-pch">
        <param name="image_width" value="{{$picw}}">
        <param name="image_height" value="{{$pich}}">
        <param name="pch_file" value="{{$path}}{{$pchfile}}">
        <param name="speed" value="{{$speed}}">
        @if (isset($ui_locale))<param name="neo_language" value="{{$ui_locale}}">@endif
      </div>
      @else
      <div class="app">
        <div class="neo-applet-pch" data-width="{{$w}}" data-height="{{$h}}"></div>
        <script>
          window.configurePaintBbsNeo = function () {
          Neo.param = {
            pch:{
              image_width: "{{$picw}}",
              image_height: "{{$pich}}",
              pch_file: "{{$path}}{{$pchfile}}",
              speed: "{{$speed}}",
              buffer_progress: "false",
              buffer_canvas: "false",
              neo_enable_zoom_out:true,
              neo_viewer_buttonswrapper_top:true,
            }
          };
          };
          loadPaintBbsNeo({!! json_encode($neo_dir, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}, {!! json_encode($neo_github_api, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}, window.configurePaintBbsNeo);
        </script>
      </div>
      @endif
    </section>
    <section class="thread">
      <hr>
      <p>
        <a href="{{$path}}{{$pchfile}}" target="_blank">Download</a>
        @if (isset($datasize))
        - Datasize {{$datasize}} B
        @endif
      </p>
      <hr>
    </section>
  </main>
  <footer id="footer">
    @include('components.monoreita_footerCopy')
  </footer>
</body>

</html>

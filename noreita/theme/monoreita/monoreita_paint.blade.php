<!DOCTYPE html>
<html lang="{{ $ui_locale ?? 'ja' }}">
  <head>
    <meta charset="utf-8">
    <title>{{$board_title}}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('components.monoreita_headCss')
    @if (isset($shipainter_neo_params))
      <link rel="stylesheet" href="{{$shipainter_neo_dir}}s-neo.css?{{$stime}}">
      <script src="{{$shipainter_neo_dir}}s-neo.js?{{$stime}}" defer></script>
    @else
      <script src="{{$shared_js_path}}neoLoader.js?{{$stime}}" charset="utf-8"></script>
    @endif
    <script src="{{$shared_js_path}}appFit.js?{{$stime}}" charset="utf-8"></script>
    @include('components.monoreita_customCss')
  </head>
  <body id="paintmode">
    <header>
      <h1><a href="{{$self}}">{{$board_title}}</a></h1>
      <div>
        <a href="{{$home}}" target="_top">[{{ $ui['home'] }}]</a>
        @include('components.monoreita_adminSession')
      </div>
      <hr>
      <section>
        <p class="top menu">
          <a href="{{$self}}">[{{ $ui['top'] }}]</a>
        </p>
      </section>
      <hr>
      <h2 class="oekaki">OEKAKI MODE</h2>
      <hr>
    </header>
    <main>
      <!-- 動的パレットスクリプト -->
      <script>
        // パレットデータの初期化
        var Palettes = new Array();
        @if ($palettes)
          {!!$palettes!!}
        @endif
      </script>
      <script src="{{$shared_js_path}}dynamicPalette.js?{{$stime}}" charset="utf-8"></script>
      <script>
        // パレットデータをマネージャーに設定
        document.addEventListener('DOMContentLoaded', function() {
          // 少し遅延させて確実にマネージャーが初期化されるのを待つ
          setTimeout(function() {
            if (window.dynamicPaletteManager && window.Palettes) {
              window.dynamicPaletteManager.setPaletteData(window.Palettes);
              // 初期化後にパレットリストの色を設定
              if (window.dynamicPaletteManager.DynamicColor) {
                window.dynamicPaletteManager.PaletteListSetColor();
              }
            }
          }, 100);
        });
      </script>
      <!-- 動的パレットスクリプトここまで -->
      <section id="appstage">
        @if (isset($shipainter_neo_params))
        <div class="fit-editor">
        <div class="app fit-shipainter" id="apps">
          <div class="neo-applet-paintbbs" data-width="{{$w}}" data-height="{{$h}}">
            @foreach ($shipainter_neo_params as $name => $value)
              <param name="{{$name}}" value="{{$value}}">
            @endforeach
          </div>
        </div>
        </div>
        @else
        <div class="fit-editor">
        <div class="app" id="apps">
          <div class="neo-applet-paintbbs" data-width="{{$w}}" data-height="{{$h}}"></div>
          <script>
            window.configurePaintBbsNeo = function () {
            Neo.params = {
              paintbbs: {
                image_width:{{$picw}},
                image_height:{{$pich}},
                undo:{{$undo}},
                undo_in_mg:{{$undo_in_mg}},
                neo_max_pch: 2048,
                neo_send_with_formdata:true,
                neo_validate_exact_ok_text_in_response:true,
                neo_confirm_layer_info_notsaved:true,
                neo_confirm_unload:true,
                neo_show_right_button:true,
                neo_animation_skip:true,
                neo_disable_grid_touch_move:true,
                neo_enable_zoom_out:true,
                neo_disable_turn_original_glitch:true,
                send_header_count:true,
                send_header_timer:true,
                neo_visibility_change_title_rewrite:true,
                thumbnail_width:"100%",
                thumbnail_height:"100%",
                url_save:"{{$self}}?mode=saveimage&tool=neo",
                @if (isset($resto))
                  url_exit:"{{$self}}?mode={!!$mode!!}&stime={{$stime}}&resto={{$resto}}",
                @else
                  url_exit:"{{$self}}?mode={!!$mode!!}&stime={{$stime}}",
                @endif
                @if (isset($imgfile)) image_canvas:"{{$imgfile}}", @endif
                @if (isset($pchfile)) pch_file:"{{$pchfile}}", @endif
                poo:false,
                send_advance:true,
                send_header:"usercode={{$usercode}}",
                @if ($anime) thumbnail_type:"animation", @endif
                @if (isset($security))
                  @if (isset($security_click)) security_click:"{{$security_click}}", @endif
                  @if (isset($security_timer)) security_timer:"{{$security_timer}}", @endif
                  security_url:"{{$security_url}}",
                  security_post:false
                @endif
              }
            };
            };
            loadPaintBbsNeo({!! $neo_dir_json !!}, {!! $neo_github_api_json !!}, window.configurePaintBbsNeo);
          </script>
        </div>
        </div>
        @endif
        <div class="palette" id="dyntools">
          @include('components.monoreita_dynamicPalette') <!-- 動的パレット -->
        </div>
      </section>
      <section>
        <div class="thread">
          <hr>
          @include('components.monoreita_timer') <!-- タイマー -->
        </div>
      </section>
      @if (!isset($shipainter_neo_params))
      <section>
        @include('components.monoreita_siiHelp') <!-- ヘルプ -->
      </section>
      @endif
    </main>
    <footer id="footer">
      @include('components.monoreita_footerCopy')
    </footer>
  </body>
</html>

<!DOCTYPE html>
<html lang="{{ $ui_locale ?? 'ja' }}">
<head>
  <meta charset="utf-8">
  <title>{{$board_title}}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="assets/luminous/luminous-basic.min.css">
  @include('components.monoreita_headCss')
  <link rel="stylesheet" href="assets/luminous/noreita-luminous.css">
  @include('components.monoreita_customCss')
  @foreach ($head_scripts as $head_script)
  {!! $head_script !!}
  @endforeach
</head>
<body>
  <header id="header">
    <h1><a href="{{$self}}">{{$board_title}}</a></h1>
    <div>
      <section>
        <a href="{{$home}}" target="_top">[{{ $ui['home'] }}]</a>
        @include('components.monoreita_adminSession')
      </section>
    </div>
    @include('components.monoreita_localePicker', ['return_page' => $nowpage ?? null])
    <hr>
    <div>
      <section>
        <p class="top menu">
          <a href="{{$self}}?mode=catalog">[{{ $ui['catalog'] }}]</a>
          <a href="{{$self}}?mode=pictmp">[{{ $ui['pending'] }}]</a>
          <a href="#footer">[↓]</a>
        </p>
      </section>
      <section>
        <p class="sysmsg">{{$message ?? ''}}</p> <!-- システムメッセージ -->
      </section>
    </div>
    <hr>
    <div>
      <section class="epost">
        @include('components.monoreita_picpostForm') <!-- 絵の投稿フォーム -->
        @include('components.monoreita_info') <!-- お知らせ -->
      </section>
      <hr>
      <section class="paging">
        @include('components.monoreita_paging') <!-- ページング -->
      </section>
    </div>
  </header>
  <main id="main">
    <div>
      @if (!empty($oya))
        @foreach ($oya as $bbsline)
          <section class="thread @if ($bbsline['will_delete']) will-delete-thread @endif">
            @include('components.monoreita_threadTitle', ['bbsline' => $bbsline]) <!-- スレッドタイトル -->
            @include('components.monoreita_thread', ['bbsline' => $bbsline]) <!-- スレッド内容 -->
          </section>
        @endforeach
      @endif
    </div>
    <div>
      <section class="thread">
        <section class="paging">
          @include('components.monoreita_paging') <!-- ページング -->
        </section>
        <hr>
        @include('components.monoreita_searchForm') <!-- 検索フォーム -->
        @include('components.monoreita_deleteForm') <!-- 削除フォームとcssスイッチ -->
      </section>
    </div>
  </main>
  <footer id="footer">
    @include('components.monoreita_footerCopy') <!-- コピーライト -->
  </footer>
  <!-- scripts -->
  <script src="assets/js/sodane.js"></script>
  <script src="assets/js/imageClipboard.js"></script>
  <script data-labels="{{ json_encode(array_filter($ui ?? [], static fn ($key) => str_starts_with($key, 'trip_preview_'), ARRAY_FILTER_USE_KEY)) }}" src="trip-preview.js?v={{$trip_preview_version}}" data-endpoint="{{$self}}?mode=trip_preview"></script>
  @include('components.monoreita_togglePaletteVisibility')
  @include('components.monoreita_luminous')
  @include('components.monoreita_snsShare')
</html>

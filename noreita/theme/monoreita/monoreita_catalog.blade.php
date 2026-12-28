<!DOCTYPE html>
<html lang="{{ $ui_locale ?? 'ja' }}">

<head>
  <meta charset="utf-8">
  <title>{{$board_title}}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  @include('components.monoreita_headCss')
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
          <a href="{{$self}}">[{{ $ui['normal_mode'] }}]</a>
          <a href="{{$self}}?mode=pictmp">[{{ $ui['pending'] }}]</a>
          <a href="#footer">[↓]</a>
        </p>
      </section>
      <section>
        <p class="sysmsg">{{$message ?? ''}}</p>
      </section>
    </div>
    <hr>
    <div>
      <section class="epost">
        @include('components.monoreita_picpostForm') <!-- 投稿フォーム -->
        @include('components.monoreita_info') <!-- お絵かき掲示板の説明 -->
      </section>
      <hr>
      @if ($catalogmode == 'catalog')
        <p>{{ $ui['catalog_mode'] }}</p>
      @endif
      @if ($catalogmode == 'search')
        <p>{{ strtr($ui['search_results'], ['{target}' => $search_label, '{term}' => $search_term, '{count}' => $s_result]) }}</p>
      @endif
      @if ($catalog_paging_enabled)
      <hr>
      @include('components.monoreita_pagingCatalogMode') <!-- カタログモードのページング -->
      @endif
    </div>
  </header>
  <main>
    <div class="thread" id="catalog">
      @if (!empty($oya))
        @foreach ($oya as $bbsline)
          @php
            $bbsline_image_alt = ($bbsline['image_alt'] ?? '') !== '' ? $bbsline['image_alt'] : $bbsline['sub'].' (by '.$bbsline['a_name'].')';
          @endphp
          <div>
            <div>
              @if ($bbsline['picfile'])
                <p>
                  <a href="{{$self}}?mode=res&amp;res={{$bbsline['tid']}}" title="{{$bbsline['sub']}} (by {{$bbsline['a_name']}})">@if ($bbsline['nsfw'] == 1 && str_ends_with($bbsline['picfile'], '.avif'))<span class="nsfw-browser-blur"><img src="{{$path}}{{$bbsline['picfile']}}" alt="{{$bbsline_image_alt}}" loading="lazy"></span>@elseif ($bbsline['thumb'])<img src="{{$path}}{{$bbsline['thumb']}}" alt="{{$bbsline_image_alt}}" loading="lazy">@else<img src="{{$path}}{{$bbsline['picfile']}}" alt="{{$bbsline_image_alt}}" loading="lazy">@endif</a>
                </p>
              @else
                <p>
                  <a href="{{$self}}?mode=res&amp;res={{$bbsline['tid']}}" title="{{$bbsline['sub']}} (by {{$bbsline['a_name']}})">{{$bbsline['sub']}} (by {{$bbsline['a_name']}})</a>
                </p>
              @endif
              <p>
                [{{$bbsline['tid']}}]
              </p>
            </div>
          </div>
        @endforeach
      @endif
      @if (!empty($ko))
        @foreach ($ko as $res)
          @php
            $res_image_alt = ($res['image_alt'] ?? '') !== '' ? $res['image_alt'] : $res['sub'].' (by '.$res['a_name'].')';
          @endphp
        <div>
          <div>
            @if ($res['picfile'])
              <p>
                <a href="{{$self}}?mode=res&amp;res={{$res['parent']}}" title="{{$res['sub']}} (by {{$res['a_name']}})">@if ($res['nsfw'] == 1 && str_ends_with($res['picfile'], '.avif'))<span class="nsfw-browser-blur"><img src="{{$path}}{{$res['picfile']}}" alt="{{$res_image_alt}}" loading="lazy"></span>@elseif ($res['thumb'])<img src="{{$path}}{{$res['thumb']}}" alt="{{$res_image_alt}}" loading="lazy">@else<img src="{{$path}}{{$res['picfile']}}" alt="{{$res_image_alt}}" loading="lazy">@endif</a>
              </p>
            @else
              <p>
                <a href="{{$self}}?mode=res&amp;res={{$res['parent']}}" title="{{$res['sub']}} (by {{$res['a_name']}})">{!! mb_substr($res['com'], 0, 30)!!}</a>
              </p>
            @endif
            <p>
              [{{$res['tid']}}]
            </p>
          </div>
        </div>
        @endforeach
      @endif
    </div>
    <div>
      <section class="thread">
        @if ($catalog_paging_enabled)
          @include('components.monoreita_pagingCatalogMode') <!-- カタログモードのページング -->
          <hr>
        @endif
        @include('components.monoreita_searchForm') <!-- 検索フォーム -->
        @include('components.monoreita_deleteForm') <!-- 削除フォーム -->
      </section>
    </div>
  </main>
  <footer id="footer">
    @include('components.monoreita_footerCopy') <!-- コピーライト -->
  </footer>
</body>

</html>

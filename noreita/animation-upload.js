// Browser-side replay conversion for noReita.
(() => {
  'use strict';

  const loader = document.currentScript
    || Array.from(document.scripts).find((script) => script.src.includes('animation-upload.js'));
  if (!loader) return;
  const labels = JSON.parse(loader.dataset.labels || '{}');
  const settings = {
    endpoint: loader.dataset.endpoint || '',
    neoDir: loader.dataset.neoDir || '',
    tegakiDir: loader.dataset.tegakiDir || '',
    tegakiEnabled: loader.dataset.tegakiEnabled === '1',
    maxWorkBytes: Number(loader.dataset.maxWorkBytes || 0),
    maxWidth: Number(loader.dataset.maxWidth || 0),
    maxHeight: Number(loader.dataset.maxHeight || 0),
    uploadResizeWidth: Number(loader.dataset.uploadResizeWidth || 0),
    uploadResizeHeight: Number(loader.dataset.uploadResizeHeight || 0),
    uploadOutputFormat: loader.dataset.uploadOutputFormat || '元の画像形式',
  };
  const assetUrl = (directory, filename) => `${directory.replace(/\/?$/, '/')}${filename}`;
  const wait = (milliseconds) => new Promise((resolve) => window.setTimeout(resolve, milliseconds));

  function loadScript(url, id) {
    const existing = document.getElementById(id);
    if (existing) {
      return existing.dataset.loaded === '1'
        ? Promise.resolve()
        : new Promise((resolve, reject) => {
            existing.addEventListener('load', resolve, { once: true });
            existing.addEventListener('error', reject, { once: true });
          });
    }
    return new Promise((resolve, reject) => {
      const script = document.createElement('script');
      script.id = id;
      script.src = url;
      script.addEventListener('load', () => {
        script.dataset.loaded = '1';
        resolve();
      }, { once: true });
      script.addEventListener('error', () => reject(new Error((labels.animation_upload_load_failed ?? '変換プログラムを読み込めませんでした。'))), { once: true });
      document.head.appendChild(script);
    });
  }

  function loadStylesheet(url, id) {
    if (document.getElementById(id)) return;
    const link = document.createElement('link');
    link.id = id;
    link.rel = 'stylesheet';
    link.href = url;
    document.head.appendChild(link);
  }

  function makeNeoStage(status) {
    const overlay = document.createElement('div');
    overlay.setAttribute('role', 'dialog');
    overlay.dataset.pchConversion = '';
    overlay.setAttribute('aria-label', (labels.animation_upload_pch_conversion ?? 'PCH変換'));
    Object.assign(overlay.style, {
      position: 'fixed', inset: '0', zIndex: '2147483000', overflow: 'auto',
      padding: '1rem', background: 'rgba(0, 0, 0, .75)'
    });
    const panel = document.createElement('div');
    Object.assign(panel.style, {
      width: 'fit-content', maxWidth: '100%', margin: '0 auto', padding: '1rem',
      background: '#fff', color: '#111'
    });
    const message = document.createElement('p');
    message.textContent = status;
    const stage = document.createElement('div');
    panel.append(message, stage);
    overlay.appendChild(panel);
    document.body.appendChild(overlay);
    return { overlay, stage, message };
  }

  function canvasBlob(canvas, timeoutMilliseconds = 30000) {
    return new Promise((resolve, reject) => {
      const timeout = window.setTimeout(() => {
        reject(new Error((labels.animation_upload_image_timeout ?? '最終画像の生成が時間内に完了しませんでした。')));
      }, timeoutMilliseconds);
      canvas.toBlob((blob) => {
        window.clearTimeout(timeout);
        if (blob && blob.type === 'image/png') resolve(blob);
        else reject(new Error((labels.animation_upload_png_failed ?? '最終画像をPNGに変換できませんでした。')));
      }, 'image/png');
    });
  }

  async function convertPch(buffer) {
    const bytes = new Uint8Array(buffer);
    if (bytes.length < 13 || bytes[0] !== 0x4e || bytes[1] !== 0x45 || bytes[2] !== 0x4f) {
      throw new Error((labels.animation_upload_invalid_pch ?? 'PaintBBS NEO形式のPCHファイルではありません。'));
    }
    const headerWidth = bytes[4] + bytes[5] * 256;
    const headerHeight = bytes[6] + bytes[7] * 256;
    if (headerWidth < 1 || headerHeight < 1
      || headerWidth > settings.maxWidth || headerHeight > settings.maxHeight) {
      throw new Error((labels.animation_upload_pch_size ?? 'PCHのキャンバスサイズが上限を超えています。'));
    }

    loadStylesheet(assetUrl(settings.neoDir, 'neo.css'), 'noreita-animation-neo-css');
    await loadScript(assetUrl(settings.neoDir, 'neo.js'), 'noreita-animation-neo-js');
    if (!window.Neo || typeof window.Neo.decodePCH !== 'function') {
      throw new Error((labels.animation_upload_neo_unavailable ?? 'PaintBBS NEOを利用できません。'));
    }
    const pch = window.Neo.decodePCH(buffer);
    if (!pch || pch.width !== headerWidth || pch.height !== headerHeight
      || !Array.isArray(pch.data) || pch.data.length < 1) {
      throw new Error((labels.animation_upload_pch_parse ?? 'PCHデータを解析できませんでした。'));
    }

    const viewer = makeNeoStage((labels.animation_upload_pch_playing ?? 'PCHを最終状態まで再生しています…'));
    const applet = document.createElement('div');
    applet.className = 'neo-applet-pch';
    applet.dataset.width = String(Math.max(300, pch.width));
    applet.dataset.height = String(Math.max(326, pch.height + 26));
    viewer.stage.appendChild(applet);
    const neo = window.Neo;
    neo.params = null;
    neo.param = {
      pch: {
        image_width: String(pch.width), image_height: String(pch.height), speed: '-1',
        buffer_progress: 'false', buffer_canvas: 'false', neo_enable_zoom_out: true,
      }
    };
    neo.applet = applet;
    neo.viewer = true;
    neo.initConfig(applet);
    neo.createViewer(applet);
    neo.config.width = pch.width;
    neo.config.height = pch.height;
    neo.initViewer(pch);
    if (neo.painter) neo.painter.busySkipped = true;

    const deadline = Date.now() + 120000;
    while (Date.now() < deadline) {
      await wait(50);
      if (neo.painter && neo.getLineCount() > 0
        && neo.getSeek() >= neo.getLineCount() && !neo.painter.busy) {
        const blob = neo.painter.getPNG();
        if (!(blob instanceof Blob) || blob.type !== 'image/png') {
          throw new Error((labels.animation_upload_pch_image ?? 'PCHの最終画像を取得できませんでした。'));
        }
        viewer.overlay.remove();
        return blob;
      }
    }
    viewer.overlay.remove();
    throw new Error((labels.animation_upload_pch_timeout ?? 'PCHの変換が時間内に完了しませんでした。'));
  }

  async function convertTgkr(buffer, updateStatus) {
    if (!settings.tegakiEnabled) throw new Error((labels.animation_upload_tegaki_disabled ?? 'Tegaki.jsは無効です。'));
    const bytes = new Uint8Array(buffer);
    if (bytes.length < 13 || bytes[0] !== 0x54 || bytes[1] !== 0x47 || bytes[2] !== 0x4b) {
      throw new Error((labels.animation_upload_invalid_tgkr ?? 'Tegaki.js形式のTGKRファイルではありません。'));
    }
    const dataSize = new DataView(buffer).getUint32(4);
    if ((bytes[3] !== 0 && bytes[3] !== 1) || dataSize < 1 || dataSize > 134217728) {
      throw new Error((labels.animation_upload_tgkr_data ?? 'TGKRのデータサイズが不正です。'));
    }
    loadStylesheet(assetUrl(settings.tegakiDir, 'tegaki.css'), 'noreita-animation-tegaki-css');
    await loadScript(assetUrl(settings.tegakiDir, 'tegaki.js'), 'noreita-animation-tegaki-js');
    if (!window.Tegaki || typeof window.Tegaki.open !== 'function') {
      throw new Error((labels.animation_upload_tegaki_unavailable ?? 'Tegaki.jsを利用できません。'));
    }

    const tegaki = window.Tegaki;
    tegaki.open({ replayMode: true });
    try {
      // The viewer UI can look as though manual interaction is required. Conversion is automatic,
      // so keep it mounted for canvas operations but report progress in the post form instead.
      if (tegaki.bg) tegaki.bg.style.visibility = 'hidden';
      const replay = tegaki.replayViewer;
      replay.loadFromBuffer(buffer);
      if (!replay.loaded || replay.canvasWidth < 1 || replay.canvasHeight < 1
        || replay.canvasWidth > settings.maxWidth || replay.canvasHeight > settings.maxHeight) {
        throw new Error((labels.animation_upload_tgkr_size ?? 'TGKRのキャンバスサイズが不正です。'));
      }
      tegaki.initFromReplay();
      tegaki.init();
      tegaki.setTool(tegaki.defaultTool);
      replay.currentPos = replay.duration;
      replay.maxEventsPerFrame = 2000;
      const deadline = Date.now() + 120000;
      let lastPercentage = -1;
      while (replay.eventIndex < replay.events.length) {
        const previousIndex = replay.eventIndex;
        replay.step(0);
        if (replay.eventIndex <= previousIndex) {
          throw new Error((labels.animation_upload_tgkr_playback ?? 'TGKRの再生処理を続行できませんでした。'));
        }
        const percentage = Math.min(100, Math.floor(replay.eventIndex / replay.events.length * 100));
        if (percentage !== lastPercentage) {
          updateStatus((labels.animation_upload_tgkr_progress ?? 'TGKRを確認しています… {percentage}%').replace('{percentage}', () => percentage));
          lastPercentage = percentage;
        }
        if (Date.now() >= deadline) throw new Error((labels.animation_upload_tgkr_timeout ?? 'TGKRの変換が時間内に完了しませんでした。'));
        await wait(0);
      }
      updateStatus((labels.animation_upload_tgkr_image ?? 'TGKRの最終画像を生成しています…'));
      const blob = await canvasBlob(tegaki.flatten());
      tegaki.destroy();
      return blob;
    } catch (error) {
      if (tegaki.bg) tegaki.destroy();
      throw error;
    }
  }

  function setFormImage(form, filename, previewUrl) {
    form.querySelectorAll('[name="picfile"]').forEach((field) => {
      field.disabled = true;
    });
    form.querySelectorAll('[data-animation-generated]').forEach((field) => field.remove());
    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = 'picfile';
    hidden.value = filename;
    hidden.dataset.animationGenerated = '1';
    form.appendChild(hidden);
    const directUpload = form.querySelector('[name="image_upload"]');
    if (directUpload) {
      directUpload.value = '';
      directUpload.disabled = true;
    }
    const animationCancel = form.querySelector('[data-animation-upload-cancel]');
    if (animationCancel) animationCancel.disabled = true;
    const preview = form.querySelector('[data-animation-upload-preview]');
    if (preview) {
      preview.replaceChildren();
      const image = document.createElement('img');
      image.src = previewUrl;
      image.alt = (labels.animation_upload_generated_image ?? '動画から生成した投稿画像');
      image.style.maxWidth = '240px';
      image.style.maxHeight = '240px';
      preview.appendChild(image);
    }
    updateImageAltField(form);
  }

  function updateImageAltField(form) {
    const row = form.querySelector('[data-image-alt-row]');
    if (!row) return;
    const hasPicture = Array.from(form.querySelectorAll('[name="picfile"]')).some((field) =>
      !field.disabled && field.value !== ''
    ) || Array.from(form.querySelectorAll('[name="image_upload"], [data-animation-upload-file]')).some((field) =>
      !field.disabled && field.files && field.files.length > 0
    );
    row.hidden = !hasPicture;
    row.querySelectorAll('[data-image-alt-input]').forEach((field) => {
      field.disabled = !hasPicture;
    });
  }

  function showPreparedPreview(form, picture) {
    const preview = form.querySelector('[data-animation-upload-preview]');
    if (!preview) return;
    const previousUrl = preview.dataset.objectUrl;
    if (previousUrl) URL.revokeObjectURL(previousUrl);
    const objectUrl = URL.createObjectURL(picture);
    preview.dataset.objectUrl = objectUrl;
    preview.replaceChildren();
    const image = document.createElement('img');
    image.src = objectUrl;
    image.alt = (labels.animation_upload_animation_preview ?? '動画から生成した投稿プレビュー');
    image.style.maxWidth = '240px';
    image.style.maxHeight = '240px';
    preview.appendChild(image);
  }

  function clearImageUploadPreview(form) {
    const preview = form.querySelector('[data-image-upload-preview]');
    if (!preview) return;
    if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
    delete preview.dataset.objectUrl;
    preview.replaceChildren();
  }

  function clearAnimationUploadPreview(form) {
    const preview = form.querySelector('[data-animation-upload-preview]');
    if (!preview) return;
    if (preview.dataset.objectUrl) URL.revokeObjectURL(preview.dataset.objectUrl);
    delete preview.dataset.objectUrl;
    preview.replaceChildren();
  }

  function showImageUploadPreview(form, file) {
    const preview = form.querySelector('[data-image-upload-preview]');
    if (!preview || !file) return;
    clearImageUploadPreview(form);
    const objectUrl = URL.createObjectURL(file);
    preview.dataset.objectUrl = objectUrl;
    const image = document.createElement('img');
    image.src = objectUrl;
    image.alt = (labels.animation_upload_image_preview ?? 'アップロード画像の投稿プレビュー');
    image.style.maxWidth = '240px';
    image.style.maxHeight = '240px';
    const details = document.createElement('p');
    details.dataset.imageUploadDetails = '1';
    details.textContent = (labels.animation_upload_image_check ?? '画像の情報を確認しています…');
    image.addEventListener('load', () => {
      const sourceWidth = image.naturalWidth;
      const sourceHeight = image.naturalHeight;
      let scale = 1;
      if (settings.uploadResizeWidth > 0 && sourceWidth > settings.uploadResizeWidth) {
        scale = Math.min(scale, settings.uploadResizeWidth / sourceWidth);
      }
      if (settings.uploadResizeHeight > 0 && sourceHeight > settings.uploadResizeHeight) {
        scale = Math.min(scale, settings.uploadResizeHeight / sourceHeight);
      }
      const savedWidth = Math.max(1, Math.floor(sourceWidth * scale));
      const savedHeight = Math.max(1, Math.floor(sourceHeight * scale));
      const sourceSize = Math.ceil(file.size / 1024);
      details.textContent = (labels.animation_upload_image_details ?? '選択中: {sourceWidth} × {sourceHeight}px、{sourceSize}KB。保存時: {savedWidth} × {savedHeight}px、{format}形式。').replace('{sourceWidth}', () => sourceWidth).replace('{sourceHeight}', () => sourceHeight).replace('{sourceSize}', () => sourceSize).replace('{savedWidth}', () => savedWidth).replace('{savedHeight}', () => savedHeight).replace('{format}', () => settings.uploadOutputFormat);
    }, { once: true });
    image.addEventListener('error', () => {
      details.textContent = (labels.animation_upload_image_check_failed ?? '画像をプレビューできません。投稿時にサーバーで検証されます。');
    }, { once: true });
    preview.append(image, details);
  }

  async function prepareAnimation(file, status) {
    const extension = file.name.toLowerCase().split('.').pop();
    if (extension !== 'pch' && extension !== 'tgkr') throw new Error((labels.animation_upload_extension ?? 'PCHまたはTGKRファイルを選択してください。'));
    if (extension === 'tgkr' && !settings.tegakiEnabled) throw new Error((labels.animation_upload_tgkr_disabled ?? 'Tegaki.jsが無効なためTGKRは利用できません。'));
    if (settings.maxWorkBytes < 1 || file.size < 1 || file.size > settings.maxWorkBytes) throw new Error((labels.animation_upload_file_size ?? '動画ファイルの容量が上限を超えています。'));
    const buffer = await file.arrayBuffer();
    return extension === 'pch'
      ? convertPch(buffer)
      : convertTgkr(buffer, (message) => { status.textContent = message; });
  }

  async function uploadConverted(form, file, picture) {
    const data = new FormData();
    const token = form.querySelector('[name="token"]');
    const resto = form.querySelector('[name="resto"]');
    data.append('token', token ? token.value : '');
    data.append('resto', resto ? resto.value : '');
    data.append('animation', file, file.name);
    data.append('picture', picture, 'animation.png');
    const response = await fetch(settings.endpoint, {
      method: 'POST', mode: 'same-origin', credentials: 'same-origin',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: data,
    });
    const text = await response.text();
    const lines = text.split(/\r?\n/);
    if (!response.ok || lines[0] !== 'ok' || !lines[1] || !lines[2]) {
      throw new Error(lines[0] === 'error' && lines[1] ? lines.slice(1).join('\n') : (labels.animation_upload_save_failed ?? '動画ファイルを保存できませんでした。'));
    }
    return { filename: lines[1], previewUrl: lines[2] };
  }

  // 投稿途中画像・通常画像・動画は一つだけを投稿対象にする。
  // 動画機能を無効にした構成でも、通常画像と投稿途中画像の選択は排他的に扱う。
  document.querySelectorAll('form').forEach((form) => {
    const temporaryImage = form.querySelector('select[name="picfile"]');
    const directUpload = form.querySelector('[name="image_upload"]');
    const animationUpload = form.querySelector('[data-animation-upload-file]');
    const directCancel = form.querySelector('[data-image-upload-cancel]');
    const animationCancel = form.querySelector('[data-animation-upload-cancel]');
    const status = form.querySelector('[data-animation-upload-status]');
    updateImageAltField(form);
    if (directUpload) {
      directUpload.addEventListener('change', () => {
        const file = directUpload.files && directUpload.files[0];
        if (file) showImageUploadPreview(form, file);
        else clearImageUploadPreview(form);
        if (directCancel) directCancel.disabled = !file;
        updateImageAltField(form);
      });
      if (directCancel) {
        directCancel.addEventListener('click', () => {
          directUpload.value = '';
          directUpload.dispatchEvent(new Event('change', { bubbles: true }));
        });
      }
    }
    if (!temporaryImage) return;

    const clearTemporaryImage = () => {
      if (temporaryImage.value === '') return false;
      temporaryImage.value = '';
      return true;
    };
    const clearFileInput = (input) => {
      if (!input || !input.files || !input.files[0]) return false;
      input.value = '';
      return true;
    };

    temporaryImage.addEventListener('change', () => {
      if (temporaryImage.value === '') {
        updateImageAltField(form);
        return;
      }
      const clearedImage = clearFileInput(directUpload);
      const clearedAnimation = clearFileInput(animationUpload);
      if (clearedImage) clearImageUploadPreview(form);
      if (clearedAnimation) clearAnimationUploadPreview(form);
      if (clearedImage && directCancel) directCancel.disabled = true;
      if (clearedAnimation && animationCancel) animationCancel.disabled = true;
      if (status && (clearedImage || clearedAnimation)) {
        status.textContent = (labels.animation_upload_picked_drawing ?? '投稿途中の画像を選択したため、画像・動画の選択を解除しました。');
      }
      updateImageAltField(form);
    });
    if (directUpload) {
      directUpload.addEventListener('change', () => {
        if (directUpload.files && directUpload.files[0] && clearTemporaryImage() && status) {
          status.textContent = (labels.animation_upload_picked_image ?? '画像を選択したため、投稿途中の画像の選択を解除しました。');
        }
      });
    }
    if (animationUpload) {
      animationUpload.addEventListener('change', () => {
        if (animationUpload.files && animationUpload.files[0] && clearTemporaryImage() && status) {
          status.textContent = (labels.animation_upload_picked_animation ?? '動画を選択したため、投稿途中の画像の選択を解除しました。');
        }
        updateImageAltField(form);
      });
    }
  });

  document.querySelectorAll('[data-animation-upload-file]').forEach((input) => {
    const form = input.closest('form');
    const status = form && form.querySelector('[data-animation-upload-status]');
    if (!form || !status) return;
    const directUpload = form.querySelector('[name="image_upload"]');
    const animationCancel = form.querySelector('[data-animation-upload-cancel]');
    let processing = false;
    let preparing = false;
    let preparedPicture = null;
    let preparation = null;

    if (directUpload) {
      directUpload.addEventListener('change', () => {
        if (!directUpload.files || !directUpload.files[0]) return;
        if (input.files && input.files[0]) {
          input.value = '';
          preparedPicture = null;
          preparation = null;
          clearAnimationUploadPreview(form);
          if (animationCancel) animationCancel.disabled = true;
          status.textContent = (labels.animation_upload_image_cleared_animation ?? '画像を選択したため、動画の選択を解除しました。');
        }
      });
    }

    input.addEventListener('change', () => {
      if (!input.files || !input.files[0]) {
        preparedPicture = null;
        preparation = null;
        clearAnimationUploadPreview(form);
        if (animationCancel) animationCancel.disabled = true;
        status.textContent = '';
        return;
      }
      if (animationCancel) animationCancel.disabled = false;
      if (preparing) {
        status.textContent = (labels.animation_upload_busy ?? '動画を確認中です。完了してから選択を変更してください。');
        return;
      }
      if (directUpload && directUpload.files && directUpload.files[0]) {
        directUpload.value = '';
        clearImageUploadPreview(form);
        const directCancel = form.querySelector('[data-image-upload-cancel]');
        if (directCancel) directCancel.disabled = true;
      }
      preparedPicture = null;
      preparing = true;
      status.textContent = (labels.animation_upload_working ?? '動画を確認してプレビューを生成しています…');
      const file = input.files[0];
      preparation = prepareAnimation(file, status)
        .then((picture) => {
          // 確認中に別のファイルが選ばれた場合は、古い結果を表示せず新しい選択を続けて処理する。
          if (!input.files || input.files[0] !== file) {
            preparation = null;
            preparing = false;
            window.setTimeout(() => input.dispatchEvent(new Event('change')), 0);
            return picture;
          }
          preparedPicture = picture;
          showPreparedPreview(form, picture);
          status.textContent = (labels.animation_upload_ready ?? 'プレビューを確認してから「書き込む」を押してください。');
          return picture;
        })
        .catch((error) => {
          preparedPicture = null;
          status.textContent = error instanceof Error ? error.message : String(error);
          throw error;
        })
        .finally(() => { preparing = false; });
      preparation.catch(() => {});
    });

    if (animationCancel) {
      animationCancel.addEventListener('click', () => {
        if (processing) return;
        input.value = '';
        preparedPicture = null;
        preparation = null;
        clearAnimationUploadPreview(form);
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
    }

    form.addEventListener('submit', async (event) => {
      const file = input.files && input.files[0];
      if (!file || input.disabled) return;
      event.preventDefault();
      if (processing) return;

      if (directUpload && directUpload.files && directUpload.files[0]) {
        status.textContent = (labels.animation_upload_choose_one ?? '画像と動画は同時に投稿できません。片方を選び直してください。');
        return;
      }
      processing = true;
      form.querySelectorAll('[type="submit"]').forEach((submit) => { submit.disabled = true; });
      try {
        if (!preparation) {
          preparing = true;
          status.textContent = (labels.animation_upload_working ?? '動画を確認してプレビューを生成しています…');
          preparation = prepareAnimation(file, status).finally(() => { preparing = false; });
        }
        const picture = preparedPicture || await preparation;
        preparedPicture = picture;
        status.textContent = (labels.animation_upload_saving ?? 'プレビュー確認済みの画像と動画を保存しています…');
        const result = await uploadConverted(form, file, picture);
        setFormImage(form, result.filename, result.previewUrl);
        input.value = '';
        input.disabled = true;
        status.textContent = (labels.animation_upload_posting ?? '動画の確認が完了しました。掲示板へ書き込んでいます…');
        processing = false;
        form.querySelectorAll('[type="submit"]').forEach((submit) => { submit.disabled = false; });
        const submitter = event.submitter instanceof HTMLElement
          ? event.submitter
          : form.querySelector('[type="submit"]');
        if (typeof form.requestSubmit === 'function') {
          form.requestSubmit(submitter || undefined);
        } else {
          const send = document.createElement('input');
          send.type = 'hidden';
          send.name = 'send';
          send.value = '1';
          form.appendChild(send);
          form.submit();
        }
      } catch (error) {
        document.querySelectorAll('[data-pch-conversion]').forEach((overlay) => overlay.remove());
        processing = false;
        status.textContent = error instanceof Error ? error.message : String(error);
        form.querySelectorAll('[type="submit"]').forEach((submit) => { submit.disabled = false; });
      }
    });
  });
})();

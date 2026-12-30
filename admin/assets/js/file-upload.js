/**
 * Premium file upload enhancer for admin forms.
 * Wraps native <input type="file"> into a styled dropzone with preview.
 */
(function () {
  'use strict';

  function formatBytes(bytes) {
    if (!bytes || bytes < 1) return '';
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / 1048576).toFixed(1) + ' MB';
  }

  function isImageFile(file) {
    return file && typeof file.type === 'string' && file.type.indexOf('image/') === 0;
  }

  function enhance(input) {
    if (!input || input.dataset.premiumUpload === '1') return;
    if (input.getAttribute('data-premium-skip') === '1' || input.classList.contains('hc-file')) {
      input.dataset.premiumUpload = '1';
      return;
    }
    if (input.closest('.file-upload, .hc-drop')) {
      input.dataset.premiumUpload = '1';
      return;
    }

    input.dataset.premiumUpload = '1';

    var wrap = document.createElement('div');
    wrap.className = 'file-upload' + (input.multiple ? ' is-multiple' : '');

    var drop = document.createElement('label');
    drop.className = 'file-upload-drop';
    drop.setAttribute('for', input.id || '');

    // Keep native input usable but visually hidden inside the zone
    if (!input.id) {
      input.id = 'fu_' + Math.random().toString(36).slice(2, 10);
      drop.setAttribute('for', input.id);
    }

    var icon = document.createElement('span');
    icon.className = 'file-upload-icon';
    icon.setAttribute('aria-hidden', 'true');
    icon.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 16V7"/><path d="M8.5 10.5 12 7l3.5 3.5"/><path d="M5 17.5V19a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-1.5"/></svg>';

    var compact = input.getAttribute('data-upload-compact') === '1'
      || !!input.closest('.home-cat-table, .col-image, td.col-image');

    if (compact) {
      wrap.classList.add('is-compact');
    }

    var title = document.createElement('span');
    title.className = 'file-upload-title';
    title.textContent = compact
      ? (input.multiple ? 'Drop or browse' : 'Drop image here or browse')
      : (input.multiple ? 'Drop files here or browse' : 'Drop image here or browse');

    var hint = document.createElement('span');
    hint.className = 'file-upload-hint';
    var accept = (input.getAttribute('accept') || '').trim();
    if (compact) {
      hint.textContent = 'PNG · JPG · WEBP';
    } else {
      hint.textContent = accept
        ? (input.multiple ? 'Multiple files · ' : '') + accept.replace(/\./g, '').toUpperCase()
        : (input.multiple ? 'Multiple files supported' : 'PNG, JPG, WEBP up to 5MB');
    }

    var meta = document.createElement('div');
    meta.className = 'file-upload-meta';
    meta.hidden = true;

    var preview = document.createElement('div');
    preview.className = 'file-upload-preview';
    preview.hidden = true;

    var clearBtn = document.createElement('button');
    clearBtn.type = 'button';
    clearBtn.className = 'file-upload-clear';
    clearBtn.textContent = 'Clear';
    clearBtn.hidden = true;

    drop.appendChild(icon);
    drop.appendChild(title);
    drop.appendChild(hint);

    var parent = input.parentNode;
    parent.insertBefore(wrap, input);
    wrap.appendChild(drop);
    wrap.appendChild(input);
    wrap.appendChild(preview);
    wrap.appendChild(meta);
    wrap.appendChild(clearBtn);

    input.classList.add('file-upload-input');

    function setEmpty() {
      wrap.classList.remove('has-file');
      title.textContent = compact
        ? (input.multiple ? 'Drop or browse' : 'Drop image here or browse')
        : (input.multiple ? 'Drop files here or browse' : 'Drop image here or browse');
      meta.hidden = true;
      meta.textContent = '';
      preview.hidden = true;
      preview.innerHTML = '';
      clearBtn.hidden = true;
    }

    function renderFiles(files) {
      var list = Array.prototype.slice.call(files || []);
      if (!list.length) {
        setEmpty();
        return;
      }

      wrap.classList.add('has-file');
      clearBtn.hidden = false;

      if (list.length === 1) {
        title.textContent = list[0].name;
        meta.hidden = false;
        meta.textContent = formatBytes(list[0].size) + (isImageFile(list[0]) ? ' · Image ready' : ' · File ready');
      } else {
        title.textContent = list.length + ' files selected';
        var total = list.reduce(function (sum, f) { return sum + (f.size || 0); }, 0);
        meta.hidden = false;
        meta.textContent = formatBytes(total) + ' total';
      }

      preview.innerHTML = '';
      var show = list.slice(0, 4);
      var hasPreview = false;
      show.forEach(function (file) {
        if (!isImageFile(file)) return;
        hasPreview = true;
        var img = document.createElement('img');
        img.alt = '';
        img.src = URL.createObjectURL(file);
        img.onload = function () {
          try { URL.revokeObjectURL(img.src); } catch (e) {}
        };
        preview.appendChild(img);
      });
      preview.hidden = !hasPreview;
    }

    input.addEventListener('change', function () {
      renderFiles(input.files);
    });

    clearBtn.addEventListener('click', function (e) {
      e.preventDefault();
      input.value = '';
      setEmpty();
    });

    ;['dragenter', 'dragover'].forEach(function (evt) {
      drop.addEventListener(evt, function (e) {
        e.preventDefault();
        e.stopPropagation();
        wrap.classList.add('is-dragover');
      });
    });

    ;['dragleave', 'drop'].forEach(function (evt) {
      drop.addEventListener(evt, function (e) {
        e.preventDefault();
        e.stopPropagation();
        wrap.classList.remove('is-dragover');
      });
    });

    drop.addEventListener('drop', function (e) {
      var dt = e.dataTransfer;
      if (!dt || !dt.files || !dt.files.length) return;
      try {
        if (typeof DataTransfer !== 'undefined') {
          var transfer = new DataTransfer();
          var max = input.multiple ? dt.files.length : 1;
          for (var i = 0; i < max; i++) {
            transfer.items.add(dt.files[i]);
          }
          input.files = transfer.files;
        } else {
          input.files = dt.files;
        }
      } catch (err) {
        input.click();
        return;
      }
      renderFiles(input.files);
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }

  function boot() {
    document.querySelectorAll('input[type="file"]').forEach(enhance);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }

  // Re-enhance if admin pages inject forms dynamically
  window.JasfitEnhanceFileUploads = boot;
})();

(function () {
  function initEditors(root) {
    if (typeof ClassicEditor === 'undefined') return;
    var scope = root || document;
    var nodes = scope.querySelectorAll('textarea.js-editor');
    if (!nodes.length) return;

    nodes.forEach(function (el) {
      if (el.dataset.ckReady === '1') return;
      // Skip editors inside inactive tabs until tab is shown
      var panel = el.closest('.tab-panel');
      if (panel && !panel.classList.contains('active')) return;

      el.dataset.ckReady = '1';
      ClassicEditor.create(el, {
        toolbar: {
          items: [
            'heading', '|',
            'bold', 'italic', 'link', '|',
            'bulletedList', 'numberedList', 'blockQuote', '|',
            'insertTable', 'undo', 'redo'
          ]
        },
        heading: {
          options: [
            { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
            { model: 'heading2', view: 'h2', title: 'Heading 2', class: 'ck-heading_heading2' },
            { model: 'heading3', view: 'h3', title: 'Heading 3', class: 'ck-heading_heading3' }
          ]
        }
      }).then(function (editor) {
        var form = el.closest('form');
        if (form && !form.dataset.ckBound) {
          form.dataset.ckBound = '1';
          form.addEventListener('submit', function () {
            form.querySelectorAll('textarea.js-editor').forEach(function (ta) {
              // editors store instance on element
            });
          });
        }
        el._ckeditor = editor;
        if (form) {
          form.addEventListener('submit', function () {
            if (el._ckeditor) el.value = el._ckeditor.getData();
          });
        }
      }).catch(function (err) {
        el.dataset.ckReady = '0';
        console.error('CKEditor failed', err);
      });
    });
  }

  window.JSFIT_initEditors = initEditors;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { initEditors(); });
  } else {
    initEditors();
  }
})();

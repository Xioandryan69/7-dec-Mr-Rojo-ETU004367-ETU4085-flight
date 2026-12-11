document.querySelectorAll('form[data-disable-on-submit]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    if (event.defaultPrevented) return;
    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((button) => {
      if (!button.dataset.originalLabel) {
        button.dataset.originalLabel = button.tagName === 'INPUT' ? button.value : button.textContent;
      }
      button.disabled = true;
      if (button.tagName === 'INPUT') {
        button.value = 'Envoi en cours…';
      } else {
        button.textContent = 'Envoi en cours…';
      }
    });
  });
});

function restoreSubmitButtons(root = document) {
  root.querySelectorAll('form[data-disable-on-submit] button[type="submit"], form[data-disable-on-submit] input[type="submit"]').forEach((button) => {
    button.disabled = false;
    if (button.dataset.originalLabel) {
      if (button.tagName === 'INPUT') {
        button.value = button.dataset.originalLabel;
      } else {
        button.textContent = button.dataset.originalLabel;
      }
    }
  });
}

window.addEventListener('pageshow', () => restoreSubmitButtons());
window.addEventListener('kibo:enable-submit', (e) => restoreSubmitButtons(e.target || document));
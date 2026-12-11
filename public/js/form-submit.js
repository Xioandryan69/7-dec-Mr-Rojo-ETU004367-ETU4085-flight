document.querySelectorAll('form[data-disable-on-submit]').forEach((form) => {
  form.addEventListener('submit', () => {
    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((button) => {
      button.dataset.originalLabel = button.tagName === 'INPUT' ? button.value : button.textContent;
      button.disabled = true;
      if (button.tagName === 'INPUT') {
        button.value = 'Envoi en cours…';
      } else {
        button.textContent = 'Envoi en cours…';
      }
    });
  });
});

window.addEventListener('pageshow', () => {
  document.querySelectorAll('form[data-disable-on-submit] button[type="submit"], form[data-disable-on-submit] input[type="submit"]').forEach((button) => {
    button.disabled = false;
    if (button.dataset.originalLabel) {
      if (button.tagName === 'INPUT') {
        button.value = button.dataset.originalLabel;
      } else {
        button.textContent = button.dataset.originalLabel;
      }
    }
  });
});

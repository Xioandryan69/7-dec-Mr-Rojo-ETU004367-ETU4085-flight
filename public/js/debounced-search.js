document.querySelectorAll('form[data-debounced-search]').forEach((form) => {
  const search = form.querySelector('input[name="q"]');
  if (!search) return;

  let timeout;
  search.addEventListener('input', () => {
    window.clearTimeout(timeout);
    timeout = window.setTimeout(() => form.requestSubmit(), 350);
  });
});

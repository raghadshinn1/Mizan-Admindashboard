(() => {
  const dialog = document.getElementById('invoiceVoidModal');
  const form = document.getElementById('invoiceVoidForm');
  if (!dialog || !form) return;

  document.addEventListener('click', event => {
    const button = event.target.closest('[data-void-url]');
    if (!button) return;
    form.action = button.dataset.voidUrl;
    form.querySelector('[name="reason"]').value = '';
    dialog.showModal();
  });
})();
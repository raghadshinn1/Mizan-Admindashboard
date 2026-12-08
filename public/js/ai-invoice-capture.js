(() => {
  'use strict';
  const $ = (selector, root = document) => root.querySelector(selector);
  const app = $('#aiCaptureApp');
  if (!app) return;

  const approvalLimit = Number(app.dataset.approvalLimit || 5000);
  const fields = ['supplier','invoiceNo','invoiceDate','dueDate','currency','taxRate','subtotal','taxAmount','description'];
  const state = { file: null, previewUrl: null, extracted: false, currencyMismatch: false };
  const fileInput = $('#invoiceFile');
  const dropZone = $('#dropZone');
  const form = $('#invoiceReviewForm');
  const extractBtn = $('#extractBtn');
  const verifiedCheck = $('#verifiedCheck');
  const submitBtn = $('#submitInvoice');
  const taxAmount = $('#taxAmount');
  const subtotal = $('#subtotal');
  const taxRate = $('#taxRate');
  const supplierContact = $('#supplierContactId');
  const expenseAccount = $('#expenseAccountId');
  const extractUrl = app.dataset.extractUrl || '/ai-invoice-capture/extract';
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
  }
  function money(value, currency) {
    return `${escapeHtml(currency)} ${Number(value || 0).toLocaleString('en-US',{minimumFractionDigits:3,maximumFractionDigits:3})}`;
  }
  function showToast(message) {
    const toast = $('#toast');
    toast.textContent = message;
    toast.classList.add('show');
    clearTimeout(showToast.timer);
    showToast.timer = setTimeout(() => toast.classList.remove('show'), 3200);
  }
  function setBanner(title, detail) {
    $('#reviewBanner').innerHTML = `<span><svg class="icon" aria-hidden="true"><use href="#icon-sparkles"></use></svg></span><div><b>${escapeHtml(title)}</b><small>${escapeHtml(detail)}</small></div>`;
  }
  function updateTotal() {
    const total = Math.max(0, Number(subtotal.value || 0)) + Math.max(0, Number(taxAmount.value || 0));
    $('#invoiceTotal').textContent = total.toLocaleString('en-US',{minimumFractionDigits:3,maximumFractionDigits:3});
    const currency = $('#currency').value;
    $('#totalCurrency').textContent = currency;
    $('#subtotalCurrency').textContent = currency;
    $('#taxCurrency').textContent = currency;
    const message = $('#validationMessage');
    if (total > approvalLimit) {
      message.hidden = false;
      message.textContent = `Company admin approval required · This invoice is above ${money(approvalLimit, currency)} (${money(total, currency)}).`;
    } else {
      message.hidden = true;
      message.textContent = '';
    }
    updateSubmitState();
    return total;
  }
  function updateSubmitState() {
    const filled = ['supplier','invoiceNo','invoiceDate','dueDate','subtotal'].every(id => String($('#'+id).value).trim() !== '')
      && supplierContact.value !== ''
      && expenseAccount.value !== ''
      && taxRate.value !== '';
    const datesOk = !$('#invoiceDate').value || !$('#dueDate').value || $('#dueDate').value >= $('#invoiceDate').value;
    submitBtn.disabled = !(filled && datesOk && Number(subtotal.value) >= 0 && verifiedCheck.checked && !state.currencyMismatch);
  }
  function selectedTaxRate() {
    return Number(taxRate.selectedOptions[0]?.dataset.rate || 0);
  }
  function clearPreview() {
    if (state.previewUrl) URL.revokeObjectURL(state.previewUrl);
    state.previewUrl = null;
    state.file = null;
    state.currencyMismatch = false;
    fileInput.value = '';
    $('#fileMeta').hidden = true;
    $('#previewLabel').textContent = 'No document selected';
    $('#previewArea').innerHTML = '<div class="aic-empty-preview"><span><svg class="icon" aria-hidden="true"><use href="#icon-scan"></use></svg></span><b>Your document will appear here</b><small>Upload a PDF or image to preview it before review.</small></div>';
    extractBtn.disabled = true;
  }
  function useFile(file) {
    if (!file) return;
    const allowed = ['application/pdf','image/jpeg','image/png','image/webp'];
    const extensionOk = /\.(pdf|jpe?g|png|webp)$/i.test(file.name);
    if ((!allowed.includes(file.type) && !extensionOk) || file.size > 5 * 1024 * 1024) {
      showToast(file.size > 5 * 1024 * 1024 ? 'File is larger than 5 MB.' : 'Please choose a PDF, JPG, PNG or WEBP file.');
      fileInput.value = '';
      return;
    }
    clearPreview();
    state.file = file;
    state.previewUrl = URL.createObjectURL(file);
    $('#fileMeta').hidden = false;
    $('#fileName').textContent = file.name;
    $('#fileSize').textContent = `${(file.size / 1024).toFixed(1)} KB`;
    $('#fileIcon').textContent = file.type === 'application/pdf' || /\.pdf$/i.test(file.name) ? 'PDF' : 'IMG';
    $('#previewLabel').textContent = 'Uploaded document';
    const preview = $('#previewArea');
    if (file.type === 'application/pdf' || /\.pdf$/i.test(file.name)) {
      preview.innerHTML = `<iframe title="Invoice PDF preview" src="${state.previewUrl}"></iframe>`;
    } else {
      preview.innerHTML = `<img alt="Uploaded invoice preview" src="${state.previewUrl}">`;
    }
    extractBtn.disabled = false;
    state.extracted = false;
    $('#confidenceBadge').classList.remove('ready');
    $('#confidenceBadge').textContent = 'Document uploaded';
    setBanner('Document ready for extraction', 'Click extract to read invoice fields with AI for your review.');
    verifiedCheck.checked = false;
    updateSubmitState();
  }

  fileInput.addEventListener('change', event => useFile(event.target.files[0]));
  $('#removeFile').addEventListener('click', clearPreview);
  ['dragenter','dragover'].forEach(type => dropZone.addEventListener(type, event => {
    event.preventDefault(); dropZone.classList.add('dragover');
  }));
  ['dragleave','drop'].forEach(type => dropZone.addEventListener(type, event => {
    event.preventDefault(); dropZone.classList.remove('dragover');
  }));
  dropZone.addEventListener('drop', event => useFile(event.dataTransfer.files[0]));

  function applyExtractedData(data) {
    const documentCurrency = String(data.currency || '').toUpperCase();
    const companyCurrency = $('#currency').value;
    state.currencyMismatch = Boolean(documentCurrency && documentCurrency !== companyCurrency);
    const map = {
      supplier: data.vendor_name ?? data.customer_name ?? '',
      invoiceNo: data.invoice_number ?? '',
      invoiceDate: data.invoice_date ?? '',
      dueDate: data.due_date ?? '',
      currency: companyCurrency,
      subtotal: data.subtotal !== null && data.subtotal !== undefined ? Number(data.subtotal).toFixed(3) : '',
      taxAmount: data.tax_amount !== null && data.tax_amount !== undefined ? Number(data.tax_amount).toFixed(3) : '',
      description: Array.isArray(data.lines) && data.lines.length
        ? data.lines.map(line => line.description).filter(Boolean).join('، ')
        : ''
    };

    fields.forEach(key => {
      const el = $('#' + key);
      if (el && map[key] !== undefined && map[key] !== '') {
        el.value = map[key];
      }
    });

    const supplierName = String(map.supplier).trim().toLocaleLowerCase();
    const matchingSupplier = Array.from(supplierContact.options).find(option => option.textContent.trim().toLocaleLowerCase() === supplierName);
    supplierContact.value = matchingSupplier?.value || '';

    if (map.subtotal && map.taxAmount && Number(map.subtotal) > 0) {
      const computedRate = (Number(map.taxAmount) / Number(map.subtotal)) * 100;
      if (Number.isFinite(computedRate)) {
        const matchingRate = Array.from(taxRate.options).find(option => Math.abs(Number(option.dataset.rate) - computedRate) < 0.02);
        if (matchingRate) taxRate.value = matchingRate.value;
      }
    }

    state.extracted = true;
    const confidencePct = Math.round((Number(data.confidence_score ?? 0)) * 100);
    $('#confidenceBadge').textContent = `AI confidence · ${confidencePct}%`;
    $('#confidenceBadge').classList.add('ready');

    if (state.currencyMismatch) {
      setBanner('Currency mismatch', `This company records invoices in ${companyCurrency}. This document shows ${documentCurrency}; conversion is not supported.`);
    } else if (data.needs_review) {
      setBanner('Review required', 'Some totals or confidence values need manual verification before saving.');
    } else {
      setBanner('Extraction completed', 'Fields populated from document. Review every value before confirming.');
    }

    verifiedCheck.checked = false;
    updateTotal();
  }

  extractBtn.addEventListener('click', async () => {
    if (!state.file) return;
    extractBtn.disabled = true;
    const originalHtml = extractBtn.innerHTML;
    extractBtn.innerHTML = '<svg class="icon is-spinning" aria-hidden="true"><use href="#icon-loader"></use></svg> Reading document…';

    try {
      const payload = new FormData();
      payload.append('invoice_file', state.file);

      const response = await fetch(extractUrl, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': csrfToken,
          'Accept': 'application/json'
        },
        body: payload
      });

      const result = await response.json();
      if (!response.ok || !result.ok || !result.data) {
        throw new Error(result.message || 'Extraction failed');
      }

      applyExtractedData(result.data);
      showToast('Invoice details extracted. Please verify before continuing.');
    } catch (error) {
      showToast(error.message || 'Could not extract invoice details.');
    } finally {
      extractBtn.disabled = false;
      extractBtn.innerHTML = originalHtml;
    }
  });

  form.addEventListener('submit', async event => {
    event.preventDefault();
    const total = updateTotal();
    const date = $('#invoiceDate').value;
    const dueDate = $('#dueDate').value;
    if (dueDate < date) { showToast('Due date cannot be earlier than invoice date.'); return; }
    if (!verifiedCheck.checked) { showToast('Please confirm that you reviewed the source document.'); return; }
    if (total <= 0) { showToast('Invoice total must be greater than zero.'); return; }
    const selectedRate = Number(taxRate.selectedOptions[0]?.dataset.rate || 0);
    const expectedTax = Number((Number(subtotal.value) * selectedRate / 100).toFixed(3));
    if (Math.abs(expectedTax - Number(taxAmount.value || 0)) > 0.001) {
      showToast('Tax amount does not match the selected company tax rate. Correct it before continuing.');
      return;
    }

    $('#submissionInvoiceNo').value = $('#invoiceNo').value.trim();
    $('#submissionContactId').value = supplierContact.value;
    $('#submissionIssueDate').value = date;
    $('#submissionDueDate').value = dueDate;
    $('#submissionAccountId').value = expenseAccount.value;
    $('#submissionTaxRateId').value = taxRate.value;
    $('#submissionDescription').value = $('#description').value.trim() || `Supplier invoice ${$('#invoiceNo').value.trim()}`;
    $('#submissionUnitPrice').value = Number(subtotal.value).toFixed(3);
    const submission = new FormData($('#captureSubmissionForm'));
    submission.append('invoice_file', state.file);
    submitBtn.disabled = true;

    try {
      const response = await fetch($('#captureSubmissionForm').action, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
        body: submission
      });
      const result = await response.json();
      if (!response.ok || !result.ok) {
        const firstError = Object.values(result.errors || {}).flat()[0];
        throw new Error(firstError || result.message || 'Invoice could not be saved.');
      }
      window.location.assign(result.redirect);
    } catch (error) {
      showToast(error.message || 'Invoice could not be saved.');
      updateSubmitState();
    }
  });
  [subtotal,taxAmount,$('#currency'),taxRate,$('#supplier'),supplierContact,expenseAccount,$('#invoiceNo'),$('#invoiceDate'),$('#dueDate'),verifiedCheck].forEach(el => {
    el.addEventListener('input', () => {
      if (el === taxRate) taxAmount.value = (Number(subtotal.value || 0) * selectedTaxRate() / 100).toFixed(3);
      updateTotal();
    });
    el.addEventListener('change', () => {
      if (el === taxRate) taxAmount.value = (Number(subtotal.value || 0) * selectedTaxRate() / 100).toFixed(3);
      updateTotal();
    });
  });
  subtotal.addEventListener('input', () => { taxAmount.value = (Number(subtotal.value || 0) * selectedTaxRate() / 100).toFixed(3); updateTotal(); });
  $('#currency').addEventListener('change', updateTotal);
  $('#taxRate').addEventListener('change', () => { taxAmount.value = (Number(subtotal.value || 0) * selectedTaxRate() / 100).toFixed(3); updateTotal(); });

  updateTotal();
})();
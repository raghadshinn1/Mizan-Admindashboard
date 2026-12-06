(() => {
  'use strict';
  const $ = (selector, root = document) => root.querySelector(selector);
  const app = $('#aiCaptureApp');
  if (!app) return;

  const STORAGE_KEY = 'mizan:ai-capture-demo:v1';
  const THRESHOLD = 5000;
  const fields = ['supplier','invoiceNo','invoiceDate','dueDate','currency','taxRate','subtotal','taxAmount','description'];
  const state = { file: null, previewUrl: null, extracted: false, items: loadItems() };
  const fileInput = $('#invoiceFile');
  const dropZone = $('#dropZone');
  const form = $('#invoiceReviewForm');
  const extractBtn = $('#extractBtn');
  const verifiedCheck = $('#verifiedCheck');
  const submitBtn = $('#submitInvoice');
  const taxAmount = $('#taxAmount');
  const subtotal = $('#subtotal');
  const taxRate = $('#taxRate');
  const extractUrl = app.dataset.extractUrl || '/ai-invoice-capture/extract';
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  function loadItems() {
    try { const value = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]'); return Array.isArray(value) ? value : []; }
    catch (_) { return []; }
  }
  function persist() { localStorage.setItem(STORAGE_KEY, JSON.stringify(state.items)); }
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
    if (total > THRESHOLD) {
      message.hidden = false;
      message.textContent = `Admin approval required · This invoice is above JOD 5,000 (${money(total, currency)}). It will be sent to the company admin after your review.`;
    } else {
      message.hidden = true;
      message.textContent = '';
    }
    updateSubmitState();
    return total;
  }
  function updateSubmitState() {
    const filled = ['supplier','invoiceNo','invoiceDate','dueDate','subtotal'].every(id => String($('#'+id).value).trim() !== '');
    const datesOk = !$('#invoiceDate').value || !$('#dueDate').value || $('#dueDate').value >= $('#invoiceDate').value;
    submitBtn.disabled = !(filled && datesOk && Number(subtotal.value) >= 0 && verifiedCheck.checked);
  }
  function clearPreview() {
    if (state.previewUrl) URL.revokeObjectURL(state.previewUrl);
    state.previewUrl = null;
    state.file = null;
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
    if ((!allowed.includes(file.type) && !extensionOk) || file.size > 10 * 1024 * 1024) {
      showToast(file.size > 10 * 1024 * 1024 ? 'File is larger than 10 MB.' : 'Please choose a PDF, JPG, PNG or WEBP file.');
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
    const map = {
      supplier: data.vendor_name ?? data.customer_name ?? '',
      invoiceNo: data.invoice_number ?? '',
      invoiceDate: data.invoice_date ?? '',
      dueDate: data.due_date ?? '',
      currency: data.currency || $('#currency').value || 'JOD',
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

    if (map.subtotal && map.taxAmount && Number(map.subtotal) > 0) {
      const computedRate = (Number(map.taxAmount) / Number(map.subtotal)) * 100;
      if (Number.isFinite(computedRate)) {
        taxRate.value = computedRate.toFixed(1).replace(/\.0$/, '');
      }
    }

    state.extracted = true;
    const confidencePct = Math.round((Number(data.confidence_score ?? 0)) * 100);
    $('#confidenceBadge').textContent = `AI confidence · ${confidencePct}%`;
    $('#confidenceBadge').classList.add('ready');

    if (data.needs_review) {
      setBanner('Review required', 'Some totals or confidence values need manual verification before saving.');
    } else {
      setBanner('Extraction completed', 'Fields populated from document. Review every value before confirming.');
    }

    verifiedCheck.checked = false;
    updateTotal();
  }

  function fillSample() {
    const today = new Date();
    const date = new Date(today.getFullYear(), today.getMonth(), Math.max(1, today.getDate() - 2));
    const due = new Date(today.getFullYear(), today.getMonth() + 1, date.getDate());
    const fmt = d => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
    const sample = {
      supplier: 'Amman Office Supplies Co.',
      invoiceNo: `AM-2026-${String(Math.floor(Math.random()*800)+100)}`,
      invoiceDate: fmt(date), dueDate: fmt(due), currency: 'JOD',
      taxRate: '16', subtotal: '5200.000', taxAmount: '832.000',
      description: 'Office equipment, printer supplies and stationery.'
    };
    fields.forEach(key => { const el = $('#'+key); if (el) el.value = sample[key] ?? ''; });
    state.extracted = true;
    $('#confidenceBadge').textContent = 'Demo confidence · 96%';
    $('#confidenceBadge').classList.add('ready');
    setBanner('Sample extraction completed', 'AI-style sample values are ready. Review and edit every field before confirming.');
    verifiedCheck.checked = false;
    updateTotal();
  }
  $('#loadSampleBtn').addEventListener('click', () => {
    fillSample();
    showToast('Sample invoice loaded. Review the details before continuing.');
  });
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

  function generateEntryNumber() {
    const year = new Date().getFullYear();
    const key = `mizan:ai-capture-entry-sequence:${year}`;
    const next = Number(localStorage.getItem(key) || 0) + 1;
    localStorage.setItem(key, String(next));
    return `JE-${year}-${String(next).padStart(4,'0')}`;
  }
  function postItem(item, actor) {
    item.status = 'posted';
    item.approvedBy = actor;
    item.approvedAt = new Date().toISOString();
    item.journalEntry = generateEntryNumber();
    item.postedAt = new Date().toISOString();
  }
  function renderQueue() {
    const role = $('#demoRole').value;
    const queue = $('#approvalQueue');
    const waiting = state.items.filter(item => item.status === 'waiting_admin').length;
    const posted = state.items.filter(item => item.status === 'posted').length;
    $('#statReviewed').textContent = state.items.length;
    $('#statWaiting').textContent = waiting;
    $('#statPosted').textContent = posted;
    $('#roleHint').textContent = role === 'admin'
      ? 'Company admin view: review invoices above JOD 5,000 and approve or reject them.'
      : 'Accountant view: invoices above JOD 5,000 wait for the company admin. Lower-value invoices are posted after accountant confirmation.';
    if (!state.items.length) {
      queue.innerHTML = '<div class="aic-queue-empty"><span><svg class="icon" aria-hidden="true"><use href="#icon-folder-open"></use></svg></span><b>No invoices in the queue yet</b><small>Submit a reviewed invoice to see its approval path here.</small></div>';
      return;
    }
    queue.innerHTML = state.items.slice().reverse().map(item => {
      const status = item.status === 'waiting_admin'
        ? '<span class="aic-status wait">Waiting for admin</span>'
        : item.status === 'posted'
          ? `<span class="aic-status done">Posted · <span class="aic-entry-no">${escapeHtml(item.journalEntry)}</span></span>`
          : '<span class="aic-status rejected">Rejected</span>';
      let actions = '';
      if (role === 'admin' && item.status === 'waiting_admin') {
        actions = `<button class="aic-mini-btn approve" data-action="approve" data-id="${item.id}">Approve & post</button><button class="aic-mini-btn reject" data-action="reject" data-id="${item.id}">Reject</button>`;
      } else if (role === 'accountant' && item.status === 'waiting_admin') {
        actions = '<small class="aic-queue-main">Admin action required</small>';
      } else if (item.status === 'posted') {
        actions = `<span class="aic-entry-no">${escapeHtml(item.journalEntry)}</span>`;
      } else {
        actions = `<small>Reason: ${escapeHtml(item.rejectionReason || 'Not provided')}</small>`;
      }
      return `<article class="aic-queue-item">
        <div class="aic-queue-main"><strong>${escapeHtml(item.supplier)} · ${escapeHtml(item.invoiceNo)}</strong><small>${escapeHtml(item.createdAtLabel)} · ${escapeHtml(item.currency)} · ${item.total.toFixed(3)}</small>${item.fileName ? `<small>Source: ${escapeHtml(item.fileName)}</small>` : ''}</div>
        <div class="aic-queue-amount"><b>${money(item.total,item.currency)}</b><small>${item.total > THRESHOLD ? 'Admin approval required' : 'Within accountant limit'}</small><div>${status}</div></div>
        <div class="aic-queue-actions">${actions}</div>
      </article>`;
    }).join('');
  }

  form.addEventListener('submit', event => {
    event.preventDefault();
    const total = updateTotal();
    const date = $('#invoiceDate').value;
    const dueDate = $('#dueDate').value;
    if (dueDate < date) { showToast('Due date cannot be earlier than invoice date.'); return; }
    if (!verifiedCheck.checked) { showToast('Please confirm that you reviewed the source document.'); return; }
    if (total <= 0) { showToast('Invoice total must be greater than zero.'); return; }
    const item = {
      id: `${Date.now()}-${Math.random().toString(16).slice(2,7)}`,
      supplier: $('#supplier').value.trim(),
      invoiceNo: $('#invoiceNo').value.trim(),
      invoiceDate: date,
      dueDate,
      currency: $('#currency').value,
      subtotal: Number(subtotal.value),
      tax: Number(taxAmount.value || 0),
      total,
      description: $('#description').value.trim(),
      fileName: state.file?.name || '',
      createdAtLabel: new Date().toLocaleString(),
      status: total > THRESHOLD ? 'waiting_admin' : 'posted',
      approvedBy: null,
      journalEntry: null
    };
    if (item.status === 'posted') postItem(item, 'Accountant');
    state.items.push(item);
    persist();
    renderQueue();
    form.reset();
    state.extracted = false;
    clearPreview();
    $('#confidenceBadge').textContent = 'Waiting for document';
    $('#confidenceBadge').classList.remove('ready');
    setBanner('Ready when you are', 'Upload a document, then extract fields with AI to populate this form.');
    updateTotal();
    showToast(item.status === 'waiting_admin'
      ? 'Submitted. This invoice is waiting for company admin approval.'
      : `Approved by accountant. Journal entry ${item.journalEntry} generated.`);
    $('#approvalQueue').scrollIntoView({behavior:'smooth',block:'nearest'});
  });

  $('#approvalQueue').addEventListener('click', event => {
    const button = event.target.closest('[data-action]');
    if (!button) return;
    const item = state.items.find(row => row.id === button.dataset.id);
    if (!item || item.status !== 'waiting_admin') return;
    if ($('#demoRole').value !== 'admin') { showToast('Switch to Company admin to complete this action.'); return; }
    if (button.dataset.action === 'approve') {
      postItem(item, 'Company admin');
      persist(); renderQueue();
      showToast(`Invoice approved. Journal entry ${item.journalEntry} generated.`);
    } else if (button.dataset.action === 'reject') {
      const reason = prompt('Reason for rejection (required):');
      if (reason === null) return;
      if (!reason.trim()) { showToast('Please enter a rejection reason.'); return; }
      item.status = 'rejected';
      item.rejectionReason = reason.trim();
      item.rejectedBy = 'Company admin';
      persist(); renderQueue();
      showToast('Invoice rejected and returned for correction.');
    }
  });
  $('#demoRole').addEventListener('change', renderQueue);
  [subtotal,taxAmount,$('#currency'),taxRate,$('#supplier'),$('#invoiceNo'),$('#invoiceDate'),$('#dueDate'),verifiedCheck].forEach(el => {
    el.addEventListener('input', () => {
      if (el === taxRate) taxAmount.value = (Number(subtotal.value || 0) * Number(taxRate.value || 0) / 100).toFixed(3);
      updateTotal();
    });
    el.addEventListener('change', () => {
      if (el === taxRate) taxAmount.value = (Number(subtotal.value || 0) * Number(taxRate.value || 0) / 100).toFixed(3);
      updateTotal();
    });
  });
  subtotal.addEventListener('input', () => { taxAmount.value = (Number(subtotal.value || 0) * Number(taxRate.value || 0) / 100).toFixed(3); updateTotal(); });
  $('#currency').addEventListener('change', updateTotal);
  $('#taxRate').addEventListener('change', () => { taxAmount.value = (Number(subtotal.value || 0) * Number(taxRate.value || 0) / 100).toFixed(3); updateTotal(); });

  renderQueue();
  updateTotal();
})();
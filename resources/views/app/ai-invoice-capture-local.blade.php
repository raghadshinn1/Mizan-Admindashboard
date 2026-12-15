@extends('layouts.dash')

@section('title', 'AI Invoice Capture')
@section('sub', 'Extract and review supplier invoice details locally')
@section('pageclass', 'local-ai-page')
@section('bare', '1')

@push('head')
<style>
.local-ai-page{background:#f4f6f8}.local-ai{max-width:1240px;margin:0 auto}.local-ai-header{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;margin-bottom:22px}.local-ai-header h1{margin:0;font-size:30px;line-height:1.1;letter-spacing:0}.local-ai-header p{margin:8px 0 0;color:#667085}.local-ai-status{display:inline-flex;align-items:center;gap:8px;min-height:36px;padding:8px 12px;border:1px solid #e1e5ea;border-radius:8px;background:#fff;color:#475467;font-size:13px}.local-ai-status.ready{color:#16745a;border-color:#bddbd1;background:#f2fbf7}.local-ai-status.error{color:#b42318;border-color:#fecaca;background:#fff5f5}.local-ai-status.busy:before{content:'';width:12px;height:12px;border:2px solid #cbd5e1;border-top-color:#16745a;border-radius:50%;animation:spin .8s linear infinite}@keyframes spin{to{transform:rotate(360deg)}}
.local-ai-layout{display:grid;grid-template-columns:minmax(280px,.82fr) minmax(390px,1.18fr);gap:18px}.local-ai-panel{min-width:0;border:1px solid #e2e6ea;border-radius:8px;background:#fff}.local-ai-panel-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:18px 20px;border-bottom:1px solid #edf0f2}.local-ai-panel-head h2{margin:0;font-size:16px;line-height:1.3}.local-ai-panel-head p{margin:5px 0 0;color:#667085;font-size:13px}.local-ai-limit{flex:none;padding:5px 8px;border-radius:6px;background:#f2f4f7;color:#667085;font-size:11px;font-weight:700}.local-ai-body{padding:20px}
.dropzone{min-height:190px;border:1.5px dashed #b8c1ca;border-radius:8px;background:#fafbfc;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:24px;cursor:pointer;transition:.15s}.dropzone.drag{border-color:#16745a;background:#f2fbf7}.dropzone-icon{width:44px;height:44px;border-radius:8px;background:#edf7f3;color:#16745a;display:grid;place-items:center;margin-bottom:12px}.dropzone-icon .icon{width:22px;height:22px}.dropzone strong{font-size:14px}.dropzone span{margin-top:5px;color:#667085;font-size:13px}.dropzone small{margin-top:12px;color:#98a2b3;font-size:11px}.dropzone input{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)}
.preview{margin-top:14px;height:280px;border:1px solid #edf0f2;border-radius:8px;overflow:hidden;background:#f8fafb}.preview-empty{height:100%;display:grid;place-items:center;text-align:center;color:#98a2b3;font-size:13px}.preview-empty .icon{width:28px;height:28px;margin-bottom:8px}.preview img,.preview iframe{width:100%;height:100%;display:block;border:0;object-fit:contain}.panel-actions{display:flex;gap:8px;margin-top:14px}.local-ai-button{min-height:40px;border:1px solid #d0d5dd;border-radius:7px;padding:9px 14px;background:#fff;color:#344054;font-weight:700;font-size:13px;cursor:pointer}.local-ai-button.primary{border-color:#126553;background:#16745a;color:#fff}.local-ai-button:disabled{opacity:.48;cursor:not-allowed}.local-ai-button .icon{width:15px;height:15px;vertical-align:-3px;margin-right:5px}
.review-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.review-field{min-width:0}.review-field.wide{grid-column:1/-1}.review-field label{display:block;margin-bottom:6px;color:#344054;font-size:12px;font-weight:700}.review-field input{width:100%;height:42px;border:1px solid #d0d5dd;border-radius:7px;padding:9px 11px;background:#fff;color:#101828;font-size:14px}.review-field input:focus{outline:2px solid #a9d6c8;outline-offset:1px;border-color:#16745a}.review-field input.flagged{border-color:#eaaa08;background:#fffbeb}.review-field input:disabled{background:#f8fafc;color:#98a2b3}.warnings{margin-bottom:14px;border:1px solid #fde68a;border-radius:8px;background:#fffbeb;padding:10px 12px;color:#7a5a00;font-size:12px}.warnings:empty{display:none}.warnings ul{margin:0;padding-left:18px}.warnings li+li{margin-top:3px}.raw-details{margin-top:16px;border-top:1px solid #edf0f2;padding-top:14px}.raw-details summary{color:#475467;font-size:13px;font-weight:700;cursor:pointer}.raw-details pre{max-height:220px;margin:12px 0 0;padding:12px;overflow:auto;border-radius:7px;background:#f8fafc;color:#475467;font-size:12px;line-height:1.6;white-space:pre-wrap;word-break:break-word}
@media(max-width:980px){.local-ai-layout{grid-template-columns:1fr}.preview{height:240px}}@media(max-width:640px){.local-ai-header{align-items:flex-start;flex-direction:column}.local-ai-header h1{font-size:25px}.review-grid{grid-template-columns:1fr}.review-field.wide{grid-column:auto}.panel-actions{flex-direction:column}.local-ai-button{width:100%}}
</style>
@endpush

@section('content')
<div class="local-ai">
    <div class="local-ai-header">
        <div><h1>AI Invoice Capture</h1><p>Upload, extract and review invoice details with local processing.</p></div>
        <div class="local-ai-status ready" id="processStatus" role="status" aria-live="polite">Ready for a document</div>
    </div>

    <div class="local-ai-layout">
        <section class="local-ai-panel">
            <div class="local-ai-panel-head"><div><h2>Invoice document</h2><p>PDF, JPG, PNG or WEBP</p></div><span class="local-ai-limit">5 MB max</span></div>
            <div class="local-ai-body">
                <label class="dropzone" id="dropzone" for="invoiceFile">
                    <input id="invoiceFile" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp">
                    <span class="dropzone-icon"><svg class="icon"><use href="#icon-upload"></use></svg></span>
                    <strong>Drop an invoice here</strong>
                    <span>or choose a file from your device</span>
                    <small>Maximum 5 MB and 10 PDF pages</small>
                </label>
                <div class="preview" id="preview"><div class="preview-empty"><div><svg class="icon"><use href="#icon-file-text"></use></svg><br>Document preview</div></div></div>
                <div class="panel-actions">
                    <button type="button" class="local-ai-button primary" id="extractButton" disabled><svg class="icon"><use href="#icon-sparkles"></use></svg>Extract details</button>
                    <button type="button" class="local-ai-button" id="resetButton">New document</button>
                </div>
            </div>
        </section>

        <section class="local-ai-panel">
            <div class="local-ai-panel-head"><div><h2>Review extracted details</h2><p>Verify every field against the original document.</p></div></div>
            <div class="local-ai-body">
                <div class="warnings" id="warnings"></div>
                <form id="reviewForm">
                    <div class="review-grid" id="reviewFields"></div>
                    <div class="panel-actions">
                        <button type="submit" class="local-ai-button primary" id="saveButton" disabled>Save review draft</button>
                        <button type="button" class="local-ai-button" id="createBillButton" disabled>Continue to supplier bill</button>
                        <button type="button" class="local-ai-button" id="exportButton" disabled>Export JSON</button>
                    </div>
                </form>
                <details class="raw-details"><summary>Show extracted text</summary><pre id="rawText"></pre></details>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
'use strict';
const base = @json(url('/workspace/local-ai'));
const purchaseUrl = @json(route('purchases'));
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const keys = ['invoice_number','invoice_date','due_date','supplier_name','customer_name','subtotal','tax_amount','total_amount','currency'];
const labels = {invoice_number:'Invoice number',invoice_date:'Invoice date',due_date:'Due date',supplier_name:'Supplier name',customer_name:'Customer name',subtotal:'Subtotal',tax_amount:'Tax amount',total_amount:'Total amount',currency:'Currency'};
const $ = id => document.getElementById(id);
let file = null, extractionId = null, previewUrl = null, pollTimer = null, pollStart = 0, token = 0, canReview = false, canCreateBill = false, busy = false;

for (const key of keys) {
    const wrapper = document.createElement('div');
    wrapper.className = 'review-field' + (key === 'total_amount' ? ' wide' : '');
    const label = document.createElement('label');
    label.htmlFor = key;
    label.textContent = labels[key];
    const input = document.createElement('input');
    input.id = key;
    input.name = key;
    input.dir = 'auto';
    if (key.endsWith('_date')) input.type = 'date';
    else if (['subtotal','tax_amount','total_amount'].includes(key)) { input.type = 'number'; input.step = '0.0001'; input.min = '0'; }
    else if (key === 'currency') { input.maxLength = 3; input.pattern = '[A-Z]{3}'; input.addEventListener('input', () => input.value = input.value.toUpperCase()); }
    input.addEventListener('input', () => {
        if (canReview) {
            canCreateBill = false;
            setBusy(false);
            setStatus('Unsaved changes', 'ready');
        }
    });
    wrapper.append(label, input);
    $('reviewFields').append(wrapper);
}

function setStatus(text, type = '') {
    const el = $('processStatus');
    el.textContent = text;
    el.className = 'local-ai-status' + (type ? ' ' + type : '');
}

function setBusy(value) {
    busy = value;
    $('extractButton').disabled = value || !file;
    $('saveButton').disabled = value || !canReview;
    $('createBillButton').disabled = value || !canCreateBill;
    $('exportButton').disabled = value || !canReview;
}

async function api(path, options = {}) {
    const response = await fetch(base + path, { ...options, headers: {'Accept':'application/json','X-CSRF-TOKEN':csrf,...options.headers} });
    let data;
    try { data = await response.json(); } catch { throw new Error('HTTP ' + response.status); }
    if (!response.ok) {
        const message = data.errors ? Object.values(data.errors).flat().join(' · ') : data.message;
        throw new Error(message || 'HTTP ' + response.status);
    }
    return data;
}

function clearReview() {
    canReview = false;
    canCreateBill = false;
    keys.forEach(key => { $(key).value = ''; $(key).classList.remove('flagged'); });
    $('warnings').replaceChildren();
    $('rawText').textContent = '';
    setBusy(false);
}

function resetPage() {
    token++;
    clearTimeout(pollTimer);
    extractionId = null;
    file = null;
    $('invoiceFile').value = '';
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null;
    $('preview').innerHTML = '<div class="preview-empty"><div><svg class="icon"><use href="#icon-file-text"></use></svg><br>Document preview</div></div>';
    clearReview();
    $('extractButton').disabled = true;
    setStatus('Ready for a document', 'ready');
    history.replaceState(null, '', base);
}

function selectFile(selected) {
    if (!selected) return;
    resetPage();
    file = selected;
    if (file.size > 5 * 1024 * 1024) {
        file = null;
        setStatus('Maximum file size is 5 MB', 'error');
        return;
    }
    previewUrl = URL.createObjectURL(file);
    const preview = document.createElement(file.type === 'application/pdf' ? 'iframe' : 'img');
    preview.src = previewUrl;
    preview.title = file.name;
    preview.alt = file.name;
    $('preview').replaceChildren(preview);
    $('extractButton').disabled = false;
    setStatus('Document ready', 'ready');
}

async function poll(expected) {
    if (expected !== token) return;
    try {
        const row = await api('/extractions/' + extractionId);
        if (expected !== token) return;
        setStatus(row.status === 'failed' ? (row.error || 'Extraction failed') : row.status.replaceAll('_', ' '), row.status === 'failed' ? 'error' : row.status === 'processing' || row.status === 'queued' ? 'busy' : 'ready');
        if (['queued','processing'].includes(row.status)) {
            if (Date.now() - pollStart > 25 * 60 * 1000) { setBusy(false); setStatus('Polling stopped after 25 minutes', 'error'); return; }
            pollTimer = setTimeout(() => poll(expected), 6000);
            return;
        }
        setBusy(false);
        if (row.status === 'failed') return;
        const result = row.result || {};
        const data = row.reviewed_data || result.data || {};
        keys.forEach(key => { $(key).value = data[key] ?? ''; $(key).classList.toggle('flagged', (result.flagged_fields || []).includes(key)); });
        $('rawText').textContent = result.raw_text || '';
        const warnings = document.createElement('ul');
        for (const warning of result.warnings || []) { const item = document.createElement('li'); item.textContent = warning; warnings.append(item); }
        $('warnings').replaceChildren(warnings);
        canReview = true;
        canCreateBill = row.status === 'reviewed';
        setStatus(row.status === 'reviewed' ? 'Review draft saved' : 'Ready for review', 'ready');
        setBusy(false);
    } catch (error) {
        if (expected === token) { setBusy(false); setStatus(error.message, 'error'); }
    }
}

$('invoiceFile').addEventListener('change', event => selectFile(event.target.files[0]));
$('dropzone').addEventListener('dragover', event => { event.preventDefault(); if (!busy) $('dropzone').classList.add('drag'); });
$('dropzone').addEventListener('dragleave', () => $('dropzone').classList.remove('drag'));
$('dropzone').addEventListener('drop', event => { event.preventDefault(); $('dropzone').classList.remove('drag'); if (!busy) selectFile(event.dataTransfer.files[0]); });
$('resetButton').addEventListener('click', resetPage);

$('extractButton').addEventListener('click', async () => {
    if (!file) return;
    const expected = ++token;
    clearTimeout(pollTimer);
    clearReview();
    setBusy(true);
    setStatus('Uploading document', 'busy');
    const body = new FormData();
    body.append('invoice_file', file);
    try {
        const row = await api('/extractions', {method:'POST', body});
        if (expected !== token) return;
        extractionId = row.id;
        history.replaceState(null, '', base + '?extraction=' + extractionId);
        pollStart = Date.now();
        setStatus('Queued', 'busy');
        poll(expected);
    } catch (error) {
        if (expected === token) { setBusy(false); setStatus(error.message, 'error'); }
    }
});

$('reviewForm').addEventListener('submit', async event => {
    
    event.preventDefault();
    if (!extractionId || !canReview) return;
    const expected = token;
    setBusy(true);
    const values = Object.fromEntries(keys.map(key => [key, $(key).value.trim() || null]));
    try {
        await api('/extractions/' + extractionId + '/review', {method:'PUT', headers:{'Content-Type':'application/json'}, body:JSON.stringify(values)});
        if (expected === token) {
            canCreateBill = true;
            setStatus('Review draft saved', 'ready');
        }
    } catch (error) {
        if (expected === token) setStatus(error.message, 'error');
    } finally {
        if (expected === token) setBusy(false);
    }
});

$('createBillButton').addEventListener('click', () => {
    if (!extractionId || !canCreateBill) return;
    window.location.assign(purchaseUrl + '?extraction=' + encodeURIComponent(extractionId));
});

$('exportButton').addEventListener('click', () => {
    const values = Object.fromEntries(keys.map(key => [key, $(key).value.trim() || null]));
    const data = JSON.stringify({extraction_id:extractionId,reviewed_data:values,exported_at:new Date().toISOString()}, null, 2);
    const url = URL.createObjectURL(new Blob([data], {type:'application/json;charset=utf-8'}));
    const link = document.createElement('a');
    link.href = url;
    link.download = 'mizan-invoice-review-' + extractionId + '.json';
    document.body.append(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
});

window.addEventListener('beforeunload', () => { if (previewUrl) URL.revokeObjectURL(previewUrl); });
const resume = new URL(location.href).searchParams.get('extraction');
if (resume && /^\d+$/.test(resume)) { extractionId = Number(resume); pollStart = Date.now(); setBusy(true); poll(token); }
</script>
@endpush

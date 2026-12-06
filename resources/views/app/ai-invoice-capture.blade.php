@extends('layouts.dash')

@section('title', 'AI Invoice Capture')
@section('sub', 'Review supplier invoices before they enter your books')
@section('pageclass', 'aic-page')
@section('bare', '1')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/ai-invoice-capture.css') }}?v={{ filemtime(public_path('css/ai-invoice-capture.css')) }}">
@endpush

@section('content')
<div class="aic" id="aiCaptureApp" data-extract-url="{{ route('ai-invoice-capture.extract') }}">
    <section class="aic-intro">
        <div>
            <span class="aic-demo-pill"><span></span> Interactive concept demo</span>
            <div class="aic-eyebrow">SMART DOCUMENT WORKFLOW</div>
            <h2>From invoice to journal entry.</h2>
            <p>Upload a supplier invoice, review the extracted details, and approve it with the right level of control.</p>
        </div>
        <div class="aic-intro-side">
            <div class="aic-step"><b>01</b><span>Upload</span></div>
            <i></i><div class="aic-step"><b>02</b><span>Review</span></div>
            <i></i><div class="aic-step"><b>03</b><span>Approve</span></div>
            <i></i><div class="aic-step"><b>04</b><span>Post</span></div>
        </div>
    </section>

    <div class="aic-stats">
        <article><span class="aic-stat-icon"><svg class="icon" aria-hidden="true"><use href="#icon-file-text"></use></svg></span><div><small>Documents reviewed</small><strong id="statReviewed">0</strong></div></article>
        <article><span class="aic-stat-icon amber"><svg class="icon" aria-hidden="true"><use href="#icon-clock"></use></svg></span><div><small>Waiting for admin</small><strong id="statWaiting">0</strong></div></article>
        <article><span class="aic-stat-icon green"><svg class="icon" aria-hidden="true"><use href="#icon-circle-check"></use></svg></span><div><small>Posted to journal</small><strong id="statPosted">0</strong></div></article>
    </div>

    <div class="aic-workspace">
        <section class="aic-panel aic-upload-panel">
            <div class="aic-panel-head">
                <div><span class="aic-kicker">STEP 01</span><h3>Invoice document</h3><p>Upload a PDF or a clear image.</p></div>
                <span class="aic-file-limit">PDF · JPG · PNG · WEBP</span>
            </div>

            <label class="aic-dropzone" id="dropZone" for="invoiceFile">
                <input id="invoiceFile" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp">
                <span class="aic-upload-symbol"><svg class="icon" aria-hidden="true"><use href="#icon-upload"></use></svg></span>
                <strong>Drop your invoice here</strong>
                <span>or <u>browse files</u> from your device</span>
                <small>Maximum file size: 10 MB</small>
            </label>

            <div class="aic-file-meta" id="fileMeta" hidden>
                <span class="aic-file-icon" id="fileIcon">PDF</span>
                <div><strong id="fileName">invoice.pdf</strong><small id="fileSize">0 KB</small></div>
                <button type="button" class="aic-icon-btn" id="removeFile" aria-label="Remove file"><svg class="icon" aria-hidden="true"><use href="#icon-x"></use></svg></button>
            </div>

            <div class="aic-preview-wrap">
                <div class="aic-preview-head"><b>Document preview</b><span id="previewLabel">No document selected</span></div>
                <div class="aic-preview" id="previewArea">
                    <div class="aic-empty-preview"><span><svg class="icon" aria-hidden="true"><use href="#icon-scan"></use></svg></span><b>Your document will appear here</b><small>Upload a PDF or image to preview it before review.</small></div>
                </div>
            </div>

            <div class="aic-ai-note">
                <span><svg class="icon" aria-hidden="true"><use href="#icon-sparkles"></use></svg></span><div><b>AI invoice extraction</b><p>The uploaded document is sent to Gemini. Review every extracted value against the original before continuing.</p></div>
            </div>
            <button class="aic-btn aic-btn-primary aic-extract-btn" id="extractBtn" type="button" disabled><svg class="icon" aria-hidden="true"><use href="#icon-sparkles"></use></svg> Extract invoice details <svg class="icon" aria-hidden="true"><use href="#icon-chevron-right"></use></svg></button>
            <button class="aic-btn aic-btn-text" id="loadSampleBtn" type="button">Try with a sample invoice instead</button>
        </section>

        <section class="aic-panel aic-form-panel">
            <div class="aic-panel-head aic-form-title">
                <div><span class="aic-kicker">STEP 02</span><h3>Review extracted details</h3><p>Check every field and correct anything that needs attention.</p></div>
                <span class="aic-confidence" id="confidenceBadge">Waiting for document</span>
            </div>

            <div class="aic-review-banner" id="reviewBanner">
                <span><svg class="icon" aria-hidden="true"><use href="#icon-sparkles"></use></svg></span><div><b>Ready when you are</b><small>Upload a document, then extract its invoice details for review.</small></div>
            </div>

            <form id="invoiceReviewForm">
                <div class="aic-form-grid">
                    <label class="aic-field"><span>Supplier name <em>*</em></span><input name="supplier" id="supplier" placeholder="e.g. Amman Office Supplies" required></label>
                    <label class="aic-field"><span>Supplier invoice no. <em>*</em></span><input name="invoiceNo" id="invoiceNo" placeholder="e.g. INV-2026-0184" required></label>
                    <label class="aic-field"><span>Invoice date <em>*</em></span><input type="date" name="invoiceDate" id="invoiceDate" required></label>
                    <label class="aic-field"><span>Due date <em>*</em></span><input type="date" name="dueDate" id="dueDate" required></label>
                    <label class="aic-field"><span>Currency</span><select name="currency" id="currency"><option value="JOD">JOD — Jordanian Dinar</option><option value="USD">USD — US Dollar</option><option value="EUR">EUR — Euro</option></select></label>
                    <label class="aic-field"><span>Tax rate</span><select name="taxRate" id="taxRate"><option value="0">0%</option><option value="5">5%</option><option value="8">8%</option><option value="16" selected>16%</option></select></label>
                    <label class="aic-field"><span>Subtotal <em>*</em></span><div class="aic-input-money"><input type="number" name="subtotal" id="subtotal" min="0" step="0.001" placeholder="0.000" required><span id="subtotalCurrency">JOD</span></div></label>
                    <label class="aic-field"><span>Tax amount</span><div class="aic-input-money"><input type="number" name="taxAmount" id="taxAmount" min="0" step="0.001" placeholder="0.000"><span id="taxCurrency">JOD</span></div></label>
                    <label class="aic-field aic-full"><span>Description / notes</span><textarea name="description" id="description" rows="2" placeholder="What was purchased?"></textarea></label>
                </div>

                <div class="aic-total-box">
                    <div><span>Calculated invoice total</span><small>Subtotal + tax amount</small></div>
                    <strong><span id="totalCurrency">JOD</span> <b id="invoiceTotal">0.000</b></strong>
                </div>

                <div class="aic-validation" id="validationMessage" hidden></div>

                <label class="aic-check-row"><input type="checkbox" id="verifiedCheck"><span><b>I reviewed the source document and confirm these details are correct.</b><small>Required before submitting this invoice for approval.</small></span></label>
                <button class="aic-btn aic-btn-primary aic-submit-btn" id="submitInvoice" type="submit" disabled>Confirm details & continue <svg class="icon" aria-hidden="true"><use href="#icon-chevron-right"></use></svg></button>
            </form>
        </section>
    </div>

    <section class="aic-approval-card">
        <div class="aic-approval-copy">
            <span class="aic-kicker">CONTROL & APPROVAL</span>
            <h3>Approval based on invoice value</h3>
            <p>Invoices above <b>JOD 5,000</b> require an additional approval from the company admin before a journal entry is generated.</p>
        </div>
        <div class="aic-approval-flow">
            <div><span class="aic-flow-icon"><svg class="icon" aria-hidden="true"><use href="#icon-user"></use></svg></span><b>Accountant</b><small>Reviews & verifies</small></div>
            <svg class="aic-flow-arrow icon" aria-hidden="true"><use href="#icon-chevron-right"></use></svg>
            <div><span class="aic-flow-icon"><svg class="icon" aria-hidden="true"><use href="#icon-building"></use></svg></span><b>Company admin</b><small>Only when total is over 5,000</small></div>
            <svg class="aic-flow-arrow icon" aria-hidden="true"><use href="#icon-chevron-right"></use></svg>
            <div><span class="aic-flow-icon done"><svg class="icon" aria-hidden="true"><use href="#icon-circle-check"></use></svg></span><b>Journal entry</b><small>Number generated after approval</small></div>
        </div>
        <div class="aic-threshold"><span>Approval threshold</span><strong>JOD 5,000</strong><small>Exactly JOD 5,000 does not trigger admin approval.</small></div>
    </section>

    <section class="aic-queue-section">
        <div class="aic-queue-heading">
            <div><span class="aic-kicker">STEP 03 & 04</span><h3>Approval & posting queue</h3><p>Track submitted invoices and complete the next action.</p></div>
            <div class="aic-role-switch"><label for="demoRole">Preview role</label><select id="demoRole"><option value="accountant">Accountant</option><option value="admin">Company admin</option></select></div>
        </div>
        <div class="aic-role-hint" id="roleHint">You are viewing the accountant workspace. Invoices above JOD 5,000 will wait for admin approval.</div>
        <div class="aic-queue" id="approvalQueue">
            <div class="aic-queue-empty"><span><svg class="icon" aria-hidden="true"><use href="#icon-folder-open"></use></svg></span><b>No invoices in the queue yet</b><small>Submit a reviewed invoice to see its approval path here.</small></div>
        </div>
    </section>

    <div class="aic-toast" id="toast" role="status" aria-live="polite"></div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/ai-invoice-capture.js') }}?v={{ filemtime(public_path('js/ai-invoice-capture.js')) }}" defer></script>
@endpush
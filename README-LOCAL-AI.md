# Mizan local AI addon / إضافة استخراج الفواتير المحلية

## Scope and verification
This is source code for an independent Laravel addon, not a modified copy of the entire GitHub repository. Only the existing InvoiceExtractionController and repository listing were available during preparation. The addon has NOT been executed, linted, installed or integration-tested in your project. Back up your development project before installation. No actual invoice or accounting entry is created by this addon. Existing Gemini routes and configuration remain unchanged until their callers can be reviewed; the new page uses only this local service. To fully remove Gemini, separately inspect InvoiceExtractionService, configuration and existing UI callers, remove their Gemini calls and revoke/remove keys.

هذه حزمة مصدر جاهزة للتجربة والتكييف، وليست نسخة كاملة مختبرة من المشروع. تحفظ البيانات في جدول مستقل وتتيح المراجعة والتصدير. لا تنشئ Invoice ولا تعتمد فاتورة ولا ترحل قيداً. ترقيم القيود غير القابل للتعديل ورسائل التأخير ومراجعة صلاحيات التقارير ليست ضمن هذه الحزمة.

## Install addon files
1. Download mizan_local_ai_installer.txt and rename it to install_local_ai.py.
2. Place it in the Laravel project root (same directory as artisan).
3. Run: python install_local_ai.py
The installer checks all target paths first and stops if any exists. It never intentionally replaces an existing file. Inspect generated files before continuing. It does not edit routes/web.php or .env automatically.
4. Append this exact line to routes/web.php, outside any other route group:

require __DIR__.'/local_ai.php';

5. Confirm the app uses the standard authenticated Laravel web session. The new controller expects users.company_id and uses optional is_active. Every extraction is scoped to both company and creator. It does not invent a project-specific role policy; add the project's accountant middleware if access should be accountant-only. If your app uses custom guards, review the auth middleware first.

## Laravel environment
Set the following in .env (never commit .env):

QUEUE_CONNECTION=database
LOCAL_AI_URL=http://127.0.0.1:8001
DB_QUEUE_RETRY_AFTER=480

Open config/queue.php. In the database queue connection verify:
'retry_after' => (int) env('DB_QUEUE_RETRY_AFTER', 480),

The retry_after setting must exceed the job timeout (420 seconds). The HTTP request timeout is 390 seconds; the model HTTP timeout is 300 seconds. OCR plus inference can still exceed these limits on weak CPUs; measure and adjust all three together. A hard job timeout is marked failed rather than retried. Other transient failures retry up to three attempts. One local-ai worker is recommended.

Run:
php artisan config:clear
php artisan migrate
php artisan route:list --path=workspace/local-ai

Laravel needs jobs and failed_jobs tables. Many Laravel 12 installations already include them. Only if the jobs migration is absent, run php artisan make:queue-table and then php artisan migrate. Check the failed_jobs migration likewise; php artisan make:queue-failed-table can create it if missing.

Start the application as usual, and in a separate terminal run:
php artisan queue:work database --queue=local-ai --timeout=420 --tries=3 --sleep=2

Use a persistent worker environment with PHP process control (pcntl) for enforced job timeouts, typically Linux or WSL2. Native Windows PHP may not enforce worker timeouts correctly; prefer WSL2 for Laravel worker and Python together. If services run in separate containers/WSL/network namespaces, localhost points to different machines: configure LOCAL_AI_URL and the Ollama endpoint accordingly. Never expose the Python extraction port publicly; this development service intentionally binds to loopback and has no public authentication.

## Python service
Use Python 3.10 on a platform with PaddlePaddle 2.6.2 wheels (Linux/WSL2 x86_64 is the recommended starting point). These are pinned baseline versions, not a claim of the latest releases. Installation compatibility has not been verified on your hardware. Upgrade dependencies only after reviewing PaddleOCR API changes and running tests.

Linux/WSL2:
cd local-ai
python3.10 -m venv .venv
source .venv/bin/activate
python -m pip install --upgrade pip
pip install -r requirements.txt

Install Ollama from its official distribution, start it, and run in another terminal:
ollama pull qwen2.5:3b

Start Python from the local-ai directory, with its virtual environment active:
uvicorn app:app --host 127.0.0.1 --port 8001 --workers 1

First start downloads PaddleOCR's Arabic and English models. Wait until startup completes. Downloads require internet; subsequent document processing is local. Python health check: http://127.0.0.1:8001/health. It confirms OCR startup, not full model readiness. Ollama must also be running with the selected model downloaded.

To try 7B, first pull qwen2.5:7b, then on Linux/WSL set OLLAMA_MODEL=qwen2.5:7b before starting uvicorn. RAM is still unknown; 3B is a provisional baseline, not a measured speed/accuracy recommendation.

## Open the page
Log in with a company-scoped user, then open:
http://127.0.0.1:8000/workspace/local-ai

The standalone page has Arabic/English labels, responsive layout, image/PDF preview, drag-and-drop upload, queued/processing states, review fields, warning highlights, saved review drafts and JSON export. It has no external font/CDN dependency. Diagnostic warnings from Python are currently in English. It does not replace the existing dashboard or its navigation. Add a navigation link to /workspace/local-ai manually in your existing layout after reviewing that layout.

Drafts are stored in the Laravel database. The URL retains ?extraction=ID so the creator can reopen the extraction after a refresh. Original files remain on Laravel's private local storage disk. No automatic deletion policy is included. JSON export contains reviewed field values, not original files or the full extracted text.

## Extraction behavior
- Digital PDFs: pdfplumber text extraction, page by page.
- Sparse/unreadable text or scanned pages: pypdfium2 rendering followed by PaddleOCR Arabic and English passes.
- Arabic/English OCR passes are sent to Qwen together with instructions to avoid double counting. This increases OCR work; mixed-language accuracy and latency must be measured. Dense but scrambled PDF text may still need manual review because the fallback heuristic is limited.
- Ollama Qwen structures fields into JSON. Missing and invalid values are highlighted. No fabricated confidence score is used.
- Total arithmetic and date ordering are checked. A matching sum is not proof of a correct extraction. Currency validation checks code format, not a complete ISO registry. Credit notes, negative totals, line items, discounts, shipping and multi-invoice documents require separate handling.
- Limits: 5 MB, 10 PDF pages, 24,000 extracted characters and 20 million source-image pixels. Split larger documents into individual invoices. Only one extraction runs at a time.
- Job processing updates a single extraction record; retries do not create accounting records. This is not a guarantee of exactly-once inference under worker crashes.

## Manual verification before using real data
1. Upload a small English digital PDF with known values. Confirm fields and raw text.
2. Upload an Arabic scanned invoice and then a mixed-language invoice; compare every amount, name and date to the original.
3. Stop Ollama and confirm failure/retry handling; stop/start the queue worker to confirm queued status.
4. Refresh the page during processing; confirm the query-string ID resumes status polling.
5. Save edited values, reload, and confirm reviewed values persist. Export JSON and inspect it.
6. Log in as another user/company and verify that the extraction URL returns 404.
7. Test invalid dates, negative amounts, files above 5 MB, password-protected PDFs and missing totals.
8. Run php artisan test to check existing application behavior. Tests were not run when preparing this file.

## Next integration work
Read existing InvoiceExtractionService, WorkspaceController save/approve methods, Invoice fields, migrations and the existing Blade/React UI before wiring reviewed_data into accounting drafts. Use existing invoice validation, authorization and transaction logic. Do not directly create journal entries from model output. For final repository-wide delivery, merge this addon with the actual application source and run the complete test suite.

## Cost and licensing
No per-invoice AI API fees. Hardware, electricity and any hosting are your responsibility. pdfplumber uses MIT; PaddleOCR/PaddlePaddle and selected Qwen2.5 3B/7B releases have public licenses that should be verified with their exact distributions. Review transitive dependency/model licenses when distributing software. This bundle avoids PyMuPDF. No Gemini or Veryfi code is called by these new routes.

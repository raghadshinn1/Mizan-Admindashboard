<dialog class="workspace-modal" id="invoiceVoidModal" aria-labelledby="invoiceVoidTitle">
    <div class="workspace-modal__surface">
        <header class="workspace-modal__header">
            <div><h2 id="invoiceVoidTitle">Void invoice</h2><p>A reversing journal entry will be posted. This action cannot be undone.</p></div>
            <button class="workspace-modal__close" type="button" data-modal-close aria-label="Close dialog">×</button>
        </header>
        <form class="form create-form" id="invoiceVoidForm" method="POST">
            @csrf
            <label class="full">Reason for voiding <small>At least 10 characters</small><textarea name="reason" minlength="10" maxlength="255" required></textarea></label>
            <div class="full"><button class="btn" type="submit">Post reversal and void</button></div>
        </form>
    </div>
</dialog>

@push('scripts')
<script src="{{ asset('js/invoice-void.js') }}?v={{ filemtime(public_path('js/invoice-void.js')) }}" defer></script>
@endpush
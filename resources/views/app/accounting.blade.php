@extends('layouts.dash')

@section('title', 'Journal & Accounts')
@section('sub', 'Post balanced entries and review the chart of accounts')

@section('content')
@if (session('status'))
    <p class="flash-success" role="status">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <p class="flash-error" role="alert">{{ $errors->first() }}</p>
@endif

@if (auth()->user()->role !== 'viewer')
<dialog class="workspace-modal" id="journalCreateModal" aria-labelledby="journalCreateTitle" @if ($errors->any()) data-modal-autoshow @endif>
    <div class="workspace-modal__surface">
    <header class="workspace-modal__header">
        <div><h2 id="journalCreateTitle">Create journal entry</h2><p>Debits and credits must balance before posting.</p></div>
        <button class="workspace-modal__close" type="button" data-modal-close aria-label="Close dialog">×</button>
    </header>
    <form class="create-form" method="POST" action="{{ route('journal.store') }}">
        @csrf
        <div class="form journal-header">
            <label>Entry date<input type="date" name="entry_date" value="{{ old('entry_date', now()->toDateString()) }}" required></label>
            <label>Description<input name="memo" maxlength="255" required></label>
        </div>
        <div class="journal-lines" id="journalLines">
            @for ($i = 0; $i < 2; $i++)
                <div class="journal-form-line">
                    <label>Account<select name="lines[{{ $i }}][account_id]" required>
                        <option value="">Select account</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}">{{ $account->code }} · {{ $account->name }}</option>
                        @endforeach
                    </select></label>
                    <label>Debit<input type="number" name="lines[{{ $i }}][debit]" min="0" step="0.001" value="0" required></label>
                    <label>Credit<input type="number" name="lines[{{ $i }}][credit]" min="0" step="0.001" value="0" required></label>
                    <label>Description<input name="lines[{{ $i }}][description]" maxlength="255"></label>
                </div>
            @endfor
        </div>
        <div class="row-actions">
            <button type="button" class="btn ghost" id="addJournalLine">+ Add line</button>
            <button type="submit" class="btn">Validate and post</button>
        </div>
        <template id="journalLineTemplate">
            <div class="journal-form-line">
                <label>Account<select data-name="lines[__INDEX__][account_id]" required>
                    <option value="">Select account</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}">{{ $account->code }} · {{ $account->name }}</option>
                    @endforeach
                </select></label>
                <label>Debit<input type="number" data-name="lines[__INDEX__][debit]" min="0" step="0.001" value="0" required></label>
                <label>Credit<input type="number" data-name="lines[__INDEX__][credit]" min="0" step="0.001" value="0" required></label>
                <label>Description<input data-name="lines[__INDEX__][description]" maxlength="255"></label>
            </div>
        </template>
    </form>
    </div>
</dialog>
@endif

<div class="accounting-toolbar">
    @if (auth()->user()->role !== 'viewer')
        <button class="btn" type="button" data-modal-open="journalCreateModal" aria-haspopup="dialog" aria-controls="journalCreateModal">+ Manual journal entry</button>
    @endif
    <div class="tabs" data-tabs>
        <button class="on" type="button" data-t="je">Journal</button>
        <button type="button" data-t="coa">Chart of accounts</button>
    </div>
</div>

<div class="pane on" data-p="je">
    <x-card title="Journal entries">
        <div class="tools"><input type="search" placeholder="Search journal entries" aria-label="Search journal entries" data-table-search></div>
        <div class="tbl">
            <table>
                <thead><tr><th>Entry</th><th>Date</th><th>Description</th><th class="r">Debit ({{ $currency }})</th><th class="r">Credit ({{ $currency }})</th><th>Status</th></tr></thead>
                <tbody data-filter-rows>
                @forelse ($entries as $entry)
                    @php
                        $debit = $entry->lines->sum('debit');
                        $credit = $entry->lines->sum('credit');
                    @endphp
                    <tr data-status="{{ $entry->status }}">
                        <td>{{ $entry->entry_number ?? 'Draft' }}</td>
                        <td>{{ $entry->entry_date->format('d M Y') }}</td>
                        <td>{{ $entry->memo }}</td>
                        <td class="r">{{ number_format((float) $debit, 3) }}</td>
                        <td class="r">{{ number_format((float) $credit, 3) }}</td>
                        <td><span class="badge {{ $entry->status === 'posted' ? 'ok' : 'warn' }}">{{ ucfirst($entry->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-message">No journal entries yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="note">Manual entries are validated as balanced and posted with a sequential number. Posted entries are not edited or deleted.</p>
    </x-card>
</div>

<div class="pane" data-p="coa">
    <x-card title="Chart of accounts">
        <div class="tbl">
            <table>
                <thead><tr><th>Code</th><th>Account</th><th>Type</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($accounts as $account)
                    <tr><td>{{ $account->code }}</td><td>{{ $account->name }}</td><td>{{ ucfirst($account->type) }}</td><td><span class="badge ok">Active</span></td></tr>
                @empty
                    <tr><td colspan="4" class="empty-message">No accounts are configured.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</div>

@push('scripts')
<script>
    (() => {
        const lines = document.getElementById('journalLines');
        const template = document.getElementById('journalLineTemplate');
        const addButton = document.getElementById('addJournalLine');
        if (!lines || !template || !addButton) return;
        addButton.addEventListener('click', () => {
            const index = lines.querySelectorAll('.journal-form-line').length;
            const fragment = template.content.cloneNode(true);
            fragment.querySelectorAll('[data-name]').forEach(field => {
                field.name = field.dataset.name.replace('__INDEX__', index);
                field.removeAttribute('data-name');
            });
            lines.appendChild(fragment);
        });
    })();
</script>
@endpush
@endsection

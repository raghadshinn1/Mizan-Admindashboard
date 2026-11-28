@props(['heads', 'rows', 'right' => []])
@php
    $map = [
        'Paid' => 'ok', 'Approved' => 'ok', 'Posted' => 'ok', 'Active' => 'ok', 'Filed' => 'ok',
        'Reconciled' => 'ok', 'Attached' => 'ok',
        'Pending' => 'warn', 'Partial' => 'warn', 'Draft' => 'warn', 'Open' => 'warn',
        'Overdue' => 'bad', 'Voided' => 'bad', 'Needs Admin' => 'bad', 'Missing' => 'bad', 'Duplicate?' => 'bad',
        'Not required' => 'mute',
    ];
@endphp
<div class="tbl">
    <table>
        <thead>
            <tr>@foreach ($heads as $i => $h)<th @class(['r' => in_array($i, $right)])>{{ $h }}</th>@endforeach</tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    @foreach ($row as $i => $cell)
                        <td @class(['r' => in_array($i, $right)])>
                            @if (isset($map[$cell]))<span class="badge {{ $map[$cell] }}">{{ $cell }}</span>@else{{ $cell }}@endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
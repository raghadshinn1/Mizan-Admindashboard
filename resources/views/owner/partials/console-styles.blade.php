@push('head')
<style>
.owner-stats{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:12px;margin-bottom:24px}
.owner-stats article{display:grid;align-content:space-between;gap:14px;min-width:0;min-height:112px;padding:17px;border:1px solid var(--workspace-line,var(--line));border-radius:10px;background:var(--workspace-panel,var(--card))}
.owner-stats article span{color:var(--workspace-muted,var(--mut));font-size:12px}
.owner-stats article strong{color:var(--workspace-accent,var(--plum));font-size:28px;line-height:1;font-weight:700;font-variant-numeric:tabular-nums}
.owner-stats article a,.owner-card-link{width:max-content;color:var(--workspace-accent,#79d9ae);font-size:12px;font-weight:650}
.owner-overview-grid{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr);gap:16px}
.owner-section-head{display:flex;align-items:center;justify-content:space-between;gap:16px;margin:0 0 16px}
.owner-section-head h2{font-size:18px}
.owner-section-head p,.owner-admin-row small{margin-top:5px;color:var(--workspace-muted,var(--mut));font-size:13px}
.owner-toolbar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px}
.owner-toolbar input,.owner-toolbar select{min-width:190px;min-height:40px;padding:9px 12px;border:1px solid var(--workspace-line,var(--line));border-radius:8px;background:var(--workspace-panel,var(--card));color:var(--workspace-text,var(--plum));font:inherit}
.owner-toolbar input{flex:1}
.owner-pagination{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-top:16px;color:var(--workspace-muted,var(--mut));font-size:12px}
.owner-pagination div{display:flex;gap:8px}
.owner-pagination a{padding:7px 10px;border:1px solid var(--workspace-line,var(--line));border-radius:7px;color:var(--workspace-text,var(--plum))}
.owner-note{margin-top:14px;color:var(--workspace-muted,var(--mut));font-size:12px}
.owner-settings{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 24px}
.owner-settings div{display:flex;justify-content:space-between;gap:16px;padding:13px 0;border-bottom:1px solid var(--workspace-line,var(--line))}
.owner-settings dt{color:var(--workspace-muted,var(--mut))}
.owner-settings dd{font-weight:650;text-align:right;overflow-wrap:anywhere}
.owner-empty-state{display:flex;align-items:flex-start;gap:16px;padding:18px 4px}
.owner-empty-state>.icon{width:28px;height:28px;color:var(--workspace-accent,#79d9ae)}
.owner-empty-state h2{font-size:18px;margin-bottom:6px}
.owner-empty-state p{max-width:620px;color:var(--workspace-muted,var(--mut))}
.owner-device{display:block;max-width:240px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.owner-admin-row{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:8px 0}
.owner-admin-row+.owner-admin-row{border-top:1px solid var(--workspace-line,var(--line))}
.owner-admin-row>span{display:grid;gap:3px;min-width:0}
.owner-admin-row form{flex:none}
.btn-small{padding:7px 10px;font-size:12px}
.btn-secondary{background:var(--workspace-panel-2,var(--card));color:var(--workspace-text,var(--plum));border:1px solid var(--workspace-line,var(--line))}
@media(max-width:1100px){.owner-stats{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:1000px){.owner-overview-grid{grid-template-columns:1fr}}
@media(max-width:720px){.owner-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.owner-stats article{min-height:100px;padding:14px}.owner-section-head{align-items:flex-start;flex-direction:column}.owner-admin-row{align-items:flex-start;flex-direction:column}.owner-admin-row form,.owner-admin-row button{width:100%}.owner-settings{grid-template-columns:1fr}.owner-toolbar input,.owner-toolbar select{width:100%}}
</style>
@endpush
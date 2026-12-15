<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',system-ui,sans-serif;background:#f1f5f9;display:flex;min-height:100vh}
.sidebar{width:240px;min-width:240px;background:#0a0f1e;display:flex;flex-direction:column;padding:24px 16px;position:sticky;top:0;height:100vh;overflow-y:auto;border-right:1px solid rgba(255,255,255,.05)}
.sb-logo{display:flex;align-items:center;gap:10px;margin-bottom:28px;padding:0 8px}
.sb-logo-icon{width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#dc2626,#9333ea);display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0}
.sb-logo-text h2{font-size:16px;font-weight:800;color:#fff;line-height:1}
.sb-logo-text p{font-size:10px;color:#475569;margin-top:2px}
.sb-profile{display:flex;align-items:center;gap:10px;background:rgba(255,255,255,.05);border-radius:12px;padding:12px;margin-bottom:24px;border:1px solid rgba(255,255,255,.08)}
.sb-av{width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,#dc2626,#9333ea);color:#fff;font-weight:800;font-size:15px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.sb-profile-info h4{font-size:13px;font-weight:700;color:#f1f5f9;line-height:1;margin-bottom:3px}
.sb-profile-info span{font-size:10px;color:#64748b}
.sb-section{font-size:10px;font-weight:700;color:#334155;text-transform:uppercase;letter-spacing:.1em;padding:0 8px;margin:16px 0 6px}
.sb-nav{display:flex;flex-direction:column;gap:2px}
.sb-nav a{display:flex;align-items:center;gap:10px;padding:10px 12px;color:#64748b;text-decoration:none;border-radius:9px;font-size:13px;font-weight:500;transition:all .15s}
.sb-nav a:hover{background:rgba(255,255,255,.06);color:#e2e8f0}
.sb-nav a.on{background:linear-gradient(135deg,rgba(220,38,38,.25),rgba(147,51,234,.25));color:#fff;border:1px solid rgba(220,38,38,.3)}
.sb-nav a .ic{font-size:15px;width:20px;text-align:center;flex-shrink:0}
.sb-nav a .nb{margin-left:auto;background:#ef4444;color:#fff;font-size:9px;font-weight:800;padding:2px 6px;border-radius:99px;min-width:18px;text-align:center}
.sb-nav a .nb.warn{background:#d97706}
.sb-divider{height:1px;background:rgba(255,255,255,.06);margin:12px 0}
.sb-bottom{margin-top:auto}
.sb-bottom a{display:flex;align-items:center;gap:10px;padding:10px 12px;color:#475569;text-decoration:none;border-radius:9px;font-size:13px;transition:all .15s}
.sb-bottom a:hover{background:rgba(255,255,255,.06);color:#e2e8f0}
.main{flex:1;background:#f1f5f9;overflow-y:auto;min-width:0;display:flex;flex-direction:column}
.topbar{background:#fff;padding:16px 28px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #e2e8f0;position:sticky;top:0;z-index:10;flex-shrink:0}
.topbar-left h1{font-size:18px;font-weight:800;color:#0f172a;margin-bottom:2px}
.topbar-left p{font-size:12px;color:#64748b}
.topbar-right{display:flex;align-items:center;gap:10px}
.tb-badge{display:flex;align-items:center;gap:5px;padding:7px 12px;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;font-size:11px;font-weight:700;color:#dc2626;text-decoration:none}
.tb-badge.warn{background:#fffbeb;border-color:#fde68a;color:#d97706}
.tb-av{width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#dc2626,#9333ea);color:#fff;font-weight:800;font-size:14px;display:flex;align-items:center;justify-content:center}
.content{padding:24px 28px;flex:1}
.flash{padding:12px 16px;border-radius:10px;margin-bottom:20px;font-size:14px;font-weight:500;display:flex;align-items:center;gap:8px}
.flash.success{background:#d1fae5;border:1px solid #6ee7b7;color:#065f46}
.flash.error{background:#fee2e2;border:1px solid #fca5a5;color:#991b1b}
.flash.warning{background:#fffbeb;border:1px solid #fde68a;color:#92400e}
.page-header{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:20px}
.page-header h2{font-size:20px;font-weight:800;color:#0f172a;margin-bottom:3px}
.page-header p{font-size:13px;color:#64748b}
.mini-stats{display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap}
.ms{background:#fff;border-radius:10px;padding:14px 20px;box-shadow:0 1px 6px rgba(0,0,0,.06);text-align:center;min-width:90px}
.ms strong{display:block;font-size:24px;font-weight:800;color:#0f172a;line-height:1;margin-bottom:3px}
.ms span{font-size:11px;color:#64748b;font-weight:500}
.ms.pending strong{color:#d97706}
.ms.approved strong{color:#16a34a}
.ms.rejected strong{color:#dc2626}
.filter-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;flex-wrap:wrap}
.search-form{display:flex;align-items:center;gap:8px}
.search-form input{padding:9px 14px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:13px;color:#0f172a;outline:none;background:#fff;width:260px;transition:border-color .15s}
.search-form input:focus{border-color:#2563eb}
.search-form button{padding:9px 14px;background:#2563eb;color:#fff;border:none;border-radius:8px;cursor:pointer;font-size:14px}
.clear-btn{padding:9px 12px;background:#f1f5f9;color:#64748b;border:none;border-radius:8px;cursor:pointer;font-size:13px;text-decoration:none;font-weight:600}
.filter-tabs{display:flex;gap:6px;flex-wrap:wrap}
.ftab{padding:7px 16px;border-radius:99px;border:1.5px solid #e2e8f0;background:#fff;color:#64748b;font-size:12px;font-weight:600;text-decoration:none;transition:all .15s;white-space:nowrap}
.ftab:hover{border-color:#2563eb;color:#2563eb}
.ftab.on{background:#2563eb;border-color:#2563eb;color:#fff}
.table-card{background:#fff;border-radius:14px;box-shadow:0 1px 6px rgba(0,0,0,.06);overflow:hidden}
.table-card table{width:100%;border-collapse:collapse}
.table-card thead th{background:#f8fafc;padding:12px 16px;text-align:left;font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.05em;border-bottom:1px solid #f1f5f9;white-space:nowrap}
.table-card tbody td{padding:13px 16px;border-bottom:1px solid #f8fafc;font-size:13px;color:#374151;vertical-align:middle}
.table-card tbody tr:last-child td{border-bottom:none}
.table-card tbody tr:hover{background:#f8faff}
.num{color:#94a3b8;font-size:12px;font-weight:600;width:32px}
.cell-main{font-weight:600;color:#0f172a;margin-bottom:2px}
.cell-sub{font-size:11px;color:#64748b}
.date-cell{font-size:12px;color:#64748b;white-space:nowrap}
.app-cnt{background:#eff6ff;color:#2563eb;font-size:11px;font-weight:700;padding:3px 9px;border-radius:99px}
.status-pill{display:inline-flex;align-items:center;padding:4px 10px;border-radius:99px;font-size:11px;font-weight:700;white-space:nowrap}
.status-pill.pending{background:#fffbeb;color:#d97706;border:1px solid #fde68a}
.status-pill.approved{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
.status-pill.rejected{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
.status-pill.active{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
.status-pill.inactive{background:#f1f5f9;color:#64748b;border:1px solid #e2e8f0}
.chip{display:inline-flex;align-items:center;font-size:10px;font-weight:700;padding:3px 9px;border-radius:6px}
.chip.intern{background:#eff6ff;color:#2563eb}
.chip.full{background:#f0fdf4;color:#16a34a}
.chip.part{background:#fffbeb;color:#d97706}
.chip.other{background:#f5f3ff;color:#7c3aed}
.role-pill{display:inline-flex;align-items:center;font-size:10px;font-weight:700;padding:3px 9px;border-radius:99px;text-transform:capitalize}
.role-pill.student{background:#eff6ff;color:#2563eb}
.role-pill.company{background:#f0fdf4;color:#16a34a}
.role-pill.admin{background:#fef2f2;color:#dc2626}
.action-btns{display:flex;gap:5px;align-items:center}
.btn-ok{padding:5px 12px;background:#f0fdf4;color:#16a34a;border:1.5px solid #bbf7d0;border-radius:7px;font-size:12px;font-weight:700;cursor:pointer;text-decoration:none;transition:all .15s;white-space:nowrap}
.btn-ok:hover{background:#16a34a;color:#fff;border-color:#16a34a}
.btn-no{padding:5px 12px;background:#fef2f2;color:#dc2626;border:1.5px solid #fecaca;border-radius:7px;font-size:12px;font-weight:700;cursor:pointer;text-decoration:none;transition:all .15s;white-space:nowrap}
.btn-no:hover{background:#dc2626;color:#fff;border-color:#dc2626}
.btn-view{padding:5px 10px;background:#f1f5f9;color:#64748b;border:1.5px solid #e2e8f0;border-radius:7px;font-size:12px;cursor:pointer;transition:all .15s}
.btn-view:hover{background:#e2e8f0;color:#0f172a}
.btn-blue{padding:5px 12px;background:#eff6ff;color:#2563eb;border:1.5px solid #bfdbfe;border-radius:7px;font-size:12px;font-weight:700;cursor:pointer;text-decoration:none;transition:all .15s}
.btn-blue:hover{background:#2563eb;color:#fff;border-color:#2563eb}
.user-cell{display:flex;align-items:center;gap:10px}
.user-av{width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0}
.user-av.student{background:#eff6ff;color:#2563eb}
.user-av.company{background:#f0fdf4;color:#16a34a}
.user-av.admin{background:#fef2f2;color:#dc2626}
.user-av.default{background:#f1f5f9;color:#64748b}
.empty{text-align:center;padding:48px 20px;color:#94a3b8}
.empty .ei{font-size:48px;margin-bottom:12px}
.empty p{font-size:14px}
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.6);z-index:999;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(2px)}
.modal-overlay.open{display:flex}
.modal-box{background:#fff;border-radius:16px;box-shadow:0 24px 64px rgba(0,0,0,.18);width:100%;max-width:600px;padding:28px;position:relative;animation:slideUp .2s ease;max-height:90vh;overflow-y:auto}
@keyframes slideUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
.modal-close{position:absolute;top:14px;right:14px;background:#f1f5f9;border:none;border-radius:50%;width:30px;height:30px;font-size:14px;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#64748b;transition:all .15s}
.modal-close:hover{background:#e2e8f0;color:#0f172a}
.profile-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:16px}
.profile-field{background:#f8fafc;border-radius:8px;padding:12px}
.profile-field label{display:block;font-size:10px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;margin-bottom:4px}
.profile-field span{font-size:13px;color:#0f172a;font-weight:500}
.profile-header{display:flex;align-items:center;gap:14px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #f1f5f9}
.profile-av-lg{width:56px;height:56px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:22px;flex-shrink:0}
.profile-av-lg.student{background:linear-gradient(135deg,#eff6ff,#dbeafe);color:#2563eb}
.profile-av-lg.company{background:linear-gradient(135deg,#f0fdf4,#bbf7d0);color:#16a34a}
.skills-wrap{display:flex;flex-wrap:wrap;gap:6px;margin-top:4px}
.skill-tag{background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;border-radius:99px;padding:3px 10px;font-size:11px;font-weight:600}
.cv-link{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:#2563eb;color:#fff;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;margin-top:12px;transition:opacity .15s}
.cv-link:hover{opacity:.88}
</style>

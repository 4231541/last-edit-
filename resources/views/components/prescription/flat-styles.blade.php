<style>
    :root {
        --primary: #2A7F62;
        --accent: #3DBF8F;
        --light-bg: #EAF7F2;
        --border-green: #B7E4D4;
        --dark-text: #1E293B;
        --gray-text: #64748B;
        --zebra: #F8FAFC;
        --vital-border: #E2E8F0;
    }

    .rx-flat-page {
        font-family: 'Inter', 'Cairo', sans-serif;
        background: #fff;
        color: var(--dark-text);
        line-height: 1.55;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    /* ── Flat header (matches reference image) ── */
    .rxf-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 20px;
        padding: 22px 28px 14px;
        background: #fff;
    }

    .rxf-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        flex: 1;
        min-width: 0;
    }

    .rxf-logos {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }

    .rxf-logo-platform {
        width: 42px;
        height: 42px;
        border-radius: 8px;
        object-fit: contain;
        background: #fff;
        border: 1.5px solid var(--primary);
        padding: 2px;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        flex-shrink: 0;
    }

    .rxf-logo-tenant {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        object-fit: contain;
        background: #fff;
        padding: 3px;
        box-shadow: 0 2px 8px rgba(0,0,0,.06);
        border: 1px solid var(--border-green);
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        flex-shrink: 0;
    }

    .rxf-rx-badge {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        background: linear-gradient(135deg, var(--primary), var(--accent));
        color: #fff;
        font-size: 20px;
        font-weight: 900;
        font-style: italic;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        letter-spacing: -1px;
    }

    .rxf-clinic-name {
        font-size: 18px;
        font-weight: 800;
        color: var(--primary);
        line-height: 1.25;
    }

    .rxf-clinic-sub {
        font-size: 9px;
        color: var(--gray-text);
        font-weight: 500;
        margin-top: 2px;
        letter-spacing: .02em;
    }

    .rxf-doctor {
        text-align: end;
        flex-shrink: 0;
        max-width: 42%;
    }

    .rxf-doctor-name {
        font-size: 14px;
        font-weight: 800;
        color: var(--dark-text);
        line-height: 1.3;
    }

    .rxf-doctor-spec {
        font-size: 11px;
        color: var(--primary);
        font-weight: 600;
        margin-top: 2px;
    }

    .rxf-divider {
        height: 3px;
        background: var(--primary);
        margin: 0 28px 16px;
    }

    /* ── Patient bar ── */
    .rxf-patient-bar {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        background: var(--light-bg);
        border: 1px solid var(--border-green);
        border-radius: 10px;
        overflow: hidden;
        margin: 0 28px 18px;
    }

    .rxf-pcell {
        padding: 10px 12px;
        border-inline-end: 1px solid var(--border-green);
    }

    .rxf-pcell:last-child { border-inline-end: none; }

    .rxf-pcell-lbl {
        font-size: 8px;
        font-weight: 700;
        color: var(--gray-text);
        text-transform: uppercase;
        letter-spacing: .08em;
        margin-bottom: 4px;
    }

    .rxf-pcell-val {
        font-size: 11px;
        font-weight: 800;
        color: var(--dark-text);
        line-height: 1.35;
    }

    .rxf-body { padding: 0 28px 8px; }

    /* ── OBGYN two-column ── */
    .rxf-split {
        display: flex;
        gap: 16px;
        margin-bottom: 16px;
        align-items: flex-start;
    }

    .rxf-col-history {
        flex: 0 0 38%;
        background: var(--zebra);
        border: 1px solid var(--vital-border);
        border-radius: 10px;
        padding: 12px 14px;
    }

    .rxf-col-right { flex: 1; min-width: 0; }

    .rxf-history-title {
        font-size: 14px;
        font-weight: 800;
        color: var(--primary);
        margin-bottom: 10px;
    }

    .rxf-history-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 10px;
        font-size: 12px;
        padding: 3px 0;
        line-height: 1.45;
    }

    .rxf-history-label {
        font-weight: 700;
        color: var(--gray-text);
        flex-shrink: 0;
    }

    .rxf-history-value {
        color: var(--dark-text);
        font-weight: 600;
        text-align: end;
        flex: 1;
    }

    .rxf-history-notes {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed var(--vital-border);
        font-size: 12px;
        line-height: 1.55;
    }

    .rxf-history-notes-label {
        font-weight: 700;
        color: var(--gray-text);
        margin-bottom: 4px;
    }

    .rxf-history-notes-text {
        color: var(--dark-text);
        white-space: pre-wrap;
    }

    .rxf-last-dx {
        font-size: 13px;
        font-weight: 800;
        color: var(--dark-text);
        margin-bottom: 10px;
        line-height: 1.45;
    }

    .rxf-treatment-label {
        font-size: 13px;
        font-weight: 800;
        color: var(--dark-text);
        display: block;
        margin-bottom: 6px;
    }

    .rxf-treatment-list {
        margin: 0 0 14px;
        padding-inline-start: 18px;
        font-size: 12px;
        color: var(--dark-text);
        line-height: 1.65;
    }

    .rxf-treatment-list li { margin-bottom: 4px; }

    .rxf-no-meds {
        text-align: center;
        padding: 18px 8px;
        color: #94a3b8;
        font-style: italic;
        font-size: 12px;
    }

    .rxf-med-item { margin-bottom: 10px; }

    .rxf-med-name {
        font-size: 13px;
        font-weight: 800;
        color: var(--primary);
    }

    .rxf-med-details {
        font-size: 12px;
        color: var(--dark-text);
        padding-inline-start: 16px;
        margin-top: 2px;
    }

    /* ── Investigations ── */
    .rxf-investigations {
        border-top: 1px solid var(--vital-border);
        padding-top: 14px;
        margin: 0 28px 12px;
    }

    .rxf-inv-title {
        font-size: 13px;
        font-weight: 800;
        color: var(--primary);
        margin-bottom: 10px;
    }

    .rxf-inv-row {
        display: flex;
        flex-wrap: wrap;
        gap: 12px 20px;
    }

    .rxf-inv-item {
        display: flex;
        align-items: center;
        gap: 7px;
        font-size: 12px;
        font-weight: 600;
        color: var(--dark-text);
    }

    .rxf-inv-box {
        width: 14px;
        height: 14px;
        border: 1.5px solid #cbd5e1;
        border-radius: 3px;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .rxf-inv-box.is-checked {
        border-color: var(--primary);
    }

    .rxf-inv-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--primary);
    }

    /* ── Flat footer ── */
    .rxf-footer {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 16px;
        border-top: 1px solid var(--border-green);
        padding: 16px 28px 22px;
        margin-top: 8px;
        background: #fff;
    }

    .rxf-footer-sig { flex: 1; }

    .rxf-sig-line {
        width: 160px;
        border-bottom: 1px solid #CBD5E1;
        height: 28px;
        margin-bottom: 6px;
    }

    .rxf-sig-lbl {
        font-size: 9px;
        color: var(--gray-text);
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    .rxf-footer-stamp-logo {
        height: 32px;
        max-width: 72px;
        object-fit: contain;
        margin-bottom: 6px;
        display: block;
    }

    .rxf-footer-center {
        text-align: center;
        flex: 1;
    }

    .rxf-getwell {
        font-size: 13px;
        font-weight: 800;
        color: var(--primary);
    }

    .rxf-footer-date {
        font-size: 10px;
        color: var(--gray-text);
        margin-top: 4px;
    }

    /* ── Standard layout extras ── */
    .rxf-sec-label {
        font-size: 9px;
        font-weight: 700;
        color: var(--gray-text);
        text-transform: uppercase;
        letter-spacing: 1.5px;
        margin-bottom: 8px;
    }

    .rxf-vitals { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }

    .rxf-vital-card {
        background: #F1F5F9;
        border: 1px solid var(--vital-border);
        border-radius: 8px;
        padding: 8px 12px;
        min-width: 90px;
    }

    .rxf-vital-label { font-size: 8px; font-weight: 800; color: var(--gray-text); text-transform: uppercase; }
    .rxf-vital-value { font-size: 12px; font-weight: 800; color: var(--primary); }

    .rxf-dx-box {
        background: var(--light-bg);
        border-inline-start: 4px solid var(--primary);
        padding: 12px 14px;
        margin-bottom: 14px;
    }

    .rxf-dx-text { font-size: 14px; font-weight: 800; color: var(--dark-text); }

    .rxf-med-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
    }

    .rxf-med-symbol {
        font-size: 28px;
        font-weight: 900;
        font-style: italic;
        color: var(--primary);
        line-height: 1;
    }

    .rxf-med-title {
        font-size: 13px;
        font-weight: 800;
        color: var(--dark-text);
        letter-spacing: 1px;
        text-transform: uppercase;
    }

    .rxf-table-wrap {
        border: .5px solid var(--border-green);
        border-radius: 8px;
        overflow: hidden;
        margin-bottom: 16px;
    }

    .rxf-table { width: 100%; border-collapse: collapse; }

    .rxf-table thead th {
        background: var(--light-bg);
        padding: 8px 10px;
        font-size: 9px;
        font-weight: 800;
        color: var(--primary);
        text-transform: uppercase;
        letter-spacing: .4px;
        text-align: left;
        border-bottom: .5px solid var(--border-green);
    }

    .rxf-table tbody td {
        padding: 9px 10px;
        font-size: 11px;
        border-bottom: .5px solid var(--border-green);
        vertical-align: top;
    }

    .rxf-table tbody tr:nth-child(odd) { background: var(--zebra); }
    .rxf-table-num { font-weight: 800; color: var(--primary); width: 32px; }
    .rxf-table-name { font-weight: 800; color: var(--dark-text); }
    .rxf-table-muted { color: var(--gray-text); }

    @media (max-width: 680px) {
        .rxf-split { flex-direction: column; }
        .rxf-col-history { flex: 1; width: 100%; }
        .rxf-patient-bar { grid-template-columns: 1fr 1fr; }
        .rxf-header { flex-direction: column; }
        .rxf-doctor { text-align: start; max-width: 100%; }
    }

    @page { size: A4 portrait; margin: 12mm; }

    @media print {
        .rx-flat-page { box-shadow: none !important; border-radius: 0 !important; }
    }
</style>

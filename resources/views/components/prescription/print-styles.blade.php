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

.rx-sheet {
    background: #fff;
    border-radius: 4px;
    box-shadow: 0 2px 16px rgba(0,0,0,.08);
    padding: 28px 32px 24px;
    font-family: 'Inter', 'Cairo', sans-serif;
    color: var(--dark-text);
    line-height: 1.5;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

/* ══════════════ HEADER ══════════════ */
.rx-print-header { margin-bottom: 16px; }

.rx-print-header-inner {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    padding-bottom: 14px;
}

.rx-print-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    flex: 1;
    min-width: 0;
}

.rx-print-logos {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
}

.rx-print-rx-badge {
    width: 52px;
    height: 52px;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--primary), var(--accent));
    color: #fff;
    font-size: 22px;
    font-weight: 900;
    font-style: italic;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.rx-print-logo {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    object-fit: contain;
    background: #fff;
    border: 1px solid var(--border-green);
    padding: 3px;
    flex-shrink: 0;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

/* لوجو كلينك ون الثابت */
.rx-print-logo-c1 {
    width: 48px;
    height: 48px;
    border: 2px solid var(--primary);
    border-radius: 10px;
    padding: 2px;
}

/* لوجو العيادة */
.rx-print-logo-clinic {
    width: 52px;
    height: 52px;
    border-radius: 10px;
    border: 1px solid var(--border-green);
    padding: 3px;
    box-shadow: 0 1px 4px rgba(0,0,0,.08);
}

.rx-print-clinic-name {
    font-size: 20px;
    font-weight: 800;
    color: var(--primary);
    line-height: 1.25;
    font-family: 'Cairo', 'Inter', sans-serif;
}

.rx-print-clinic-sub {
    font-size: 10px;
    color: var(--gray-text);
    font-weight: 500;
    margin-top: 3px;
}

.rx-print-clinic-phones {
    margin-top: 4px;
    display: flex;
    flex-wrap: wrap;
    gap: 0 10px;
}

.rx-print-clinic-phone-item {
    font-size: 10px;
    font-weight: 600;
    color: var(--primary);
    white-space: nowrap;
}

.rx-print-clinic-phone-item + .rx-print-clinic-phone-item::before {
    content: '|';
    margin-inline-end: 10px;
    color: var(--border-green);
}

.rx-print-clinic-address {
    font-size: 10px;
    color: var(--gray-text);
    font-weight: 600;
    margin-top: 4px;
}

/* لوجو العيادة على اليمين */
.rx-print-tenant-logo-wrap {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}

.rx-print-tenant-logo {
    width: 64px;
    height: 64px;
    border-radius: 12px;
    object-fit: contain;
    border: 2px solid var(--border-green);
    padding: 3px;
    background: #fff;
    box-shadow: 0 2px 8px rgba(0,0,0,.1);
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.rx-print-hr {
    height: 3px;
    background: var(--primary);
    border-radius: 2px;
}

/* ══════════════ PATIENT BAR ══════════════ */
.rx-patient-bar {
    display: grid;
    grid-template-columns: 2.5fr 0.8fr 1.3fr 1.2fr;
    background: transparent;
    border: 1.5px solid var(--border-green);
    border-radius: 10px;
    overflow: hidden;
    margin-top: 16px;
    margin-bottom: 20px;
}

.rx-patient-cell {
    padding: 10px 14px;
    border-inline-end: 1px solid var(--border-green);
}

.rx-patient-cell:last-child { border-inline-end: none; }

.rx-patient-label {
    font-size: 8px;
    font-weight: 700;
    color: var(--gray-text);
    text-transform: uppercase;
    letter-spacing: 0.08em;
    margin-bottom: 5px;
    font-family: 'Cairo', 'Inter', sans-serif;
}

.rx-patient-value {
    font-size: 12px;
    font-weight: 700;
    color: var(--dark-text);
    line-height: 1.35;
    font-family: 'Cairo', 'Inter', sans-serif;
}

/* ══════════════ SPLIT LAYOUT ══════════════ */
.rx-split {
    display: flex;
    gap: 20px;
    margin-bottom: 0;
    align-items: flex-start;
}

/* ══════════════ HISTORY / CLINICAL INFO BOX (1/3) ══════════════ */
.rx-col-history {
    flex: 0 0 32%;
    background: transparent;
    border: 1.5px solid var(--border-green);
    border-radius: 10px;
    padding: 14px 14px 12px;
}

.rx-col-meds {
    flex: 1;
    min-width: 0;
    padding-top: 2px;
}

/* Section titles inside history box */
.rx-history-section-title {
    font-size: 10px;
    font-weight: 800;
    color: var(--primary);
    text-transform: uppercase;
    letter-spacing: 0.07em;
    margin-bottom: 6px;
    padding-bottom: 4px;
    border-bottom: 1px solid var(--border-green);
    font-family: 'Cairo', 'Inter', sans-serif;
}

/* Complaint text */
.rx-history-complaint {
    font-size: 12px;
    color: var(--dark-text);
    line-height: 1.6;
    margin-bottom: 8px;
    font-family: 'Cairo', 'Inter', sans-serif;
}

/* Vitals mini grid inside clinical col */
.rx-vitals-mini {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.rx-vital-mini-item {
    display: flex;
    justify-content: space-between;
    font-size: 11px;
    padding: 2px 0;
    border-bottom: 1px dashed var(--border-green);
}

.rx-vital-mini-item:last-child { border-bottom: none; }

.rx-vital-mini-label {
    font-weight: 700;
    color: var(--gray-text);
}

.rx-vital-mini-val {
    font-weight: 800;
    color: var(--primary);
}

.rx-history-title {
    font-size: 14px;
    font-weight: 700;
    color: var(--primary);
    margin-bottom: 12px;
    font-family: 'Cairo', 'Inter', sans-serif;
}

.rx-history-row {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    font-size: 12px;
    line-height: 1.6;
    padding: 1.5px 0;
    color: var(--dark-text);
    gap: 8px;
}

.rx-history-label {
    font-weight: 600;
    color: var(--dark-text);
    flex-shrink: 0;
}

.rx-history-value {
    font-weight: 500;
    color: var(--dark-text);
    text-align: right;
    font-family: 'Cairo', 'Inter', sans-serif;
}

.rx-history-notes {
    margin-top: 10px;
    padding-top: 8px;
    border-top: 1px dashed var(--border-green);
    font-size: 12px;
    line-height: 1.6;
    color: var(--dark-text);
}

.rx-history-notes .rx-history-label {
    display: block;
    margin-bottom: 4px;
    font-weight: 600;
    color: var(--dark-text);
    font-size: 12px;
}

/* ══════════════ RIGHT COLUMN (MEDS) ══════════════ */
.rx-last-dx {
    font-size: 13px;
    font-weight: 400;
    color: var(--dark-text);
    margin-bottom: 12px;
    line-height: 1.5;
}

.rx-last-dx span {
    font-weight: 700;
}

.rx-treatment-block {
    font-size: 12.5px;
    color: var(--dark-text);
    margin-bottom: 16px;
    line-height: 1.7;
}

.rx-treatment-block .rx-treatment-label {
    font-weight: 700;
    display: inline;
}

.rx-treatment-block ol {
    margin: 4px 0 0;
    padding-inline-start: 20px;
}

.rx-treatment-block li {
    margin-bottom: 5px;
    line-height: 1.6;
}

.rx-no-meds {
    color: #94a3b8;
    font-style: italic;
    font-size: 12px;
    margin-top: 8px;
}

.rx-simple-med-list {
    list-style: none;
    padding: 0;
    margin: 8px 0 0;
}

.rx-simple-med-item { margin-bottom: 10px; }

.rx-simple-med-name {
    font-size: 13px;
    font-weight: 800;
    color: var(--primary);
}

.rx-simple-med-details {
    font-size: 12px;
    color: var(--dark-text);
    padding-inline-start: 14px;
    margin-top: 2px;
}

/* ══════════════ INVESTIGATIONS BOX ══════════════ */
.rx-investigations-box {
    border: 1.5px solid var(--border-green);
    border-radius: 10px;
    padding: 12px 14px;
    margin-top: 16px;
    background: transparent;
}

.rx-box-title {
    font-size: 11px;
    font-weight: 800;
    color: var(--primary);
    text-transform: uppercase;
    letter-spacing: 0.07em;
    margin-bottom: 10px;
    font-family: 'Cairo', 'Inter', sans-serif;
    padding-bottom: 6px;
    border-bottom: 1px solid var(--border-green);
}

/* ══════════════ NEXT VISIT BOX ══════════════ */
.rx-next-visit-box {
    border: 1.5px solid var(--border-green);
    border-radius: 10px;
    padding: 12px 16px;
    margin-top: 12px;
    display: flex;
    align-items: center;
    gap: 16px;
    background: transparent;
}

.rx-next-visit-label {
    font-size: 11px;
    font-weight: 800;
    color: var(--primary);
    flex-shrink: 0;
    font-family: 'Cairo', 'Inter', sans-serif;
    text-transform: uppercase;
    letter-spacing: 0.07em;
}

.rx-next-visit-value {
    font-size: 13px;
    font-weight: 700;
    color: var(--dark-text);
    font-family: 'Cairo', 'Inter', sans-serif;
}

.rx-next-visit-note {
    font-size: 11px;
    color: var(--gray-text);
    font-weight: 500;
}

.rx-next-visit-blank {
    font-size: 13px;
    color: var(--gray-text);
    font-weight: 400;
    letter-spacing: 0.05em;
}

/* Keep old class for backward compat */
.rx-investigations {
    border-top: 1.5px solid var(--border-green);
    padding-top: 14px;
    margin-top: 20px;
}

.rx-inv-title {
    font-size: 13px;
    font-weight: 700;
    color: var(--primary);
    margin-bottom: 12px;
    font-family: 'Cairo', 'Inter', sans-serif;
}

.rx-inv-row {
    display: flex;
    flex-wrap: wrap;
    gap: 12px 24px;
    align-items: center;
}

.rx-inv-item {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 12px;
    font-weight: 600;
    color: var(--dark-text);
}

.rx-inv-dot {
    width: 16px;
    height: 16px;
    border: 1.5px solid var(--border-green);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    background: #fff;
}

.rx-inv-dot.is-checked {
    background: var(--primary);
    border-color: var(--primary);
}

.rx-inv-dot.is-checked::after {
    content: '';
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #fff;
}

/* ══════════════ NON-DETAILED (PLAIN) LAYOUT ══════════════ */
.rx-sec-label {
    font-size: 9px;
    font-weight: 700;
    color: var(--gray-text);
    text-transform: uppercase;
    letter-spacing: 1.5px;
    margin-bottom: 8px;
}

.rx-vitals {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 16px;
}

.rx-vital-card {
    background: #F1F5F9;
    border: 1px solid var(--vital-border);
    border-radius: 8px;
    padding: 8px 12px;
}

.rx-vital-label {
    font-size: 8px;
    font-weight: 800;
    color: var(--gray-text);
    text-transform: uppercase;
}

.rx-vital-value {
    font-size: 12px;
    font-weight: 800;
    color: var(--primary);
}

.rx-diagnosis-box {
    background: var(--light-bg);
    border-inline-start: 4px solid var(--primary);
    padding: 12px 14px;
    margin-bottom: 14px;
}

.rx-diagnosis-text {
    font-size: 14px;
    font-weight: 800;
}

.rx-text-section { margin-bottom: 14px; }

.rx-text-complaints, .rx-text-notes {
    font-size: 13px;
    color: var(--gray-text);
    font-style: italic;
    line-height: 1.6;
    white-space: pre-wrap;
}

.rx-text-treatment {
    font-size: 13px;
    line-height: 1.6;
    white-space: pre-wrap;
}

.rx-med-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
}

.rx-med-symbol {
    font-size: 28px;
    font-weight: 900;
    font-style: italic;
    color: var(--primary);
}

.rx-med-title {
    font-size: 13px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.rx-med-table-wrap {
    border: 0.5px solid var(--border-green);
    border-radius: 8px;
    overflow: hidden;
    margin-bottom: 16px;
}

.rx-med-table {
    width: 100%;
    border-collapse: collapse;
}

.rx-med-table thead th {
    background: var(--light-bg);
    padding: 8px 10px;
    font-size: 9px;
    font-weight: 800;
    color: var(--primary);
    text-transform: uppercase;
    text-align: left;
    border-bottom: 0.5px solid var(--border-green);
}

.rx-med-table tbody td {
    padding: 9px 10px;
    font-size: 11px;
    border-bottom: 0.5px solid var(--border-green);
}

.rx-med-table tbody tr:nth-child(odd) { background: var(--zebra); }

.rx-med-num { font-weight: 800; color: var(--primary); width: 32px; }
.rx-med-name { font-weight: 800; }
.rx-med-instructions { color: var(--gray-text); }
.rx-med-empty { text-align: center; padding: 16px; color: var(--gray-text); font-style: italic; }

/* ══════════════ RESPONSIVE ══════════════ */
@media (max-width: 680px) {
    .rx-split { flex-direction: column; }
    .rx-col-history { flex: 1; width: 100%; }
    .rx-patient-bar { grid-template-columns: 1fr 1fr; }
    .rx-patient-cell:nth-child(3) { border-inline-end: none; }
    .rx-patient-cell:nth-child(4) { border-inline-end: none; }
}

/* ══════════════ PRINT COLORS ══════════════ */
@media print {
    .rx-print-logo,
    .rx-print-logo-c1,
    .rx-print-logo-clinic,
    .rx-print-rx-badge,
    .rx-print-tenant-logo {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .rx-print-hr {
        background: var(--primary) !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .rx-patient-bar {
        border: 1.5px solid var(--border-green) !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .rx-inv-dot.is-checked {
        background: var(--primary) !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* Data-only mode: hide header & footer */
    body.rx-data-only .rx-print-header { display: none !important; }
    body.rx-data-only .rx-print-footer { display: none !important; }
}

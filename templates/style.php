<?php
header("Content-type: text/css");
?>

/*
  Project stylesheet
  Organized by: variables -> base -> layout -> components -> tables -> pages -> utilities
*/

/* =========================
   Design tokens
   ========================= */

:root {
  --bg: rgba(0,150,130,0.10);
  --surface: #ffffff;
  --primary: #009682;
  --primary-dark: #009682;
  --accent: #ffb347;
  --text: #1f2d3d;
  --muted: #6b7a8c;
  --border: #dce3e8;
  --shadow: 0 8px 24px rgba(0,0,0,0.08);
  --radius: 10px;
  --font: 'Manrope', 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
}

.green,
.green.lighten-4 {
  background-color: rgba(0,150,130,0.12) !important;
}

.green-text,
.green-text.text-darken-4 {
  color: #009682 !important;
}

/* =========================
   Base
   ========================= */

body {
  margin: 0;
  padding: 0;
  color: var(--text);
  font-family: var(--font);
  background:
    radial-gradient(circle at 20% 20%, rgba(0,150,130,0.05), transparent 60%),
    radial-gradient(circle at 80% 80%, rgba(0,150,130,0.04), transparent 70%),
    rgba(0,150,130,0.04);
}

.hidden { display: none !important; }

/* Global: avoid text caret in non-input contexts */
body, body * { caret-color: transparent; }
input, textarea {
  caret-color: auto !important;
  user-select: text !important;
}

/* =========================
   Navigation
   ========================= */

.nav-wrapper {
  background-color: var(--surface) !important;
  box-shadow: 0 2px 12px rgba(0,0,0,0.06) !important;
}

.nav-wrapper .brand-logo,
.nav-wrapper ul li a {
  color: var(--primary) !important;
  font-weight: 600;
}

/* Logo container */
.navbar img {
  max-height: 100%;
  max-width: 100%;
  height: auto;
  width: auto;
  object-fit: contain;
}

.logo-container {
  display: flex;
  flex-direction: column;
  justify-content: center;
  max-height: 100%;
}

.logo-container img {
  max-height: 100%;
  max-width: 100%;
  height: auto;
  object-fit: contain;
  display: block;
}

/* =========================
   Buttons
   ========================= */

.btn, .btn-large, .btn-small {
  background-color: var(--primary) !important;
  color: #fff !important;
  border-radius: 6px !important;
  text-transform: none;
  letter-spacing: 0.2px;
  box-shadow: 0 6px 14px rgba(0,150,130,0.2);
}

.btn:hover, .btn-large:hover, .btn-small:hover {
  background-color: var(--primary-dark) !important;
}

.btn-small {
  padding: 0 12px;
  height: 32px;
  line-height: 32px;
}

button.grey {
  background-color: #bdbdbd !important;
  color: white !important;
}

button.grey:hover { background-color: #9e9e9e !important; }

#addTransactionBtn {
  padding: .6rem 1rem;
  border: none;
  border-radius: 4px;
  background: #009682;
  color: white;
  font-weight: 600;
  cursor: pointer;
}

/* =========================
   Cards / blocks
   ========================= */

.card-like {
  background: linear-gradient(145deg, #ffffff 0%, rgba(0,150,130,0.05) 100%);
  border-radius: 14px;
  padding: 22px 26px;
  box-shadow:
    0 10px 28px rgba(0,0,0,0.06),
    0 0 0 1px rgba(0,150,130,0.08);
  transition: transform 0.25s ease, box-shadow 0.25s ease;
}

.card-like:hover {
  transform: translateY(-4px);
  box-shadow:
    0 14px 35px rgba(0,0,0,0.10),
    0 0 0 1px rgba(0,150,130,0.15);
}

.title-text {
  font-size: clamp(1.1rem, 2.2vw, 2rem);
  font-weight: 700;
  color: var(--text);
}

.title {
  color: #000000 !important;
  font-weight: 700;
  font-size: inherit;
  -webkit-text-stroke: 0.6px black;
}

/* =========================
   Forms
   ========================= */

select { visibility: visible !important; }

/* =========================
   Dashboard filters
   ========================= */

/* Center the top filter bar on the dashboard page. */
.dashboard-filters,
.dashboard-controls,
.filters-bar,
.filter-bar,
.filters-row,
.dashboard-filter-row {
  display: flex;
  justify-content: center;
  align-items: flex-end;
  gap: 22px;
  flex-wrap: wrap;
}

/* Keep filter fields compact and aligned when Materialize grid classes are used. */
.dashboard-filters .input-field,
.dashboard-controls .input-field,
.filters-bar .input-field,
.filter-bar .input-field,
.filters-row .input-field,
.dashboard-filter-row .input-field {
  margin: 0;
}

.txTypeOptions { display: flex; gap: 1rem; }
.txTypeRadio {
  appearance: radio !important;
  accent-color: var(--primary);
}

.linkedCompaniesContainer {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  visibility: visible !important;
}

/* Unified radio toggle styles (buildyourworld / basic) */
.carbonToggle label,
.carbonToggleLinked label,
.carbonToggleBasic label {
  margin-right: 1rem;
  cursor: pointer;
  appearance: radio !important;
  display: inline-block !important;
  position: static !important;
  opacity: 1 !important;
  width: auto !important;
  height: auto !important;
  accent-color: #009682 !important;
}

.carbonToggle input[type="radio"],
.carbonToggleLinked input[type="radio"],
.carbonToggleBasic input[type="radio"] {
  margin-right: 0.25rem;
  appearance: radio !important;
  display: inline-block !important;
  position: static !important;
  opacity: 1 !important;
  width: auto !important;
  height: auto !important;
  accent-color: #009682 !important;
}

/* =========================
   Tables (global)
   ========================= */

.table-wrapper {
  width: 100%;
  max-height: 75vh;
  overflow: auto;
  padding-bottom: 0.75rem;
  position: relative;
  scrollbar-gutter: stable;
}

table {
  width: 100%;
  border-collapse: collapse;
  background: var(--surface);
  border: 1px solid var(--border);
  box-shadow: var(--shadow);
}

.table-wrapper table {
  width: max-content;
  margin-bottom: 1rem;
}

th, td {
  padding: 10px;
  text-align: center;
  border: 1px solid var(--border);
  white-space: nowrap;
  font-size: 0.95rem;
}

thead th {
  background: rgba(0,150,130,0.12);
  font-weight: 700;
  color: var(--text);
  position: sticky;
  top: 0;
  z-index: 2;
}

tbody tr:nth-child(even) td { background: #f7fafb; }
tbody tr:hover td { background: rgba(0,150,130,0.08); }

caption {
  caption-side: top;
  text-align: left;
  font-weight: 700;
  margin-bottom: 0.5rem;
  color: var(--text);
}

.gap {
  border: none;
  background-color: transparent;
  width: 30px;
  min-width: 30px;
  max-width: 30px;
  padding: 0;
}

.group-seperator { border-left: 8px solid transparent; }
.subgroup-seperator { border-left: 4px solid transparent; }

/* Allow wrapping for selected cells (use on long text columns) */
td.desc {
  white-space: normal;
  text-align: left;
  max-width: 520px;
}

/* Two-line clamp (requires an inner wrapper element) */
td.desc .cell-text {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

/* =========================
   Modern table (used on dashboard/balance)
   ========================= */

.modern-table {
  width: 100%;
  border-collapse: collapse;
  background: var(--surface);
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 8px 28px rgba(0,0,0,0.08);
  margin-bottom: 50px;
  border: 1px solid rgba(0,0,0,0.08);
}

.balance-table {
  width: 100%;
  border-collapse: separate !important;
  border-spacing: 0 !important;
  background: var(--surface);
  box-shadow: 0 8px 28px rgba(0,0,0,0.08);
  margin-bottom: 50px;
  border-top: 1px solid rgba(0,0,0,0.08) !important;
  border-left: 1px solid rgba(0,0,0,0.08) !important;
  border-right: 0 !important;
  border-bottom: 0 !important;
}

.modern-table th,
.balance-table th {
  background: rgba(0,150,130,0.12);
  color: #009682;
  padding: 14px;
  font-weight: 700;
  font-size: 0.95rem;
  border-bottom: 1px solid rgba(0,0,0,0.08);
  text-align: left;
}

.modern-table td,
.balance-table td {
  padding: 14px;
  border-bottom: 1px solid rgba(0,0,0,0.06);
  font-size: 0.93rem;
  vertical-align: middle;
}

.modern-table tbody tr:nth-child(even) td,
.balance-table tbody tr:nth-child(even) td {
  background: rgba(0,0,0,0.02);
}

.modern-table tbody tr:hover td,
.balance-table tbody tr:hover td {
  background: rgba(0,150,130,0.06);
}

.modern-table .amt,
.balance-table .amt {
  text-align: right;
  font-variant-numeric: tabular-nums;
  font-weight: 700;
}

.modern-table .pos,
.balance-table .pos { color: #009682; }
.modern-table .neg,
.balance-table .neg { color: #b00020; }

/* Specific overrides for separate borders in balance-table to support sticky columns/headers */
.balance-table th,
.balance-table td {
  border-top: 0 !important;
  border-left: 0 !important;
  border-right: 1px solid rgba(0,0,0,0.08) !important;
  border-bottom: 1px solid rgba(0,0,0,0.08) !important;
}

/* KPI blocks (used on some pages) */
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 12px;
  margin: 12px 0 20px 0;
}

.kpi-card {
  background: var(--surface);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  padding: 12px 14px;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.kpi-title { color: var(--muted); font-size: 0.85rem; }
.kpi-value { font-size: 1.3rem; font-weight: 700; color: var(--text); }
.kpi-trend.up { color: #009682; }
.kpi-trend.down { color: #c62828; }

/* =========================
   Modal
   ========================= */

.modal {
  position: fixed;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  background-color: white;
  padding: 20px;
  border-radius: 10px;
  box-shadow: 0 4px 15px rgba(0,0,0,0.2);
  min-width: 250px;
  max-width: 500px;
  max-height: 50vh;
  overflow-y: auto;
  z-index: 1000;
  display: none;
}

.modal.show { display: block; }

.modal-content h3 {
  font-size: 1.5rem;
  font-weight: 600;
  margin-bottom: 12px;
}

.modal button { background: #009682; color: white; }

.value-row { display: flex; gap: 8px; margin: 10px 0; }
.value-row input, .value-row select { flex: 1; }
.value-row button { flex: 0 0 32px; padding: 0; }

.value-row select {
  min-width: 150px;
  display: inline-block;
  opacity: 1;
  visibility: visible;
}

/* Delete-row button */
.delete-row {
  background: transparent;
  border: none;
  color: inherit;
  font-size: 1rem;
  padding: 0;
  margin: 0;
  cursor: pointer;
  vertical-align: middle;
}

.delete-row:hover {
  color: red;
  transform: scale(1.2);
}

.name-cell {
  padding: 8px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

td.name-cell {
  border: none;
  border-bottom: 1px solid black;
}

/* =========================
   Supply chain / highlights
   ========================= */

.importantFigures {
  background-color: white !important;
  max-width: 900px !important;
  margin: 30px auto !important;
  padding: 20px 40px !important;
  border-radius: 10px !important;
  box-shadow: 0 2px 10px rgba(0,0,0,0.1) !important;
  text-align: center !important;
}

.bold { font-weight: bold; }

/* Closing row (sticky bottom) */
#closingRow {
  position: sticky;
  bottom: 0;
  background: white;
  border: 1px solid black;
  border-top: 3px solid #000;
}

#closingRow td {
  border: 1px solid black;
  border-top: 3px solid black;
  padding: 4px 8px;
  font-weight: bold;
}

.addTransactionDiv {
  max-height: 90vh;
  overflow-y: auto;
}

/* =========================
   Homepage
   ========================= */

.hero {
  position: relative;
  text-align: center;
  padding: 110px 20px 85px;
  background: linear-gradient(135deg, #e9f7f6 0%, rgba(0,150,130,0.04) 100%);
  border-radius: 0 0 28px 28px;
  box-shadow: 0 4px 24px rgba(0,0,0,0.06);
  animation: fadeInHero 0.6s ease-out;
}

.hero::after {
  content: "";
  position: absolute;
  inset: 0;
  background: url('https://www.transparenttextures.com/patterns/white-diamond.png');
  opacity: 0.06;
  pointer-events: none;
}

@keyframes fadeInHero {
  from { opacity: 0; transform: translateY(-12px); }
  to   { opacity: 1; transform: translateY(0); }
}

.hero-separator {
  width: 95px;
  height: 4px;
  background: #009682;
  border-radius: 50px;
  box-shadow: 0 0 14px rgba(0,150,130,0.55);
  margin: 22px auto 40px;
}

.scroll-down {
  margin-top: 45px;
  font-size: 1.8rem;
  color: #009682;
  cursor: pointer;
  opacity: 0.75;
  animation: bounce 1.6s infinite;
  transition: 0.25s;
}

.scroll-down:hover {
  opacity: 1;
  transform: translateY(2px);
}

@keyframes bounce {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(6px); }
}

.page-btn.filled {
  background-color: var(--primary) !important;
  color: white !important;
  padding: 14px 26px !important;
  border-radius: 10px !important;
  font-size: 1.15rem !important;
  font-weight: 600 !important;
  text-decoration: none !important;
  text-transform: none !important;
  display: inline-block;
  box-shadow: 0 8px 14px rgba(0,150,130,0.22);
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.page-btn.filled:hover {
  background-color: var(--primary-dark) !important;
  transform: translateY(-2px);
  box-shadow: 0 12px 22px rgba(0,150,130,0.32);
}

.page-buttons {
  display: flex;
  justify-content: center;
  gap: 40px;
  margin-top: 40px;
}

.feature-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  position: relative;
}

.info-icon {
  margin-top: 6px;
  background: #009682;
  color: white;
  border-radius: 50%;
  width: 22px;
  height: 22px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: bold;
  cursor: pointer;
}

.info-text {
  margin-top: 8px;
  font-size: 0.9rem;
  color: #444;
  text-align: center;
  max-width: 150px;
  display: none;
}

.info-section-wrapper {
  display: flex;
  justify-content: center;
  margin-top: 80px;
  margin-bottom: 40px;
}

.info-section {
  background: rgba(255, 255, 255, 0.55);
  backdrop-filter: blur(8px);
  width: 80%;
  max-width: 950px;
  padding: 35px 45px;
  border-radius: 18px;
  text-align: center;
  color: #009682;
  font-size: 1.15rem;
  line-height: 1.55em;
  box-shadow: 0 6px 25px rgba(0,0,0,0.12);
  border: 1px solid rgba(255,255,255,0.45);
  animation: fadeUp 0.7s ease-out;
}

.info-section-icon {
  font-size: 2.6rem;
  margin-bottom: 10px;
  opacity: 0.9;
}

@keyframes fadeUp {
  from { opacity: 0; transform: translateY(12px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* =========================
   Build Your World page button bar
   ========================= */

.company-view-buttons {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 40px;
  margin-top: 40px;
  margin-bottom: 40px;
}

.company-view-buttons .page-btn {
  background-color: var(--primary) !important;
  color: white !important;
  padding: 16px 36px !important;
  border-radius: 12px !important;
  font-size: 1.15rem !important;
  font-weight: 700 !important;
  text-decoration: none !important;
  border: none !important;
  text-transform: none !important;
  display: inline-flex;
  justify-content: center;
  align-items: center;
  box-shadow: 0 6px 14px rgba(0, 150, 130, 0.25);
  transition: 0.2s ease;
}

.company-view-buttons .page-btn:hover {
  background-color: var(--primary-dark) !important;
  transform: translateY(-3px);
  box-shadow: 0 12px 22px rgba(0,150,130,0.35);
}

.company-view-buttons .danger {
  background-color: #d9534f !important;
  box-shadow: 0 8px 16px rgba(217,83,79,0.3);
}

.company-view-buttons .danger:hover {
  background-color: #c9302c !important;
  box-shadow: 0 12px 22px rgba(217,83,79,0.45);
}

/* =========================
   Floating legend
   ========================= */

.legend-toggle {
  position: fixed;
  bottom: 22px;
  right: 22px;
  background: #009682;
  color: white;
  padding: 12px 18px;
  border-radius: 12px;
  font-weight: 600;
  cursor: pointer;
  box-shadow: 0 4px 14px rgba(0,0,0,0.25);
  z-index: 999;
  transition: 0.2s;
}

.legend-toggle:hover {
  background: #009682;
  transform: translateY(-2px);
}

.legend-panel {
  position: fixed;
  bottom: 80px;
  right: 22px;
  width: 320px;
  max-height: 70vh;
  overflow-y: auto;
  background: rgba(255,255,255,0.92);
  backdrop-filter: blur(6px);
  border-radius: 18px;
  padding: 20px 25px;
  border: 1px solid rgba(0,0,0,0.1);
  box-shadow: 0 6px 25px rgba(0,0,0,0.2);
  display: none;
  animation: fadeIn 0.25s ease;
}

.legend-panel,
.legend-panel * {
  user-select: none;
  cursor: default;
}

.legend-panel h3 {
  margin: 0 0 12px 0;
  color: #009682;
  font-size: 1.25rem;
}

.legend-panel ul { list-style: none; padding: 0; margin: 0; }

.legend-panel li {
  display: flex;
  align-items: center;
  margin-bottom: 8px;
  font-size: 0.95rem;
}

/* =========================
   Floating action button
   ========================= */

.floating-action-btn {
  position: fixed;
  top: 67px;
  left: 0px;
  z-index: 9999;
  background: #009682;
  color: white;
  font-weight: 600;
  border: none;
  padding: 12px 22px;
  border-radius: 10px;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(0,0,0,0.25);
  transition: 0.25s;
}

.floating-action-btn:hover {
  background: #009682;
  transform: translateY(-2px);
}

/* =========================
   Student table layout
   ========================= */

#studentTable th:nth-child(1),
#studentTable td:nth-child(1) {
  width: 55px !important;
  min-width: 55px !important;
  max-width: 55px !important;
  text-align: center;
  vertical-align: middle;
}

#studentTable td:nth-child(1) .open-tx-popup,
#studentTable td:nth-child(1) button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  padding: 0;
  margin: 0 auto;
}

/* Description column: wrap + optional 2-line clamp */
#studentTable thead tr:last-child th:nth-child(2) {
  width: 780px !important;
  min-width: 780px !important;
  max-width: 780px !important;
  text-align: center !important;
}

#studentTable tbody td:nth-child(2) {
  width: 900px !important;
  min-width: 900px !important;
  max-width: 900px !important;
  white-space: normal !important;
  text-align: left !important;
  vertical-align: middle;
}

#studentTable tbody td:nth-child(2) .cell-text {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

/* Keep group headings centered (Assets, Liabilities, etc.) */
#studentTable thead tr:not(:last-child) th {
  text-align: center !important;
}

/* Bold only key rows */
#studentTable tr.opening-balance-row td,
#studentTable tr.closing-balance-row td,
#studentTable tr.sum-groups-row td,
#studentTable tr.profit-row td {
  font-weight: 700;
}

#studentTable tbody tr:not(.opening-balance-row):not(.closing-balance-row):not(.sum-groups-row):not(.profit-row) td {
  font-weight: 400;
}

/* StudentGame top controls */
.studentgame-controls .btn-large {
  background: #009682;
  color: #fff;
  font-weight: 700;
  font-size: 20px;
  padding: 18px 48px;
  border: none;
  border-radius: 14px;
  box-shadow: 0 10px 20px rgba(0,0,0,0.15);
  cursor: pointer;
  transition: transform 0.08s ease, filter 0.08s ease;
}

.studentgame-controls .btn-large:hover {
  filter: brightness(1.03);
  transform: translateY(-1px);
}

.studentgame-controls .btn-large:active { transform: translateY(0px); }

/* =========================
   Responsive
   ========================= */

@media (max-width: 600px) {
  th, td {
    font-size: 0.85rem;
    padding: 6px;
    text-align: left;
    min-width: 80px;
    white-space: nowrap;
  }
}


/* =========================
   FIX: Filter buttons consistent (left & right pages)
   ========================= */

.filter-buttons {
  position: absolute;
  top: 90px;
  right: 32px;
  display: flex;
  gap: 10px;
  z-index: 10;
}

.filter-buttons button,
.filter-buttons .btn {
  padding: 6px 14px;
  border-radius: 999px;
  border: 2px solid #009682;
  background: #ffffff;
  color: #009682;
  font-weight: 600;
}

.filter-buttons button.active,
.filter-buttons .btn.active {
  background: #009682;
  color: #ffffff;
}

/* =========================
   FIX: Opening balance numbers same weight as closing
   ========================= */

#businessTable .opening-row td:not(:first-child) {
  font-weight: 700 !important;
}

/* More space between header area and table */
#topActions {
  padding-bottom: 32px;
}

/* =========================
   Balance Table Header Colors
   ========================= */

.balance-table thead th {
  position: -webkit-sticky !important;
  position: sticky !important;
  background: #e3f8fb !important;
  color: #278878 !important;
  box-shadow: inset 0 -1px 0 #d7e6e8 !important;
  box-sizing: border-box !important;
  text-align: center !important;
  vertical-align: middle !important;
}

.balance-table thead tr:nth-child(1) th { top: 0 !important; }
.balance-table thead tr:nth-child(2) th { top: 48px !important; }
.balance-table thead tr:nth-child(3) th { top: 96px !important; }

.balance-table thead tr:nth-child(1) th,
.balance-table thead tr:nth-child(2) th {
  height: 48px !important;
  padding-top: 8px !important;
  padding-bottom: 8px !important;
}

.balance-table thead tr:nth-child(3) th {
  height: 64px !important;
  padding-top: 8px !important;
  padding-bottom: 8px !important;
}

.balance-table thead tr:nth-child(1) th.sheet-head {
  color: #ffffff !important;
  font-size: .82rem !important;
  font-weight: 850 !important;
  letter-spacing: .02em !important;
  text-transform: uppercase !important;
  border-right-color: rgba(255,255,255,.24) !important;
  box-shadow: inset 0 -1px 0 rgba(255,255,255,.18) !important;
}

.balance-table thead tr:nth-child(1) th.sheet-financial { background: #217f86 !important; }
.balance-table thead tr:nth-child(1) th.sheet-profit { background: #4b778d !important; }
.balance-table thead tr:nth-child(1) th.sheet-carbon { background: #387b5b !important; }
.balance-table thead tr:nth-child(1) th.sheet-ce-profit { background: #7a6f91 !important; }

.balance-table thead tr:nth-child(2) th.sub-head {
  background: #f6fbfb !important;
  color: #315f5a !important;
  font-size: .82rem !important;
  font-weight: 850 !important;
  border-bottom-color: #d5e5e7 !important;
  box-shadow: inset 0 3px 0 rgba(0,150,130,.28) !important;
}

.balance-table thead tr:nth-child(2) th.sub-liabilities,
.balance-table thead tr:nth-child(2) th.sub-expenses,
.balance-table thead tr:nth-child(2) th.sub-ce-liabilities {
  background: #f3f7fa !important;
  box-shadow: inset 0 3px 0 rgba(75,119,141,.30) !important;
}

.balance-table thead tr:nth-child(2) th.sub-carbon,
.balance-table thead tr:nth-child(2) th.sub-ce-assets,
.balance-table thead tr:nth-child(2) th.sub-offsets {
  background: #f3fbf7 !important;
  box-shadow: inset 0 3px 0 rgba(56,123,91,.30) !important;
}

.balance-table thead tr:nth-child(2) th.sub-revenues,
.balance-table thead tr:nth-child(2) th.sub-ce-expenses {
  background: #f8f5fb !important;
  box-shadow: inset 0 3px 0 rgba(122,111,145,.30) !important;
}

#studentTable td:nth-child(1) .open-tx-popup,
#studentTable td:nth-child(1) button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  padding: 0;
  margin: 0 auto;
}

/* Description column: wrap + optional 2-line clamp */
#studentTable thead tr:last-child th:nth-child(2) {
  width: 780px !important;
  min-width: 780px !important;
  max-width: 780px !important;
  text-align: center !important;
}

#studentTable tbody td:nth-child(2) {
  width: 900px !important;
  min-width: 900px !important;
  max-width: 900px !important;
  white-space: normal !important;
  text-align: left !important;
  vertical-align: middle;
}

#studentTable tbody td:nth-child(2) .cell-text {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

/* Keep group headings centered (Assets, Liabilities, etc.) */
#studentTable thead tr:not(:last-child) th {
  text-align: center !important;
}

/* Bold only key rows */
#studentTable tr.opening-balance-row td,
#studentTable tr.closing-balance-row td,
#studentTable tr.sum-groups-row td,
#studentTable tr.profit-row td {
  font-weight: 700;
}

#studentTable tbody tr:not(.opening-balance-row):not(.closing-balance-row):not(.sum-groups-row):not(.profit-row) td {
  font-weight: 400;
}

/* StudentGame top controls */
.studentgame-controls .btn-large {
  background: #009682;
  color: #fff;
  font-weight: 700;
  font-size: 20px;
  padding: 18px 48px;
  border: none;
  border-radius: 14px;
  box-shadow: 0 10px 20px rgba(0,0,0,0.15);
  cursor: pointer;
  transition: transform 0.08s ease, filter 0.08s ease;
}

.studentgame-controls .btn-large:hover {
  filter: brightness(1.03);
  transform: translateY(-1px);
}

.studentgame-controls .btn-large:active { transform: translateY(0px); }

/* =========================
   Responsive
   ========================= */

@media (max-width: 600px) {
  th, td {
    font-size: 0.85rem;
    padding: 6px;
    text-align: left;
    min-width: 80px;
    white-space: nowrap;
  }
}


/* =========================
   FIX: Filter buttons consistent (left & right pages)
   ========================= */

.filter-buttons {
  position: absolute;
  top: 90px;
  right: 32px;
  display: flex;
  gap: 10px;
  z-index: 10;
}

.filter-buttons button,
.filter-buttons .btn {
  padding: 6px 14px;
  border-radius: 999px;
  border: 2px solid #009682;
  background: #ffffff;
  color: #009682;
  font-weight: 600;
}

.filter-buttons button.active,
.filter-buttons .btn.active {
  background: #009682;
  color: #ffffff;
}

/* =========================
   FIX: Opening balance numbers same weight as closing
   ========================= */

#businessTable .opening-row td:not(:first-child) {
  font-weight: 700 !important;
}

/* More space between header area and table */
#topActions {
  padding-bottom: 32px;
}

/* =========================
   Balance Table Header Colors
   ========================= */

.balance-table thead th {
  position: -webkit-sticky !important;
  position: sticky !important;
  background: #e3f8fb !important;
  color: #278878 !important;
  box-shadow: inset 0 -1px 0 #d7e6e8 !important;
  box-sizing: border-box !important;
  text-align: center !important;
  vertical-align: middle !important;
}

.balance-table thead tr:nth-child(1) th { top: 0 !important; }
.balance-table thead tr:nth-child(2) th { top: 48px !important; }
.balance-table thead tr:nth-child(3) th { top: 96px !important; }

.balance-table thead tr:nth-child(1) th,
.balance-table thead tr:nth-child(2) th {
  height: 48px !important;
  padding-top: 8px !important;
  padding-bottom: 8px !important;
}

.balance-table thead tr:nth-child(3) th {
  height: 64px !important;
  padding-top: 8px !important;
  padding-bottom: 8px !important;
}

.balance-table thead tr:nth-child(1) th.sheet-head {
  color: #ffffff !important;
  font-size: .82rem !important;
  font-weight: 850 !important;
  letter-spacing: .02em !important;
  text-transform: uppercase !important;
  border-right-color: rgba(255,255,255,.24) !important;
  box-shadow: inset 0 -1px 0 rgba(255,255,255,.18) !important;
}

.balance-table thead tr:nth-child(1) th.sheet-financial { background: #217f86 !important; }
.balance-table thead tr:nth-child(1) th.sheet-profit { background: #4b778d !important; }
.balance-table thead tr:nth-child(1) th.sheet-carbon { background: #387b5b !important; }
.balance-table thead tr:nth-child(1) th.sheet-ce-profit { background: #7a6f91 !important; }

.balance-table thead tr:nth-child(2) th.sub-head {
  background: #f6fbfb !important;
  color: #315f5a !important;
  font-size: .82rem !important;
  font-weight: 850 !important;
  border-bottom-color: #d5e5e7 !important;
  box-shadow: inset 0 3px 0 rgba(0,150,130,.28) !important;
}

.balance-table thead tr:nth-child(2) th.sub-liabilities,
.balance-table thead tr:nth-child(2) th.sub-expenses,
.balance-table thead tr:nth-child(2) th.sub-ce-liabilities {
  background: #f3f7fa !important;
  box-shadow: inset 0 3px 0 rgba(75,119,141,.30) !important;
}

.balance-table thead tr:nth-child(2) th.sub-carbon,
.balance-table thead tr:nth-child(2) th.sub-ce-assets,
.balance-table thead tr:nth-child(2) th.sub-offsets {
  background: #f3fbf7 !important;
  box-shadow: inset 0 3px 0 rgba(56,123,91,.30) !important;
}

.balance-table thead tr:nth-child(2) th.sub-revenues,
.balance-table thead tr:nth-child(2) th.sub-ce-expenses {
  background: #f8f5fb !important;
  box-shadow: inset 0 3px 0 rgba(122,111,145,.30) !important;
}

.balance-table thead tr:nth-child(3) th.account-head {
  background: #fbfdfd !important;
  color: #2e625d !important;
  font-size: .82rem !important;
  font-weight: 850 !important;
  letter-spacing: 0 !important;
  overflow: visible !important;
  padding-left: 6px !important;
  padding-right: 6px !important;
  text-align: center !important;
  vertical-align: middle !important;
}

/* =========================
   Balance Table Sticky Columns
   ========================= */

:root {
  --balance-index-col: 55px;
  --balance-desc-col-expanded: 620px;
  --balance-desc-col-collapsed: 104px;
  --balance-desc-col: var(--balance-desc-col-expanded);
  --balance-account-col: 92px;
  --visible-account-cols: 31;
}

.balance-table {
  border-collapse: separate;
  border-spacing: 0;
  table-layout: fixed;
  width: calc(var(--balance-index-col) + var(--balance-desc-col) + (var(--visible-account-cols) * var(--balance-account-col))) !important;
  min-width: calc(var(--balance-index-col) + var(--balance-desc-col) + (var(--visible-account-cols) * var(--balance-account-col))) !important;
}

.balance-table.tx-desc-collapsed {
  --balance-desc-col: var(--balance-desc-col-collapsed);
}

.balance-table .tx-desc-column-toggle {
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  width: auto !important;
  min-width: 58px !important;
  height: 30px !important;
  min-height: 30px !important;
  margin: 0 !important;
  padding: 0 12px !important;
  border: 1px solid rgba(0,150,130,0.28) !important;
  border-radius: 999px !important;
  background: #ffffff !important;
  color: #007969 !important;
  cursor: pointer;
  font: inherit !important;
  font-size: 12px !important;
  font-weight: 800 !important;
  line-height: 1 !important;
  box-shadow: none !important;
}

.balance-table .tx-desc-column-toggle:hover,
.balance-table .tx-desc-column-toggle:focus-visible {
  border-color: rgba(0,150,130,0.5) !important;
  background: #effaf8 !important;
  outline: none;
}

.balance-table.tx-desc-collapsed .tx-desc-label,
.balance-table.tx-desc-collapsed tbody td.tx-desc strong,
.balance-table.tx-desc-collapsed tbody td.tx-desc .cell-text,
.balance-table.tx-desc-collapsed tbody td.tx-desc .tx-date-pill,
.balance-table.tx-desc-collapsed tbody td.tx-desc .tx-row-content {
  display: none !important;
}

.balance-table.tx-desc-collapsed tbody td.tx-desc {
  padding: 8px !important;
  color: transparent !important;
  font-size: 0 !important;
  text-align: center !important;
}

.balance-table.tx-desc-collapsed tbody td.tx-desc button {
  color: initial;
}

.balance-table tbody td.tx-desc {
  overflow: hidden !important;
  white-space: normal !important;
}

.tx-row-content {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  min-width: 0;
  max-width: 100%;
}

.tx-row-description {
  display: -webkit-box;
  min-width: 0;
  max-width: 100%;
  overflow: hidden;
  overflow-wrap: anywhere;
  word-break: break-word;
  white-space: normal;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  line-height: 1.35;
}

.tx-row-content .tx-date-pill,
.tx-row-content button {
  flex: 0 0 auto;
}

.transaction-delete-confirm {
  position: fixed;
  inset: 0;
  z-index: 1000000;
  display: grid;
  place-items: center;
  padding: 20px;
}

.transaction-delete-confirm__backdrop {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  padding: 0;
  border: 0;
  background: rgba(15, 23, 42, .46);
  cursor: default;
}

.transaction-delete-confirm__dialog {
  position: relative;
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 14px 16px;
  width: min(460px, calc(100vw - 40px));
  padding: 24px;
  border: 1px solid rgba(15, 23, 42, .08);
  border-radius: 18px;
  background: #fff;
  box-shadow: 0 24px 64px rgba(15, 23, 42, .24);
}

.transaction-delete-confirm__icon {
  display: grid;
  place-items: center;
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: #fff1f1;
  color: #c62828;
}

.transaction-delete-confirm__icon .material-icons {
  font-size: 24px;
}

.transaction-delete-confirm__content h3 {
  margin: 0 0 6px;
  color: #172233;
  font-size: 1.08rem;
  line-height: 1.3;
}

.transaction-delete-confirm__content p {
  margin: 0;
  color: #64748b;
  line-height: 1.45;
}

.transaction-delete-confirm__description {
  display: -webkit-box;
  margin-top: 10px !important;
  overflow: hidden;
  overflow-wrap: anywhere;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  color: #334155 !important;
  font-weight: 700;
}

.transaction-delete-confirm__actions {
  grid-column: 1 / -1;
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 4px;
}

.transaction-delete-confirm__actions button {
  min-height: 40px;
  padding: 0 16px;
  border-radius: 10px;
  font: inherit;
  font-weight: 800;
  cursor: pointer;
}

.transaction-delete-confirm__cancel {
  border: 1px solid rgba(0, 150, 130, .32);
  background: #fff;
  color: #007969;
}

.transaction-delete-confirm__delete {
  border: 1px solid #c62828;
  background: #c62828;
  color: #fff;
}

.transaction-delete-confirm__cancel:hover,
.transaction-delete-confirm__cancel:focus-visible {
  background: #effaf8;
  outline: 3px solid rgba(0, 150, 130, .16);
}

.transaction-delete-confirm__delete:hover,
.transaction-delete-confirm__delete:focus-visible {
  background: #aa1f1f;
  outline: 3px solid rgba(198, 40, 40, .16);
}

@media (max-width: 520px) {
  .transaction-delete-confirm__dialog {
    padding: 20px;
  }

  .transaction-delete-confirm__actions {
    flex-direction: column-reverse;
  }

  .transaction-delete-confirm__actions button {
    width: 100%;
  }
}

.balance-table tbody tr {
  height: 58px;
}

.balance-table tbody td:not(:first-child):not(.tx-desc) {
  box-sizing: border-box;
  max-width: var(--balance-account-col);
  padding-left: 6px !important;
  padding-right: 6px !important;
  overflow: hidden !important;
  text-overflow: ellipsis;
  white-space: nowrap !important;
  font-size: .86rem;
  font-variant-numeric: tabular-nums;
}

.balance-table col.student-col-index { width: var(--balance-index-col) !important; }
.balance-table col.student-col-desc { width: var(--balance-desc-col) !important; }
.balance-table col.student-col-account { width: var(--balance-account-col) !important; }

.balance-table th:first-child,
.balance-table td:first-child {
  position: -webkit-sticky !important;
  position: sticky !important;
  left: 0 !important;
  background: #f7fafb !important;
  width: var(--balance-index-col) !important;
  min-width: var(--balance-index-col) !important;
  max-width: var(--balance-index-col) !important;
  z-index: 40 !important;
  border-right: 1px solid #ddd !important;
  box-sizing: border-box !important;
  padding-left: 0 !important;
  padding-right: 0 !important;
  text-align: center !important;
  vertical-align: middle !important;
}

.balance-table th:nth-child(2),
.balance-table td:nth-child(2) {
  position: -webkit-sticky !important;
  position: sticky !important;
  left: var(--balance-index-col) !important;
  background: #ffffff !important;
  width: var(--balance-desc-col) !important;
  min-width: var(--balance-desc-col) !important;
  max-width: var(--balance-desc-col) !important;
  z-index: 40 !important;
  border-right: 1px solid #ddd !important;
}

.balance-table thead th:first-child,
.balance-table thead th:nth-child(2) {
  z-index: 80 !important;
  background: #e3f8fb !important;
  color: #278878 !important;
  border-right: 1px solid #ddd !important;
}

.balance-table tbody tr:nth-child(even) td:first-child,
.balance-table tbody tr:nth-child(even) td:nth-child(2) {
  background: #f9fbfb !important;
}

.balance-table tbody tr:hover td:first-child,
.balance-table tbody tr:hover td:nth-child(2) {
  background: #eef8f6 !important;
}

/* --- CSS moved from testKnowledge.php --- */
.knowledge-page {
  height: calc(100vh - 70px);
  background: #f5f8f8;
  padding: 18px 14px 22px;
  overflow: hidden;
  box-sizing: border-box;
}

.knowledge-shell {
  width: min(1880px, 100%);
  height: 100%;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
}

.knowledge-head {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 22px;
  margin-bottom: 16px;
}

.knowledge-head h1 {
  margin: 0;
  color: #172233;
  font-size: 2rem;
  line-height: 1.15;
  font-weight: 800;
}

.knowledge-head p {
  margin: 6px 0 0;
  color: #5f6f7d;
  font-size: 1rem;
}

.knowledge-tabs {
  display: inline-flex;
  gap: 8px;
  padding: 6px;
  border: 1px solid rgba(0,150,130,0.2);
  border-radius: 16px;
  background: #ffffff;
  box-shadow: 0 10px 26px rgba(15,23,42,0.08);
}

.knowledge-tab {
  border: 0;
  border-radius: 12px;
  background: transparent;
  color: #009682;
  cursor: pointer;
  font-size: 0.95rem;
  font-weight: 800;
  min-height: 40px;
  padding: 0 16px;
  white-space: nowrap;
}

.knowledge-tab.active {
  background: #009682;
  color: #ffffff;
}

.knowledge-frame-panel {
  display: none;
  flex: 1;
  height: auto;
  min-height: 0;
  border: 1px solid rgba(15,23,42,0.12);
  border-radius: 8px;
  overflow: hidden;
  background: #ffffff;
}

.knowledge-frame-panel.active {
  display: block;
}

.knowledge-frame-panel iframe {
  width: 100%;
  height: 100%;
  border: 0;
  display: block;
  background: #ffffff;
}

.knowledge-builder-panel.active {
  display: block;
  overflow: hidden;
}

.challenge-builder {
  height: 100%;
  display: grid;
  grid-template-columns: minmax(310px, 380px) minmax(0, 1fr);
  background: #f8fbfb;
}

.builder-sidebar,
.builder-editor {
  min-height: 0;
  overflow: auto;
}

.builder-sidebar {
  border-right: 1px solid #dfe8ea;
  padding: 22px;
  background: #ffffff;
}

.builder-kicker {
  display: inline-flex;
  align-items: center;
  min-height: 30px;
  padding: 0 11px;
  border-radius: 999px;
  background: rgba(0,150,130,0.1);
  color: #007969;
  font-size: .78rem;
  font-weight: 900;
  text-transform: uppercase;
  letter-spacing: .04em;
}

.builder-sidebar h2,
.builder-editor h3 {
  margin: 12px 0 0;
  color: #172233;
  font-weight: 850;
  line-height: 1.15;
}

.builder-sidebar h2 {
  font-size: 1.55rem;
}

.builder-sidebar p {
  margin: 8px 0 18px;
  color: #5f6f7d;
  line-height: 1.45;
}

.builder-actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
  margin-bottom: 14px;
}

.builder-btn {
  min-height: 38px;
  border: 1px solid rgba(0,150,130,0.26);
  border-radius: 12px;
  background: #ffffff;
  color: #007969;
  cursor: pointer;
  font: inherit;
  font-size: .88rem;
  font-weight: 850;
  padding: 0 13px;
  transition: background .15s ease, color .15s ease, transform .08s ease, border-color .15s ease;
}

.builder-btn:hover {
  background: rgba(0,150,130,0.08);
  border-color: rgba(0,150,130,0.42);
}

.builder-btn:active {
  transform: translateY(1px);
}

.builder-btn.primary {
  background: #009682;
  border-color: #009682;
  color: #ffffff;
  box-shadow: 0 10px 24px rgba(0,150,130,0.18);
}

.builder-actions .builder-btn.primary {
  grid-column: span 2;
}

.builder-actions .builder-btn.assessment {
  grid-column: span 2;
  background: #172233;
  border-color: #172233;
  color: #ffffff;
  box-shadow: 0 10px 24px rgba(23,34,51,0.16);
}

.builder-actions .builder-btn.assessment:hover {
  background: #223149;
  border-color: #223149;
}

.builder-actions .builder-btn.assessment.is-active {
  background: #fff7e6;
  border-color: rgba(205,130,22,0.5);
  color: #9a650d;
  box-shadow: none;
}

.builder-btn.subtle {
  color: #425466;
  border-color: #d7e2e2;
}

.builder-btn.danger {
  color: #b73535;
  border-color: rgba(183,53,53,0.24);
}

.builder-status {
  min-height: 24px;
  margin-bottom: 10px;
  color: #5f6f7d;
  font-size: .85rem;
  font-weight: 700;
}

.builder-status.ok {
  color: #007969;
}

.builder-status.error {
  color: #b73535;
}

.builder-share-card {
  display: grid;
  gap: 6px;
  margin: 2px 0 14px;
  padding: 12px;
  border: 1px solid rgba(0,150,130,0.2);
  border-radius: 10px;
  background: linear-gradient(180deg, #f7fcfb 0%, #ffffff 100%);
}

.builder-share-card[hidden] {
  display: none;
}

.builder-share-label {
  color: #425466;
  font-size: .72rem;
  font-weight: 900;
  letter-spacing: .04em;
  text-transform: uppercase;
}

.builder-share-code {
  justify-self: start;
  border: 1px solid rgba(0,150,130,0.28);
  border-radius: 10px;
  background: #ffffff;
  color: #007969;
  cursor: pointer;
  font: inherit;
  font-size: 1.05rem;
  font-weight: 950;
  letter-spacing: .08em;
  padding: 7px 12px;
}

.builder-share-code:hover {
  background: rgba(0,150,130,0.08);
}

.builder-share-mode {
  justify-self: start;
  border-radius: 999px;
  background: #fff2d8;
  color: #9a650d;
  font-size: .72rem;
  font-weight: 900;
  letter-spacing: .02em;
  padding: 5px 9px;
}

.builder-share-mode[hidden] {
  display: none;
}

.builder-share-hint {
  color: #6b7a88;
  font-size: .76rem;
  font-weight: 700;
  line-height: 1.35;
}

.builder-sheet-name {
  margin: 16px 0 14px;
}

.builder-sheet-name input {
  width: 100%;
  height: 40px;
  border: 1px solid #d7e2e2;
  border-radius: 8px;
  background: #ffffff;
  color: #172233;
  font: inherit;
  font-weight: 750;
  padding: 0 12px;
  outline: none;
}

.builder-sheet-name input:focus {
  border-color: #009682;
  box-shadow: 0 0 0 3px rgba(0,150,130,0.12);
}

.builder-sheet-drawer {
  margin: 6px 0 14px;
  border: 1px solid #dfe8ea;
  border-radius: 8px;
  background: #f8fbfb;
  overflow: hidden;
}

.builder-sheet-drawer summary {
  cursor: pointer;
  padding: 11px 12px;
  color: #007969;
  font-size: .88rem;
  font-weight: 900;
  list-style-position: inside;
}

.builder-sheet-list {
  display: grid;
  gap: 8px;
  max-height: 230px;
  overflow: auto;
  padding: 0 10px 10px;
}

.builder-sheet-empty {
  padding: 8px 2px;
  color: #6b7a88;
  font-size: .84rem;
  font-weight: 700;
}

.builder-sheet-card {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto auto;
  gap: 8px;
  align-items: center;
  border: 1px solid #dfe8ea;
  border-radius: 8px;
  background: #ffffff;
  padding: 9px;
}

.builder-sheet-card.active {
  border-color: #009682;
  box-shadow: inset 3px 0 0 #009682;
}

.builder-sheet-main {
  min-width: 0;
  border: 0;
  background: transparent;
  color: #172233;
  cursor: pointer;
  font: inherit;
  padding: 0;
  text-align: left;
}

.builder-sheet-title {
  display: block;
  overflow: hidden;
  font-size: .88rem;
  font-weight: 850;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.builder-sheet-meta {
  display: block;
  margin-top: 2px;
  color: #6b7a88;
  font-size: .72rem;
  font-weight: 750;
}

.builder-sheet-code {
  border: 1px solid rgba(0,150,130,0.22);
  border-radius: 8px;
  background: #f7fcfb;
  color: #007969;
  cursor: pointer;
  font: inherit;
  font-size: .72rem;
  font-weight: 950;
  letter-spacing: .06em;
  padding: 7px 8px;
  white-space: nowrap;
}

.builder-sheet-code:hover {
  background: rgba(0,150,130,0.1);
}

.builder-sheet-delete {
  width: 32px;
  height: 32px;
  border: 1px solid rgba(183,53,53,0.24);
  border-radius: 8px;
  background: #fff;
  color: #b73535;
  cursor: pointer;
  font-size: 18px;
  font-weight: 900;
  line-height: 1;
}

.builder-sheet-delete:hover {
  background: #fff5f5;
}

.builder-row-list {
  display: grid;
  gap: 8px;
}

.builder-row-card {
  width: 100%;
  display: grid;
  grid-template-columns: 42px minmax(0, 1fr);
  gap: 10px;
  align-items: center;
  min-height: 58px;
  border: 1px solid #dfe8ea;
  border-radius: 8px;
  background: #ffffff;
  color: #1f2d3d;
  cursor: pointer;
  padding: 8px 10px;
  text-align: left;
  overflow: hidden;
}

.builder-row-card:hover {
  border-color: rgba(0,150,130,0.42);
  background: #f5fbfa;
}

.builder-row-card.active {
  border-color: #009682;
  background: rgba(0,150,130,0.08);
  box-shadow: inset 3px 0 0 #009682;
}

.builder-row-number {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 34px;
  height: 34px;
  border-radius: 10px;
  background: #eff6f6;
  color: #007969;
  font-weight: 900;
}

.builder-row-text {
  min-width: 0;
  overflow: hidden;
}

.builder-row-name {
  display: block;
  max-width: 100%;
  overflow: hidden;
  color: #172233;
  font-size: .9rem;
  font-weight: 850;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.builder-row-meta {
  margin-top: 2px;
  color: #6b7a88;
  font-size: .75rem;
  font-weight: 750;
}

.builder-editor {
  padding: 22px;
}

.builder-editor-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 16px;
  margin-bottom: 18px;
}

.builder-step-label {
  color: #007969;
  font-size: .8rem;
  font-weight: 900;
  text-transform: uppercase;
  letter-spacing: .04em;
}

.builder-editor h3 {
  font-size: 1.35rem;
}

.builder-field {
  display: grid;
  gap: 8px;
  margin-bottom: 18px;
}

.builder-field span,
.builder-account-section h4 {
  color: #425466;
  font-size: .82rem;
  font-weight: 900;
  text-transform: uppercase;
  letter-spacing: .035em;
}

.builder-field textarea,
.builder-field input[type="date"] {
  min-height: 92px;
  resize: vertical;
  border: 1px solid #d7e2e2;
  border-radius: 8px;
  background: #ffffff;
  color: #172233;
  font: inherit;
  line-height: 1.45;
  padding: 12px 14px;
  outline: none;
}

.builder-field input[type="date"] {
  min-height: 44px;
  height: 44px;
  resize: none;
  box-sizing: border-box;
}

.builder-field textarea:focus,
.builder-field input[type="date"]:focus,
.builder-account-input input:focus {
  border-color: #009682;
  box-shadow: 0 0 0 3px rgba(0,150,130,0.12);
}

.builder-account-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(260px, 1fr));
  gap: 14px;
}

.builder-account-section {
  border: 1px solid #dfe8ea;
  border-radius: 8px;
  background: #ffffff;
  overflow: hidden;
}

.builder-account-section h4 {
  margin: 0;
  padding: 12px 14px;
  background: #eef7f7;
  color: #007969;
}

.builder-account-fields {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(112px, 1fr));
  gap: 10px;
  padding: 14px;
}

.builder-account-input {
  display: grid;
  gap: 6px;
}

.builder-account-input label {
  color: #425466;
  font-size: .78rem;
  font-weight: 850;
}

.builder-account-input input {
  width: 100%;
  height: 36px;
  border: 1px solid #d7e2e2;
  border-radius: 8px;
  background: #ffffff;
  color: #172233;
  font: inherit;
  font-size: .9rem;
  font-variant-numeric: tabular-nums;
  padding: 0 10px;
  outline: none;
}

@media (max-width: 760px) {
  .knowledge-page {
    padding: 14px;
  }

  .knowledge-head {
    align-items: stretch;
    flex-direction: column;
  }

  .knowledge-tabs {
    width: 100%;
    overflow-x: auto;
  }

  .knowledge-tab {
    flex: 1;
    padding: 0 10px;
  }

  .knowledge-frame-panel {
    height: calc(100vh - 240px);
  }

  .challenge-builder {
    grid-template-columns: 1fr;
  }

  .builder-sidebar {
    max-height: 42%;
    border-right: 0;
    border-bottom: 1px solid #dfe8ea;
  }

  .builder-account-grid {
    grid-template-columns: 1fr;
  }
}


/* --- Sticky CSS from studentGame.php --- */
.balance-table thead tr:nth-child(-n+2) th.sticky-index-head,
.balance-table thead tr:nth-child(-n+2) th.sticky-desc-head {
  background: #ffffff !important;
  border-color: transparent !important;
  box-shadow: none !important;
}

.balance-table thead tr:nth-child(-n+2) th.sticky-desc-head {
  border-right: 1px solid #d9e5e7 !important;
}

.balance-table thead tr:nth-child(3) th.sticky-index-head,
.balance-table thead tr:nth-child(3) th.tx-desc {
  border-top: 1px solid #dfe8ea !important;
  background: #ffffff !important;
  text-align: center !important;
  vertical-align: middle !important;
}

.balance-table thead tr:nth-child(3) th.sticky-index-head {
  padding-left: 6px !important;
  padding-right: 6px !important;
}

.balance-table thead tr:nth-child(3) th.tx-desc {
  padding-left: 12px !important;
  padding-right: 12px !important;
}

.balance-table thead .tx-desc-head-content {
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  gap: 12px !important;
  min-height: 30px;
  width: 100%;
  text-align: center !important;
}

/* Spreadsheet behavior: fixed left description column + fixed multi-row header. */
.table-scroll-wrapper {
  isolation: isolate !important;
  overflow: auto !important;
  height: calc(100dvh - 72px) !important;
  max-height: calc(100dvh - 72px) !important;
}

.balance-table thead th {
  position: -webkit-sticky !important;
  position: sticky !important;
  z-index: 90 !important;
  background: #e3f8fb !important;
  background-clip: padding-box !important;
}

.balance-table thead tr:nth-child(1) th {
  top: 0 !important;
}

.balance-table thead tr:nth-child(2) th {
  top: 48px !important;
}

.balance-table thead tr:nth-child(3) th {
  top: 96px !important;
}

.balance-table th.sticky-index-head,
.balance-table td:first-child {
  position: -webkit-sticky !important;
  position: sticky !important;
  left: 0 !important;
  z-index: 100 !important;
  background: #f7fafb !important;
  background-clip: padding-box !important;
}

.balance-table th.tx-desc,
.balance-table td.tx-desc {
  position: -webkit-sticky !important;
  position: sticky !important;
  left: var(--balance-index-col) !important;
  z-index: 100 !important;
  background: #ffffff !important;
  background-clip: padding-box !important;
  box-shadow: 1px 0 0 #d9e5e7, 12px 0 18px -18px rgba(15, 23, 42, 0.35) !important;
}

.balance-table thead th.sticky-index-head,
.balance-table thead th.tx-desc {
  z-index: 160 !important;
}

.balance-table thead tr:nth-child(1) th.sticky-index-head,
.balance-table thead tr:nth-child(1) th.tx-desc {
  top: 0 !important;
}

.balance-table thead tr:nth-child(2) th.sticky-index-head,
.balance-table thead tr:nth-child(2) th.tx-desc {
  top: 48px !important;
}

.balance-table thead tr:nth-child(3) th.sticky-index-head,
.balance-table thead tr:nth-child(3) th.tx-desc {
  top: 96px !important;
}

.balance-table tbody tr:nth-child(even) td.tx-desc,
.balance-table tbody tr:nth-child(even) td:first-child {
  background: #f9fbfb !important;
}

.balance-table tbody tr:hover td.tx-desc,
.balance-table tbody tr:hover td:first-child {
  background: #eef8f6 !important;
}

.balance-table tbody tr.opening-balance-row td:first-child,
.balance-table tbody tr.closing-balance-row td:first-child,
.balance-table tbody tr.sum-groups-row td:first-child,
.balance-table tbody tr.profit-row td:first-child,
.balance-table tbody tr.opening-balance-row td.tx-desc,
.balance-table tbody tr.closing-balance-row td.tx-desc,
.balance-table tbody tr.sum-groups-row td.tx-desc,
.balance-table tbody tr.profit-row td.tx-desc,
.balance-table tbody tr.opening-balance-row td.tx-desc strong,
.balance-table tbody tr.closing-balance-row td.tx-desc strong,
.balance-table tbody tr.sum-groups-row td.tx-desc strong,
.balance-table tbody tr.profit-row td.tx-desc strong {
  font-weight: 400 !important;
}

.balance-table thead tr:nth-child(3) th {
  max-width: 100px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.account-header-tooltip {
  position: fixed;
  left: 0;
  top: 0;
  z-index: 10000;
  max-width: 220px;
  padding: 8px 10px;
  border-radius: 8px;
  background: #172233;
  color: #ffffff;
  font-size: .76rem;
  font-weight: 750;
  line-height: 1.25;
  text-align: center;
  box-shadow: 0 10px 24px rgba(15,23,42,.18);
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
  transform: translate(-50%, 4px);
  transition: opacity .12s ease, transform .12s ease, visibility .12s ease;
}

.account-header-tooltip.is-visible {
  opacity: 1;
  visibility: visible;
  transform: translate(-50%, 0);
}

/* Hide/Show Columns UI */
.column-visibility-control {
  position: relative;
  display: inline-flex;
  align-items: center;
}

.column-visibility-toggle,
.columns-show-all-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 38px;
  padding: 0 14px;
  border: 1px solid rgba(0,150,130,0.35);
  border-radius: 999px;
  background: #ffffff;
  color: #007969;
  cursor: pointer;
  font: inherit;
  font-size: .86rem;
  font-weight: 850;
  line-height: 1;
}

.columns-show-all-button {
  min-width: 82px;
}

.column-visibility-toggle:hover,
.column-visibility-toggle:focus,
.columns-show-all-button:hover,
.columns-show-all-button:focus {
  background: rgba(0,150,130,0.08);
  border-color: rgba(0,150,130,0.52);
  outline: none;
}

.column-visibility-toggle::after {
  content: "⌄";
  font-size: .92rem;
  line-height: 1;
  transform: translateY(-1px);
}

.column-visibility-toggle[aria-expanded="true"]::after {
  transform: rotate(180deg);
}

.hidden-columns-panel {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  z-index: 300;
  display: none;
  width: min(360px, 78vw);
  max-height: 360px;
  overflow: auto;
  padding: 12px;
  border: 1px solid #d7e2e2;
  border-radius: 12px;
  background: #ffffff;
  box-shadow: 0 18px 42px rgba(15,23,42,.16);
}

.hidden-columns-panel.is-open {
  display: block;
}

.hidden-columns-empty {
  color: #6b7a88;
  font-size: .84rem;
  font-weight: 750;
  line-height: 1.35;
}

.hidden-columns-grid {
  display: grid;
  gap: 8px;
}

.hidden-column-chip {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 10px;
  align-items: center;
  min-height: 40px;
  padding: 8px 9px;
  border: 1px solid #dfe8ea;
  border-radius: 8px;
  background: #f8fbfb;
}

.hidden-column-name {
  min-width: 0;
  overflow: hidden;
  color: #172233;
  font-size: .84rem;
  font-weight: 850;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.hidden-column-show,
.hidden-columns-show-all {
  min-height: 30px;
  border: 1px solid rgba(0,150,130,0.28);
  border-radius: 999px;
  background: #ffffff;
  color: #007969;
  cursor: pointer;
  font: inherit;
  font-size: .78rem;
  font-weight: 850;
  padding: 0 10px;
}

.hidden-columns-show-all {
  width: 100%;
  margin-top: 10px;
}

.account-head-content {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  min-width: 0;
  min-height: 30px;
  padding: 0 4px;
}

.account-head-label {
  display: block;
  min-width: 0;
  max-width: 100%;
  overflow: hidden;
  text-overflow: ellipsis;
}

.account-head-actions {
  position: absolute;
  top: 50%;
  right: -6px;
  z-index: 4;
  display: inline-flex;
  flex-direction: column;
  align-items: center;
  gap: 3px;
  transform: translateY(-50%);
}

.account-head-actions button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 18px;
  height: 18px;
  padding: 0;
  border: 1px solid rgba(0,150,130,.2);
  border-radius: 6px;
  background: rgba(255,255,255,.94);
  color: #007969;
  cursor: pointer;
  box-shadow: 0 2px 6px rgba(15,23,42,.08);
  opacity: .7;
  transition: opacity .15s ease, background .15s ease, border-color .15s ease, transform .15s ease;
}

.account-head-actions button .material-icons {
  font-size: 13px;
}

.account-head-actions button:hover,
.account-head-actions button:focus-visible {
  opacity: 1;
  transform: scale(1.06);
  outline: none;
}

.account-head-actions .account-delete-btn {
  border-color: rgba(198,40,40,.18);
  background: #fff8f8;
  color: #c62828;
}

.account-head-actions .account-delete-btn:hover,
.account-head-actions .account-delete-btn:focus-visible {
  border-color: rgba(198,40,40,.38);
  background: #fff1f1;
}

.account-head-actions .account-column-hide:hover,
.account-head-actions .account-column-hide:focus-visible {
  border-color: rgba(0,150,130,.46);
  background: #f0faf8;
}

#hiddenColumnCount {
  display: none;
  align-items: center;
  justify-content: center;
  min-width: 20px;
  height: 20px;
  border-radius: 999px;
  background: rgba(0,150,130,0.12);
  color: #007969;
  font-size: .72rem;
  font-weight: 900;
}

#hiddenColumnCount.has-hidden {
  display: inline-flex;
}

<?php
// Session and shared layout
session_start(); 
require_once 'auth_guard.php';
require_once 'StudentGame_Check.php';
$pageIsEmbedded = isset($_GET['embedded']) && $_GET['embedded'] === '1';
$isBasicExample = isset($_GET['mode']) && $_GET['mode'] === 'basic';
$isCustomGame = isset($_GET['custom']) && $_GET['custom'] === '1';
$referenceData = getStudentGameReferenceData();
include 'templates/header.php';
?>

<script>
<?php readfile(__DIR__ . '/excel-utils.js'); ?>
</script>

<!-- Controls -->
<div class="knowledge-table-toolbar"<?php echo $pageIsEmbedded ? ' data-hoist-toolbar="1" style="display:none;"' : ''; ?>>
  <div class="toolbar-primary-actions">
    <?php if ($isBasicExample): ?>
      <span class="toolbar-note">Instructor example</span>
    <?php else: ?>
      <button class="btn-large sg-btn" id="checkBookingsBtn">Check my bookings</button>
      <button class="btn-large sg-btn" id="showSolutionBtn">Show instructor solutions</button>
      <button type="button" class="btn-large sg-btn outline" id="exportStudentGameXlsxBtn">Export XLSX</button>
      <button type="button" class="btn-large sg-btn assessment-submit is-hidden" id="assessmentSubmitBtn">Submit challenge</button>
      <button type="button" class="btn-large sg-btn outline assessment-leaderboard" id="assessmentLeaderboardBtn">Leaderboard</button>
      <button type="button" class="btn-large sg-btn outline assessment-solution is-hidden" id="assessmentSolutionBtn">Show solution</button>
      <div class="challenge-code-control">
        <button type="button" class="challenge-code-trigger" id="challengeCodeTrigger" aria-expanded="false" aria-controls="challengeCodeLoader">Load challenge</button>
        <form class="challenge-code-loader" id="challengeCodeLoader" autocomplete="off">
          <label for="challengeCodeInput">Game code</label>
          <div class="challenge-code-row">
            <input id="challengeCodeInput" type="text" placeholder="ABC12345" maxlength="16" aria-label="Game code">
            <button type="submit">Load</button>
          </div>
        </form>
      </div>
      <?php if ($isCustomGame): ?>
        <span class="toolbar-note custom-note" id="customChallengeNote">Custom challenge</span>
      <?php else: ?>
        <span class="toolbar-note custom-note is-hidden" id="customChallengeNote"></span>
      <?php endif; ?>
    <?php endif; ?>
    <div class="feedback-legend" id="bookingFeedbackLegend" aria-live="polite"></div>
    <div class="column-visibility-control">
      <button type="button" class="column-visibility-toggle" id="columnVisibilityToggle" aria-expanded="false" aria-controls="hiddenColumnsPanel">
        Columns <span id="hiddenColumnCount"></span>
      </button>
      <div class="hidden-columns-panel" id="hiddenColumnsPanel" aria-label="Hidden columns"></div>
    </div>
    <button type="button" class="columns-show-all-button" id="showAllColumnsBtn" title="Show all columns" style="display:none;">Show all</button>
  </div>
  
  <div class="toolbar-filter-actions">
    <div id="viewFilter">
      <button type="button" id="filterFinancial" class="mode-btn">Financial</button>
      <button type="button" id="filterCarbon" class="mode-btn">Carbon</button>
      <button type="button" id="filterAll" class="mode-btn is-active">All</button>
    </div>
  </div>
</div>

<style>
<?php if ($pageIsEmbedded): ?>
html,
body {
  height: 100%;
  overflow: hidden;
}

.main-content {
  height: 100%;
}

.table-scroll-wrapper {
  height: 100dvh !important;
  max-height: 100dvh !important;
}
<?php endif; ?>

/* === UI STYLE (match Build Your World) === */
:root {
  --student-index-col: var(--balance-index-col);
  --student-desc-col-expanded: var(--balance-desc-col-expanded);
  --student-desc-col-collapsed: var(--balance-desc-col-collapsed);
  --student-desc-col: var(--student-desc-col-expanded);
  --student-account-col: var(--balance-account-col);
}

.sg-btn{
  background:#009682;
  color:#fff;
  border:none;
  height:44px !important;
  min-height:44px !important;
  max-height:44px !important;
  padding:0 20px !important;
  border-radius:14px;
  font-weight:600;
  font-size:15px !important;
  line-height:1 !important;
  cursor:pointer;
  box-shadow:0 6px 18px rgba(0,0,0,0.12);
  transition:all .2s ease;
  box-sizing:border-box;
  white-space:nowrap;
}
/* Text exakt mittig */
.sg-btn,
.mode-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    line-height: 1;
}
.sg-btn:hover{background:#009682; transform:translateY(-1px);}
.sg-btn.outline {
  background: #ffffff;
  color: #007969;
  border: 1px solid rgba(0,150,130,0.32);
  box-shadow: none;
}
.sg-btn.outline:hover {
  background: rgba(0,150,130,0.08);
}

.sg-btn.assessment-submit {
  background: #172233;
  border: 1px solid #172233;
  color: #ffffff;
}

.sg-btn.assessment-submit:hover {
  background: #223149;
}

.sg-btn.assessment-leaderboard,
.sg-btn.assessment-solution {
  min-width: 112px;
}

.is-hidden {
  display: none !important;
}

body.assessment-mode #checkBookingsBtn,
body.assessment-mode #showSolutionBtn,
body.assessment-mode .row-solution-btn {
  display: none !important;
}

#studentTable.assessment-locked .open-tx-popup,
#studentTable.assessment-locked .row-solution-btn,
#studentTable.assessment-locked .student-cell-delete {
  opacity: .45;
  pointer-events: none;
}

.assessment-modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 2000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 22px;
  background: rgba(23,34,51,0.38);
  backdrop-filter: blur(8px);
}

.assessment-modal-backdrop.is-hidden {
  display: none !important;
}

.assessment-modal {
  width: min(520px, 100%);
  border: 1px solid rgba(0,150,130,0.18);
  border-radius: 18px;
  background: #ffffff;
  box-shadow: 0 28px 70px rgba(23,34,51,0.24);
  padding: 28px;
  text-align: center;
}

.assessment-modal-kicker {
  color: #007969;
  font-size: .78rem;
  font-weight: 900;
  letter-spacing: .08em;
  text-transform: uppercase;
}

.assessment-modal h2 {
  margin: 8px 0 6px;
  color: #172233;
  font-size: 1.75rem;
  line-height: 1.15;
}

.assessment-modal p {
  margin: 0;
  color: #5f6f7d;
  font-weight: 700;
}

.assessment-score {
  margin: 18px auto 8px;
  color: #172233;
  font-size: 3.25rem;
  font-weight: 950;
  line-height: 1;
}

.assessment-stars {
  display: flex;
  justify-content: center;
  gap: 10px;
  margin: 10px 0 16px;
}

.assessment-star {
  color: #cbd8d6;
  font-size: 2.35rem;
  line-height: 1;
  text-shadow: 0 2px 0 rgba(23,34,51,0.04);
}

.assessment-star.filled {
  color: #f2b84b;
  text-shadow: 0 4px 12px rgba(205,130,22,0.28);
}

.assessment-modal-actions {
  display: flex;
  justify-content: center;
  gap: 10px;
  margin-top: 22px;
  flex-wrap: wrap;
}

.assessment-modal-actions button {
  min-height: 40px;
  border: 1px solid rgba(0,150,130,0.34);
  border-radius: 12px;
  background: #ffffff;
  color: #007969;
  cursor: pointer;
  font: inherit;
  font-weight: 850;
  padding: 0 16px;
}

.assessment-modal-actions button.primary {
  background: #009682;
  border-color: #009682;
  color: #ffffff;
}

.leaderboard-list {
  display: grid;
  gap: 8px;
  margin-top: 18px;
  text-align: left;
}

.leaderboard-row {
  display: grid;
  grid-template-columns: 44px 38px minmax(0, 1fr) auto;
  align-items: center;
  gap: 10px;
  min-height: 46px;
  border: 1px solid #dfe8ea;
  border-radius: 12px;
  background: #f7fbfa;
  padding: 8px 12px;
  color: #172233;
  font-weight: 850;
}

.leaderboard-row.current {
  border-color: rgba(0,150,130,0.45);
  background: rgba(0,150,130,0.08);
}

.leaderboard-rank {
  color: #007969;
}

.leaderboard-avatar {
  display: block;
  width: 34px;
  height: 34px;
  border-radius: 50%;
  object-fit: cover;
  background: #eef7f6;
  box-shadow: 0 4px 10px rgba(17, 24, 39, 0.14);
}

.leaderboard-name {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.leaderboard-score {
  color: #007969;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

#viewFilter .mode-btn{
  background:#ffffff;
  color:#009682;
  border:2px solid #009682;
  height:38px !important;
  min-height:38px !important;
  max-height:38px !important;
  padding:0 18px !important;
  border-radius:999px;
  font-size:.86rem !important;
  font-weight:600;
  line-height:1 !important;
  box-shadow: none;
  cursor:pointer;
  transition:all .2s ease;
  box-sizing:border-box;
}
#viewFilter .mode-btn:hover{background:rgba(0,150,130,0.1);}

/* StudentGame uses .is-active in JS -> style it like active pill */
#viewFilter .mode-btn.is-active{
  background:#009682;
  color:#fff;
}

/* View filter */
/* View filter */
#viewFilter{
  display: inline-flex !important;
  gap: 8px !important;
  align-items: center !important;
  padding: 0 !important;
  border-radius: 999px !important;
  white-space: nowrap;
  margin-left: 0;
}
#viewFilter button{
  font: inherit;
  font-size: .86rem !important;
  font-weight: 600;
  line-height: 1 !important;
  height: 38px !important;
  min-height: 38px !important;
  max-height: 38px !important;
  padding: 0 18px !important;
  border-radius: 999px;
  border: 2px solid #009682;
  background: #ffffff;
  color: #009682;
  cursor: pointer;
  transition: transform .05s ease, background .15s ease, color .15s ease;
  box-sizing: border-box;
}
#viewFilter button:hover{ background: rgba(0,150,130,0.08); }
#viewFilter button:active{ transform: translateY(1px); }
#viewFilter button.is-active{
  background: #009682;
  color: #ffffff;
  border-color: #009682;
}
@media (max-width: 600px){
  #viewFilter{ right: auto !important; padding: 0 !important; }
  #viewFilter button{ padding: 7px 10px; }
}


.knowledge-table-toolbar{
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  margin: 15px 0 25px !important;
  height: auto !important;
  min-height: 44px !important;
  max-height: none !important;
  padding: 0 !important;
  background: transparent !important;
  border: 0 !important;
  border-radius: 0 !important;
  box-shadow: none !important;
  outline: 0 !important;
  box-sizing: border-box;
}

.toolbar-primary-actions {
  display: flex;
  align-items: center;
  justify-content: flex-start;
  gap: 10px;
  flex: 0 1 auto;
  min-width: 0;
}

.toolbar-filter-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 10px;
  flex: 0 0 auto;
  min-width: 0;
  margin-left: auto;
}



.challenge-code-control {
  position: relative;
  display: inline-flex;
  align-items: center;
}

.challenge-code-trigger {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 44px;
  padding: 0 16px;
  border: 1px solid rgba(0,150,130,0.32);
  border-radius: 14px;
  background: #ffffff;
  color: #007969;
  cursor: pointer;
  font: inherit;
  font-size: .9rem;
  font-weight: 850;
  line-height: 1;
  box-shadow: 0 6px 16px rgba(15,23,42,0.06);
}

.challenge-code-trigger:hover,
.challenge-code-trigger[aria-expanded="true"] {
  background: rgba(0,150,130,0.08);
  border-color: rgba(0,150,130,0.48);
}

.challenge-code-loader {
  position: absolute;
  top: calc(100% + 10px);
  left: 0;
  z-index: 320;
  display: none;
  width: 278px;
  padding: 14px;
  border: 1px solid #d7e2e2;
  border-radius: 12px;
  background: #ffffff;
  box-shadow: 0 20px 44px rgba(15,23,42,0.18);
  box-sizing: border-box;
}

.challenge-code-loader.is-open {
  display: block;
}

.challenge-code-loader::before {
  content: "";
  position: absolute;
  top: -6px;
  left: 28px;
  width: 12px;
  height: 12px;
  border-left: 1px solid #d7e2e2;
  border-top: 1px solid #d7e2e2;
  background: #ffffff;
  transform: rotate(45deg);
}

.challenge-code-loader label {
  display: block;
  margin-bottom: 8px;
  color: #425466;
  font-size: .76rem;
  font-weight: 900;
  letter-spacing: .035em;
  line-height: 1;
  text-transform: uppercase;
}

.challenge-code-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 8px;
}

.challenge-code-loader input {
  width: 100%;
  height: 38px;
  border: 1px solid #d7e2e2;
  border-radius: 9px;
  background: #f8fbfb;
  color: #172233;
  font: inherit;
  font-size: .9rem;
  font-weight: 900;
  letter-spacing: .05em;
  padding: 0 10px;
  outline: none;
  text-transform: uppercase;
}

.challenge-code-loader input::placeholder {
  color: #9aa6b2;
  font-weight: 800;
}

.challenge-code-loader input:focus {
  border-color: #009682;
  box-shadow: 0 0 0 3px rgba(0,150,130,0.12);
}

.challenge-code-loader button {
  height: 38px;
  border: 0;
  border-radius: 9px;
  background: #009682;
  color: #ffffff;
  cursor: pointer;
  font: inherit;
  font-size: .82rem;
  font-weight: 900;
  padding: 0 14px;
}

.challenge-code-loader button:hover {
  background: #007f70;
}

@media (max-width: 1180px) {
  .knowledge-table-toolbar {
    height: auto;
    min-height: 44px;
    max-height: none;
    align-items: flex-start;
    flex-wrap: wrap;
  }

  .toolbar-primary-actions,
  .toolbar-filter-actions {
    flex-wrap: wrap;
  }

  .toolbar-filter-actions {
    justify-content: flex-start;
  }
}

@media (max-width: 760px) {
  .challenge-code-control {
    width: 100%;
  }

  .challenge-code-trigger {
    width: 100%;
  }

  .challenge-code-loader {
    width: min(100%, 320px);
  }
}

.feedback-legend {
  display: none;
  align-items: center;
  gap: 10px;
  margin-left: 6px;
  color: #425466;
  font-size: .82rem;
  font-weight: 750;
  white-space: nowrap;
}

.feedback-legend.is-visible {
  display: inline-flex;
}

.feedback-key {
  display: inline-flex;
  align-items: center;
  gap: 5px;
}

.feedback-key::before {
  content: "";
  width: 10px;
  height: 10px;
  border-radius: 3px;
}

.feedback-key.extra::before {
  background: rgba(224, 71, 71, 0.42);
  border: 1px solid rgba(194, 45, 45, 0.72);
}

.feedback-key.wrong::before {
  background: rgba(244, 165, 36, 0.48);
  border: 1px solid rgba(210, 128, 0, 0.72);
}

.feedback-key.missing::before {
  background: rgba(0, 150, 130, 0.22);
  border: 1px solid rgba(0, 150, 130, 0.58);
}

.feedback-key.correct::before {
  background: rgba(0, 150, 130, 0.18);
  border: 2px solid rgba(0, 150, 130, 0.72);
}

.feedback-key.yours::before,
.feedback-key.solution::before {
  width: 14px;
  height: 3px;
  border-radius: 999px;
}

.feedback-key.yours::before {
  background: #d48a00;
}

.feedback-key.solution::before {
  background: #009682;
}

.feedback-count {
  color: #6b7a88;
  font-weight: 750;
}

/* Horizontal scroll container */
.table-scroll-wrapper{
  position: relative;
  overflow: auto;
  max-width:100%;
  height: calc(100vh - 72px);
  min-height: 0;
  padding-bottom:0;
  background: transparent;
  border: 0;
  border-radius: 0;
  box-shadow: none;
  scrollbar-gutter: stable;
}

/* Wide table; per-column wrapping is configured below */


#studentTable tbody tr {
  height: 58px;
}

/* Sticky header */
#studentTable thead th{
  position:sticky;
  z-index:20;
  background-color:#e3f8fb;
  box-shadow: inset 0 -1px 0 #d7e6e8;
}

#studentTable thead tr:nth-child(1) th {
  top: 0;
  height: 44px;
}
#studentTable thead tr:nth-child(2) th {
  top: 44px;
  height: 44px;
}
#studentTable thead tr:nth-child(3) th {
  top: 88px;
  height: 56px;
}

/* Sticky index column (#) */
#studentTable th:nth-child(1),
#studentTable td:nth-child(1){
  position:sticky;
  left:0;
  z-index:16;
  background-color:#f5f5f5;
  border-right:1px solid #ddd;
  width:var(--student-index-col);
  min-width:var(--student-index-col);
  max-width:var(--student-index-col);
  text-align:center;
}

/* Sticky transaction description column */
#studentTable th:nth-child(2),
#studentTable td:nth-child(2){
  position: sticky;
  left: var(--student-index-col);
  z-index: 16;
  background-color: #ffffff;
  border-right: 1px solid #ddd;
  width: var(--student-desc-col);
  min-width: var(--student-desc-col);
  max-width: var(--student-desc-col);
  white-space: normal;
}


/* Keep sticky header cells above body cells */
#studentTable thead th:nth-child(1),
#studentTable thead th:nth-child(2){
  z-index:40;
}

/* Description cell: button + text side by side */
.tx-cell{
  display:flex;
  align-items:center;
  gap:8px;
  min-height: 42px;
}

.row-solution-btn {
  background: #ffffff !important;
  border: 1px solid #009682 !important;
  color: #009682 !important;
  box-shadow: none !important;
}

.row-solution-btn.is-active {
  background: #009682 !important;
  color: #ffffff !important;
}

.tx-cell .cell-text{
  min-width:0;
  flex: 1;
  overflow: hidden;
  line-height: 1.38;
  display: block;
  -webkit-line-clamp: unset;
  -webkit-box-orient: initial;
}

.tx-desc-head-content {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  min-width: 0;
}

.tx-desc-label {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  font-weight: 800;
}

.tx-desc-column-toggle {
  min-width: 54px;
  height: 30px;
  padding: 0 12px;
  border: 1px solid rgba(0,150,130,0.28);
  border-radius: 999px;
  background: #ffffff;
  color: #009682;
  cursor: pointer;
  font-size: 12px;
  font-weight: 800;
  line-height: 1;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.tx-desc-column-toggle:hover {
  background: rgba(0,150,130,0.08);
  border-color: rgba(0,150,130,0.42);
}

.student-entry {
  display: flex;
  align-items: center;
  gap: 8px;
  width: fit-content;
  max-width: 100%;
}

.student-entry-remove {
  width: 30px !important;
  min-width: 30px !important;
  height: 30px !important;
  min-height: 30px !important;
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  padding: 0 !important;
  border: 1px solid rgba(220, 38, 38, 0.16) !important;
  border-radius: 8px !important;
  background: rgba(255,255,255,0.92) !important;
  color: #d62626 !important;
  font-family: Arial, sans-serif !important;
  font-size: 24px !important;
  font-weight: 700 !important;
  line-height: 1 !important;
  box-shadow: none !important;
  cursor: pointer;
}

.student-entry-remove:hover {
  background: #fff5f5 !important;
  border-color: rgba(220, 38, 38, 0.28) !important;
}

#studentTable td[data-colidx],
#studentTable td[id^="closing"],
#studentTable td[id^="sumgroups"],
#studentTable td[id^="profit"] {
  min-width: var(--student-account-col);
  max-width: var(--student-account-col);
  width: var(--student-account-col);
  position: relative;
  vertical-align: middle;
  overflow: hidden;
  text-overflow: ellipsis;
}

#studentTable .solution-only {
  background: rgba(0,150,130,0.07);
  box-shadow: inset 0 0 0 1px rgba(0,150,130,0.18);
}

#studentTable .solution-match,
#studentTable .booking-correct {
  background: rgba(0,150,130,0.08) !important;
  box-shadow: inset 0 0 0 2px rgba(0,150,130,0.72) !important;
  color: #007969 !important;
  font-weight: 900 !important;
}

#studentTable .solution-match::after,
#studentTable .booking-correct::after {
  content: "✓";
  position: absolute;
  top: 5px;
  right: 5px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 16px;
  height: 16px;
  border-radius: 999px;
  background: #009682;
  color: #ffffff;
  font-size: .64rem;
  font-weight: 900;
  line-height: 1;
  pointer-events: none;
}

#studentTable .has-solution-difference {
  background: linear-gradient(180deg, rgba(244,165,36,0.08), rgba(0,150,130,0.07));
  box-shadow: inset 0 0 0 1px rgba(244,165,36,0.24);
}

#studentTable .solution-value {
  position: static;
  display: flex;
  align-items: center;
  justify-content: flex-end;
  max-width: 100%;
  margin: 0 auto;
  padding: 1px 3px 1px 7px;
  border-left: 3px solid #009682;
  border-radius: 0;
  color: #007969;
  font-size: .74rem;
  font-weight: 850;
  line-height: 1.15;
  pointer-events: none;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

#studentTable .solution-only .solution-value {
  font-size: .82rem;
}

#studentTable .solution-value.solution-difference {
  display: flex;
  margin-top: 1px;
  background: transparent;
  color: #007969;
  font-size: .74rem;
  font-weight: 800;
}

#studentTable .has-solution-difference {
  white-space: normal;
  line-height: 1.15;
}

#studentTable .student-cell-value {
  display: block;
  color: #9b5f00;
  font-size: .74rem;
  font-weight: 850;
  line-height: 1.15;
  padding: 1px 3px 1px 7px;
  border-left: 3px solid #d48a00;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  text-align: right;
}

#studentTable .student-cell-value::before {
  content: none;
}

#studentTable .student-cell-entry {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 6px;
  width: 100%;
  min-width: 0;
}

#studentTable .student-cell-entry-value {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
}

#studentTable .student-cell-delete {
  width: 22px;
  min-width: 22px;
  height: 22px;
  min-height: 22px;
  border: 1px solid rgba(220, 38, 38, 0.22);
  border-radius: 6px;
  background: #ffffff;
  color: #d62626;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  font-size: 16px;
  font-weight: 800;
  line-height: 1;
  cursor: pointer;
}

#studentTable .student-cell-delete:hover {
  background: #fff5f5;
  border-color: rgba(220, 38, 38, 0.42);
}

body.assessment-mode #studentTable .student-cell-delete,
#studentTable.solution-view-active .student-cell-delete,
#studentTable tr.row-solution-active .student-cell-delete {
  display: none;
}

#studentTable .solution-value::before {
  content: none;
}

#studentTable tr.closing-balance-row,
#studentTable tr.sum-groups-row,
#studentTable tr.profit-row {
  height: 84px;
}

#studentTable .summary-solution-cell {
  padding: 5px !important;
  vertical-align: middle;
  overflow: visible;
}

#studentTable .summary-solution-cell .student-cell-value,
#studentTable .summary-solution-cell .solution-value {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  width: 100%;
  max-width: 100%;
  margin: 0;
  min-height: 20px;
  padding: 2px 5px;
  border-left: 0;
  border-radius: 4px;
  font-size: .72rem;
  font-weight: 850;
  line-height: 1.1;
  text-align: right;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

#studentTable .summary-solution-cell .student-cell-value {
  background: rgba(212, 138, 0, 0.11);
  border-top: 2px solid rgba(212, 138, 0, 0.85);
  color: #9b5f00;
  margin-bottom: 4px;
}

#studentTable .summary-solution-cell .solution-value {
  background: rgba(0, 150, 130, 0.11);
  border-top: 2px solid rgba(0, 150, 130, 0.78);
  color: #007969;
}

#studentTable .summary-solution-cell .student-cell-value::before,
#studentTable .summary-solution-cell .solution-value::before {
  content: none;
}

#studentTable .summary-solution-cell.solution-only .solution-value {
  min-height: 28px;
  font-size: .78rem;
}

#studentTable .booking-extra,
#studentTable .booking-wrong,
#studentTable .booking-missing {
  color: #1f2d3d !important;
  font-weight: 850;
}

#studentTable .booking-extra {
  background: rgba(224, 71, 71, 0.13) !important;
  box-shadow: inset 0 0 0 2px rgba(194, 45, 45, 0.72) !important;
}

#studentTable .booking-wrong {
  background: rgba(244, 165, 36, 0.18) !important;
  box-shadow: inset 0 0 0 2px rgba(210, 128, 0, 0.72) !important;
}

#studentTable .booking-missing {
  background: rgba(0, 150, 130, 0.10) !important;
  box-shadow: inset 0 0 0 2px rgba(0, 150, 130, 0.58), inset 0 0 0 999px rgba(255,255,255,0.32) !important;
}

#studentTable .booking-missing::after {
  content: "+";
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  border-radius: 999px;
  border: 1px solid rgba(0,150,130,.35);
  color: #009682;
  font-size: .82rem;
  font-weight: 900;
}

/* Left-align the transaction description content */
#studentTable th.tx-desc,
#studentTable td.tx-desc{
  text-align:left;
  vertical-align:middle;
}

/* Thick line below Opening Balance row */
#studentTable tr.opening-balance-row td,
#studentTable tr.opening-balance-row th{
  border-bottom: 1px solid #d7e2e2 !important; 
  
}


/* Thick line above Closing Balance row */
#studentTable tr.closing-balance-row td,
#studentTable tr.closing-balance-row th{
  border-top:3px solid #333 !important;
}

/* Sum of Groups row */
#studentTable tr.sum-groups-row td{
  background-color:#f5f5f5;
  font-weight:bold;
  border-top:2px solid #666 !important;
}

/* Profit row */
#studentTable tr.profit-row td{
  background-color:rgba(0,150,130,0.10);
  font-weight:bold;
  border-top:1px solid #666 !important;
}

#studentTable tbody tr.opening-balance-row td:first-child,
#studentTable tbody tr.closing-balance-row td:first-child,
#studentTable tbody tr.sum-groups-row td:first-child,
#studentTable tbody tr.profit-row td:first-child,
#studentTable tbody tr.opening-balance-row td.tx-desc,
#studentTable tbody tr.closing-balance-row td.tx-desc,
#studentTable tbody tr.sum-groups-row td.tx-desc,
#studentTable tbody tr.profit-row td.tx-desc,
#studentTable tbody tr.opening-balance-row td.tx-desc strong,
#studentTable tbody tr.closing-balance-row td.tx-desc strong,
#studentTable tbody tr.sum-groups-row td.tx-desc strong,
#studentTable tbody tr.profit-row td.tx-desc strong {
  font-weight: 400 !important;
}
</style>

<!-- Modal popup for entering transaction data (simplified unlinked transaction entry) -->
<div id="transactionPopup" style="display:none; position:fixed; top:15%; left:50%; transform:translate(-50%, 0); background:#fff; border:1px solid #ccc; padding:30px 40px; z-index:1000; box-shadow:0 2px 12px rgba(0,0,0,0.2); width:480px; max-width:95vw; max-height:90vh; overflow-y:auto; border-radius:.5rem;">

  <h5 style="margin-bottom:1.2rem;">Add Transaction</h5>
  
  <!-- Transaction description input (read-only, pre-filled) -->
  <div style="margin-bottom: 1rem;">
    <input type="text" id="popupTransactionDesc" class="transactionDesc" placeholder="Transaction Description" style="width: 100%; min-height: 38px; font-size:1rem;" readonly>
  </div>
  
  <!-- Container for displaying added account entries -->
  <div class="accountValueInputs" style="display: flex; flex-direction: column; gap: .5rem; margin-bottom:0.5rem;"></div>
  
  <!-- Input row for adding new account entries -->
  <div style="display: flex; gap: .5rem; margin-bottom: 1rem;">
    <input type="text" id="newTxAmount" class="newTxAmount" placeholder="Amount" style="flex:1; min-width:80px; min-height:36px;">
    <select id="newTxAccount" class="newTxAccount browser-default" style="flex:2; min-width:120px; min-height:36px;"></select>
    <button class="btn-small" id="addTxEntryBtn" style="min-width:60px; min-height:36px;">➕ Add</button>
  </div>
  
  <!-- Action buttons for confirming or canceling transaction -->
  <div style="margin-top: 1rem;">
    <button class="btn" id="confirmTxBtn" style="min-width:140px; min-height:38px;">Add Transaction</button>
    <button id="cancelTxBtn" style="min-width:100px; min-height:38px; background:#888888; color:#fff; border:none; border-radius:4px; cursor:pointer;">Cancel</button>
  </div>
</div>

<!-- Overlay background for modal popup -->
<div id="overlay" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.3); z-index:900;" onclick="hideTransactionPopup()"></div>

<!-- Horizontal scroll wrapper -->
<div class="table-scroll-wrapper">

<!-- Main accounting table with comprehensive structure for financial and environmental accounting -->

<script>
(function() {
  let currentMode = 'all';

  function getHeaderMeta(table) {
    const thead = table.querySelector('thead');
    if (!thead) return null;
    const topRow = thead.querySelector('tr');
    if (!topRow) return null;

    let idx = 0;
    const segments = [];
    Array.from(topRow.children).forEach(c => {
      const cs = parseInt(c.getAttribute('colspan') || '1', 10);
      const label = (c.textContent || '').trim();
      const lower = label.toLowerCase();
      segments.push({ label, lower, start: idx, end: idx + cs - 1, colspan: cs });
      idx += cs;
    });

    const fixed = { start: 0, end: 1 };
    const segBS = segments.find(s => s.lower.includes('financial balance'));
    const segFinPL = segments.find(s => s.lower.includes('finanical profit') || (s.lower.includes('financial') && s.lower.includes('profit')));
    const segCO2 = segments.find(s => s.lower.includes('co2'));
    const segCE = segments.find(s => s.lower.startsWith('ce ') || s.lower.includes('ce profit'));

    const financialRange = (segBS && segFinPL)
      ? { start: segBS.start, end: segFinPL.end }
      : (segBS ? { start: segBS.start, end: segBS.end } : null);

    const carbonRange = (segCO2 && segCE)
      ? { start: segCO2.start, end: segCE.end }
      : (segCO2 ? { start: segCO2.start, end: segCO2.end } : null);

    return { fixed, financialRange, carbonRange, totalCols: idx };
  }

  function setActive(btnF, btnC, btnA, activeBtn){
    [btnF, btnC, btnA].forEach(b => b && b.classList.remove('is-active'));
    activeBtn && activeBtn.classList.add('is-active');
  }

  window.balanceTableCustomFilter = function(table, visibleCols, metaCols, ACCOUNT_OFFSET) {
    if (currentMode === 'all') return;
    
    const meta = getHeaderMeta(table);
    if (!meta) return;

    let main = null;
    if (currentMode === 'financial') main = meta.financialRange;
    if (currentMode === 'carbon') main = meta.carbonRange;

    for (let i = 0; i < visibleCols.length; i++) {
      let isVisible = false;
      if (i >= meta.fixed.start && i <= meta.fixed.end) isVisible = true;
      if (main && i >= main.start && i <= main.end) isVisible = true;
      
      if (!isVisible) {
        visibleCols[i] = false;
      }
    }
  };

  function init() {
    const table = document.getElementById('studentTable');
    if (!table) return;

    const btnF = document.getElementById('filterFinancial');
    const btnC = document.getElementById('filterCarbon');
    const btnA = document.getElementById('filterAll');
    const toggleBtn = document.getElementById('columnVisibilityToggle');
    const panel = document.getElementById('hiddenColumnsPanel');
    const showAllColumnsBtn = document.getElementById('showAllColumnsBtn');

    let visibilityCtrl = null;

    if (typeof window.initBalanceTableVisibility === 'function') {
      visibilityCtrl = window.initBalanceTableVisibility(table, toggleBtn, panel, showAllColumnsBtn, 'studentGame.hiddenAccountColumns.v1');
    }

    function applyCurrentVisibility() {
      if (visibilityCtrl && typeof visibilityCtrl.refresh === 'function') {
        visibilityCtrl.refresh();
      }
    }

    function showAll() {
      currentMode = 'all';
      setActive(btnF, btnC, btnA, btnA);
      applyCurrentVisibility();
    }

    function showFinancial() {
      currentMode = 'financial';
      setActive(btnF, btnC, btnA, btnF);
      applyCurrentVisibility();
    }

    function showCarbon() {
      currentMode = 'carbon';
      setActive(btnF, btnC, btnA, btnC);
      applyCurrentVisibility();
    }

    btnF && btnF.addEventListener('click', showFinancial);
    btnC && btnC.addEventListener('click', showCarbon);
    btnA && btnA.addEventListener('click', showAll);

    showAll();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const exportButton = document.getElementById('exportStudentGameXlsxBtn');
  if (!exportButton) return;

  function cleanCellText(cell, mode = 'normal') {
    const clone = cell.cloneNode(true);
    clone.querySelectorAll('button, input, select, textarea').forEach(node => node.remove());
    clone.querySelectorAll('[aria-hidden="true"], .account-column-hide, .tx-desc-column-toggle, .open-tx-popup, .row-solution-btn').forEach(node => node.remove());

    const userValue = clone.querySelector('.student-cell-value')?.textContent.replace(/\s+/g, ' ').trim() || '';
    const solutionValue = clone.querySelector('.solution-value')?.textContent.replace(/\s+/g, ' ').trim() || '';
    const plainValue = clone.textContent.replace(/\s+/g, ' ').trim();

    if (mode === 'user') return userValue || (solutionValue ? '' : plainValue);
    if (mode === 'solution') return solutionValue || (cell.classList.contains('solution-only') ? plainValue : '');

    if (cell.classList.contains('solution-match') || cell.classList.contains('booking-correct')) {
      return plainValue;
    }

    if (userValue && solutionValue) return `${userValue}\n${solutionValue}`;
    if (userValue) return userValue;
    if (solutionValue) return solutionValue;
    if (cell.classList.contains('solution-only') && plainValue) return plainValue;

    return plainValue;
  }

  function styleForCell(cell, row, rowIndex, colIndex, text, exportKind = 'normal') {
    if (rowIndex === 0) return 1;
    if (rowIndex === 1) return 2;
    if (rowIndex === 2) return 3;
    if (colIndex === 0) return 11;
    if (colIndex === 1) return 5;
    if (exportKind === 'summary-user') return text ? 8 : 0;
    if (exportKind === 'summary-solution') return text ? 7 : 0;
    if (row.classList.contains('opening-balance-row') || row.classList.contains('closing-balance-row') || row.classList.contains('sum-groups-row') || row.classList.contains('profit-row')) {
      return colIndex === 1 ? 4 : 6;
    }
    if (cell.classList.contains('solution-match') || cell.classList.contains('booking-correct')) return 10;
    if (cell.classList.contains('booking-wrong') || cell.classList.contains('booking-extra')) return 9;
    if (cell.classList.contains('booking-missing') || cell.classList.contains('has-solution-difference') || text.includes('\n')) return 8;
    if (cell.classList.contains('solution-only') || cell.classList.contains('has-solution')) return 7;
    return text ? 6 : 0;
  }

  function rowHeightFor(row, values, exportKind = 'normal') {
    if (row.parentElement?.tagName === 'THEAD') {
      if (values[0]?.v === 'Financial Balance Sheet' || values[2]?.v === 'Financial Balance Sheet') return 28;
      return 32;
    }
    if (exportKind === 'summary-user' || exportKind === 'summary-solution') return 30;
    if (row.classList.contains('closing-balance-row') || row.classList.contains('sum-groups-row') || row.classList.contains('profit-row')) return 36;
    const description = values[1]?.v || '';
    const hasMultilineValue = values.some(cell => String(cell?.v || '').includes('\n'));
    return Math.max(hasMultilineValue ? 44 : 30, Math.min(62, 24 + Math.ceil(String(description).length / 70) * 14));
  }

  function isSummaryComparisonRow(row) {
    return row.matches('.closing-balance-row, .sum-groups-row, .profit-row') &&
      row.querySelector('.student-cell-value, .solution-value');
  }

  function summaryLabel(row, kind) {
    const base = row.querySelector('td:nth-child(2), th:nth-child(2)')?.textContent.replace(/\s+/g, ' ').trim() || '';
    if (!base) return kind === 'summary-user' ? 'Your entry' : 'Instructor solution';
    return `${base} - ${kind === 'summary-user' ? 'Your entry' : 'Instructor solution'}`;
  }

  function tableToVisibleSheet(table) {
    const tableRows = [];
    const merges = [];
    const occupied = [];
    const tableRowHeights = [];

    function appendDomRow(row, mode = 'normal', exportKind = 'normal') {
      if (getComputedStyle(row).display === 'none') return;
      const rowIndex = tableRows.length;
      tableRows[rowIndex] = tableRows[rowIndex] || [];
      occupied[rowIndex] = occupied[rowIndex] || [];
      let colIndex = 0;

      Array.from(row.cells).forEach(cell => {
        if (getComputedStyle(cell).display === 'none') return;
        while (occupied[rowIndex][colIndex]) colIndex++;

        const colspan = Math.max(1, Number(cell.getAttribute('colspan') || 1));
        const rowspan = Math.max(1, Number(cell.getAttribute('rowspan') || 1));
        let text = cleanCellText(cell, mode);
        if (colIndex === 1 && exportKind.startsWith('summary-')) {
          text = summaryLabel(row, exportKind);
        }
        tableRows[rowIndex][colIndex] = {
          v: text,
          s: styleForCell(cell, row, rowIndex, colIndex, text, exportKind)
        };

        if ((colspan > 1 || rowspan > 1) && exportKind === 'normal') {
          merges.push({
            s: { r: rowIndex, c: colIndex },
            e: { r: rowIndex + rowspan - 1, c: colIndex + colspan - 1 }
          });
        }

        for (let r = rowIndex; r < rowIndex + rowspan; r++) {
          occupied[r] = occupied[r] || [];
          tableRows[r] = tableRows[r] || [];
          for (let c = colIndex; c < colIndex + colspan; c++) {
            occupied[r][c] = true;
            if (r !== rowIndex || c !== colIndex) tableRows[r][c] = tableRows[r][c] || '';
          }
        }

        colIndex += colspan;
      });

      tableRowHeights[rowIndex] = rowHeightFor(row, tableRows[rowIndex], exportKind);
    }

    Array.from(table.rows).forEach(row => {
      if (isSummaryComparisonRow(row)) {
        appendDomRow(row, 'user', 'summary-user');
        appendDomRow(row, 'solution', 'summary-solution');
        return;
      }
      appendDomRow(row);
    });

    const visibleColumnCount = Math.max(...tableRows.map(row => row.length), 0);
    const descriptionCollapsed = table.classList.contains('tx-desc-collapsed');
    const hasSolutions = Boolean(table.querySelector('.solution-value, .solution-only, .has-solution, .solution-match'));
    const hasChecks = Boolean(table.querySelector('.booking-correct, .booking-extra, .booking-wrong, .booking-missing'));
    const legendRows = [
      Array.from({ length: visibleColumnCount }, (_, index) => ({
        v: index === 0 ? 'Student Game Export' : '',
        s: index === 0 ? 12 : undefined
      })),
      Array.from({ length: visibleColumnCount }, (_, index) => {
        const labels = [
          'Legend',
          'Plain values are your entries',
          'Green = instructor solution or correct value',
          'Amber = your value when it differs from solution',
          'Summary rows are split into Your entry and Instructor solution',
          hasChecks ? 'Red/orange = wrong place or wrong value' : ''
        ];
        const label = labels[index] || '';
        if (!label) return '';
        return { v: label, s: index === 0 ? 13 : (index === 2 ? 7 : (index === 3 ? 8 : (index >= 5 ? 9 : 13))) };
      }),
      Array.from({ length: visibleColumnCount }, () => '')
    ];
    const legendOffset = legendRows.length;
    const aoa = [...legendRows, ...tableRows];
    const shiftedMerges = merges.map(merge => ({
      s: { r: merge.s.r + legendOffset, c: merge.s.c },
      e: { r: merge.e.r + legendOffset, c: merge.e.c }
    }));
    shiftedMerges.unshift({ s: { r: 0, c: 0 }, e: { r: 0, c: Math.max(0, visibleColumnCount - 1) } });
    const rowHeights = [30, 42, 10, ...tableRowHeights];

    return {
      name: 'Student Game',
      rows: aoa,
      merges: shiftedMerges,
      rowHeights,
      freeze: { xSplit: 2, ySplit: 6, topLeftCell: 'C7' },
      cols: Array.from({ length: visibleColumnCount }, (_, index) => ({
        wch: index === 0 ? 5 : (index === 1 ? (descriptionCollapsed ? 12 : 64) : 11)
      }))
    };
  }

  exportButton.addEventListener('click', function () {
    if (!window.ExcelTableTools) {
      alert('Excel export is not available. Please reload the page.');
      return;
    }

    const table = document.getElementById('studentTable');
    if (!table) return;

    ExcelTableTools.downloadWorkbook({
      filename: `student-game-${new Date().toISOString().slice(0, 10)}.xlsx`,
      sheets: [tableToVisibleSheet(table)]
    });
  });
});
</script>

<table id="studentTable" class="balance-table">
  <?php include 'templates/sheet_header.php'; ?>


<?php
// Function to format the underlying German strings to English format
function formatNumberEn($val) {
    if (trim($val) === '') return '';
    // Swap dots and commas
    return strtr($val, ['.' => ',', ',' => '.']);
}
?>

  <tbody>
    <?php
    // Array containing all business transaction descriptions for the exercise
    $transactions = [
      "Opening balance",  // Initial company financial position
      "The company issued a sales invoice (#437) for goods (PCF 2.3t CO2 cost €3,000) sold to customer BTM AG totaling €15,000.",
      "The company received office supplies (PCF 0.6t CO2) and the invoice (#QWE) amounting to €750.",
      "The company places an purchase order for €3,000, for with Supplier Metal Ltd (order #ABC)",
      "A payment of €750 was made to a supplier for an outstanding purchase invoice (#QWE).",
      "A customer paid €4,500 to settle an outstanding account.",
      "The company paid monthly employee salaries totaling €8,000.",
      "A recurring monthly rent payment of €2,000 was made for the office premises (PCF 1.3t CO2).",
      "A supplier delivers the material (PCF 3.2t CO2) (order #ABC) and sends the purchase invoice over €3.300 payable in 2 weeks.",
      "The company places an order (#KLM) and makes a prepayment of 10.000 EUR",
      "Customer GMT places an order (#843) for €9,000 EUR and makes a prepayment for the full amount",
      "The outstanding electricity (PCF 0.8t CO2) bill amounting to €350 was paid by the company.",
      "Metal to be used in the production (PCF 7.2t CO2) is delivered and paid in cash €12,500.",
      "Customer ASD places an order for €8,500 EUR of 65 units of the company's product (ordernumber #890)",
      "Natural gas for the production (PCF 1.3t CO2) is delivered for €6,000, paid in cash",
      "Started production using metal and the gas worth 18.500 EUR in the production, burning the gas and emitting 16.1t of CO2.",
      "The company pays the purchase invoice for order #ABC.",
      "The company delivers order #843 (PCF 6.3t CO2 cost €3,000) and sends the sales invoice to the customer.",
      "Work-in-progress is moved to finished goods completely.",
      "The company made a loan repayment installment of €3,000 to the bank.",
      "Interest income of €120 was received from the bank.",
      "The company delivers order #890  (PCF 1.4t CO2 cost €4,500) and sends the sales invoice of €8,500 to the customer.",
      "The customer pays the invoice for order #890.",
      "Waste from production (containing wood and other burnable material; 0.7t CO2) is burned by the company to heat the office building",
      "The company receives an invoice (#ING) for interest on loan of  €180.",
      "The company paid loan interest expenses totaling €180 (invoice #ING)",
      "The company delivers the order #843 to customer ASD",
      "The company purchases a large drilling michine (PCF 55t CO2) for €50,000 (it will be depreciated in 5 years, linearly)",
      "The drilling machine depreciation for the month was recorded at €10,000. The same ratio is depreciated for CO2.",
      "An outstanding invoice for an insurance premium for premises totaling €900 was made.",
      "The company purchases a carbon offset certificate (5.0t CO2) from a carbon capture and storage facility and receives an invoice (#COZ) for €700",
      "The company distributed dividends of €5,000 to shareholders.",
      "An outanding invoice for advertising (PCF 0.2 CO2) of €1,800 was paid to a marketing agency.",
      "Employee travel expenses (0.4t CO2) were reimbursed by the company in the amount of €650."
    ];
    $transactions = array_slice($referenceData, 0, -3);
    
    // Generate table rows for each transaction
    foreach ($transactions as $rowIdx => $rowData) {
      $desc = trim((string)($rowData[0] ?? ''));
      // Special handling for the opening balance row (first row)
      if ($rowIdx === 0) {
        echo '<tr class="opening-balance-row" data-rowidx="0">';
        echo '<td></td>';
        echo '<td class="tx-desc"><strong>Opening Balance</strong></td>';
        for ($i = 0; $i < 31; $i++) {
          echo '<td data-colidx="' . $i . '">' . htmlspecialchars(formatNumberEn((string)($rowData[$i + 1] ?? ''))) . '</td>';
        }
        echo '</tr>';
        continue;
      }
      
      // Regular transaction rows with add button for user input
      $rowClass = ($rowIdx === 0) ? ' class="opening-balance-row"' : '';
      echo '<tr data-rowidx="' . $rowIdx . '"' . $rowClass . '>';
      echo '<td>' . $rowIdx . '</td>';
      echo '<td class="tx-desc"><div class="tx-cell">';
      if (!$isBasicExample) {
        echo '<button class="btn-small open-tx-popup" data-desc="' . htmlspecialchars($desc) . '" data-rowidx="' . $rowIdx . '">+</button>';
        echo '<button type="button" class="btn-small row-solution-btn" data-rowidx="' . $rowIdx . '" title="Show solution for this row" aria-label="Show solution for row ' . $rowIdx . '">✓</button>';
      }
      echo '<div class="cell-text" title="' . htmlspecialchars($desc) . '">' . htmlspecialchars($desc) . '</div>'
        . '</div></td>';
      
      for ($i = 0; $i < 31; $i++) {
        $value = $isBasicExample ? formatNumberEn((string)($rowData[$i + 1] ?? '')) : '';
        echo '<td data-colidx="' . $i . '">' . htmlspecialchars($value) . '</td>';
      }
      echo '</tr>';
    }
    $closingReference = $referenceData[count($referenceData) - 3] ?? [];
    $sumReference = $referenceData[count($referenceData) - 2] ?? [];
    $profitReference = $referenceData[count($referenceData) - 1] ?? [];
    ?>
    <!-- Summary and calculation rows -->
    
    <!-- Closing Balance row: displays calculated totals for each account -->
    <tr class="closing-balance-row">
      <td></td>
      <td class="tx-desc"><strong>Closing Balance</strong></td>
      <?php for ($i = 0; $i < 31; $i++) echo '<td id="closing'.$i.'">' . ($isBasicExample ? htmlspecialchars(formatNumberEn((string)($closingReference[$i + 1] ?? ''))) : '') . '</td>'; ?>
    </tr>
    
    <!-- Sum of Groups row: displays subtotals for main accounting groups -->
    <tr class="sum-groups-row">
      <td></td>
      <td class="tx-desc"><strong>Sum</strong></td>
      <?php for ($i = 0; $i < 31; $i++) echo '<td id="sumgroups'.$i.'">' . ($isBasicExample ? htmlspecialchars(formatNumberEn((string)($sumReference[$i + 1] ?? ''))) : '') . '</td>'; ?>
    </tr>
    
    <!-- Profit row: displays calculated profit figures for different categories -->
    <tr class="profit-row">
      <td></td>
      <td class="tx-desc"><strong>Profit</strong></td>
      <?php for ($i = 0; $i < 31; $i++) echo '<td id="profit'.$i.'">' . ($isBasicExample ? htmlspecialchars(formatNumberEn((string)($profitReference[$i + 1] ?? ''))) : '') . '</td>'; ?>
    </tr>
  </tbody>
</table>
</div>

<script>
window.studentGameIsBasicExample = <?php echo $isBasicExample ? 'true' : 'false'; ?>;
window.studentGameIsCustom = <?php echo $isCustomGame ? 'true' : 'false'; ?>;
</script>

<?php if (!$isBasicExample): ?>
<script>
(function() {
  const STORAGE_KEY = 'testKnowledge.customChallenge.v1';
  const COLUMN_COUNT = 31;
  let currentAssessment = {
    enabled: false,
    code: '',
    sheetName: '',
    submitted: false,
    submission: null,
    leaderboard: [],
    allTimeLeaderboard: []
  };
  window.studentGameAssessmentMode = false;
  window.studentGameAssessmentSubmitted = false;

  function padRow(row) {
    const result = Array.isArray(row) ? row.slice(0, COLUMN_COUNT + 1) : [];
    while (result.length < COLUMN_COUNT + 1) result.push('');
    return result.map(value => value == null ? '' : String(value));
  }

  function readCustomRows() {
    try {
      const payload = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
      if (!payload || !Array.isArray(payload.rows) || payload.rows.length < 4) return null;
      return payload.rows.map(padRow);
    } catch (error) {
      return null;
    }
  }

  async function challengeApi(command, data = {}) {
    const endpoint = new URL('db.php', window.location.href);
    const response = await fetch(endpoint.href, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ command, ...data })
    });
    const raw = await response.text();
    let result;
    try {
      result = JSON.parse(raw);
    } catch (error) {
      const plain = raw
        .replace(/<style[\s\S]*?<\/style>/gi, ' ')
        .replace(/<script[\s\S]*?<\/script>/gi, ' ')
        .replace(/<[^>]+>/g, ' ')
        .replace(/\s+/g, ' ')
        .trim()
        .slice(0, 220);
      throw new Error(plain || `Server returned ${response.status}`);
    }
    if (!response.ok || result.status === 'error') {
      const apiError = new Error(result.message || result.error || 'Request failed');
      apiError.result = result;
      throw apiError;
    }
    return result;
  }

  function td(text = '') {
    const cell = document.createElement('td');
    cell.textContent = text;
    return cell;
  }

  function dataCell(col, text = '') {
    const cell = td(text);
    cell.dataset.colidx = String(col);
    return cell;
  }

  function bindTransactionButtons() {
    document.querySelectorAll(".open-tx-popup").forEach(btn => {
      btn.onclick = function() {
        if (window.studentGameAssessmentSubmitted) return;
        showTransactionPopup(this.dataset.desc, this.dataset.rowidx);
      };
    });
    document.querySelectorAll(".row-solution-btn").forEach(btn => {
      btn.onclick = function() {
        if (window.studentGameAssessmentMode || window.studentGameAssessmentSubmitted) return;
        if (typeof showRowSolution === 'function') showRowSolution(this.dataset.rowidx);
      };
    });
  }

  function percentageLabel(value) {
    const number = Number(value || 0);
    return `${Number.isInteger(number) ? number : number.toFixed(1).replace(/\.0$/, '')}%`;
  }

  function starsMarkup(stars) {
    const count = Math.max(0, Math.min(3, Number(stars || 0)));
    return Array.from({ length: 3 }, (_, index) => {
      const filled = index < count ? ' filled' : '';
      return `<span class="assessment-star${filled}" aria-hidden="true">★</span>`;
    }).join('');
  }

  function lockAssessmentGame(lock) {
    const table = document.getElementById('studentTable');
    if (table) table.classList.toggle('assessment-locked', Boolean(lock));
    document.querySelectorAll('.open-tx-popup').forEach(button => {
      button.disabled = Boolean(lock);
      button.title = lock ? 'This challenge has already been submitted.' : '';
    });
    document.querySelectorAll('.row-solution-btn').forEach(button => {
      button.disabled = Boolean(lock || window.studentGameAssessmentMode);
      button.title = lock || window.studentGameAssessmentMode ? '' : 'Show solution for this row';
    });
  }

  function normalizeLeaderboard(leaderboard) {
    if (Array.isArray(leaderboard)) {
      return { items: leaderboard, current_rank: null, total_players: leaderboard.length };
    }
    if (leaderboard && Array.isArray(leaderboard.items)) {
      return leaderboard;
    }
    return { items: [], current_rank: null, total_players: 0 };
  }

  function setAssessmentControls(sheet = null) {
    const enabled = Boolean(Number(sheet?.is_assessment || 0));
    const submitted = Boolean(sheet?.already_submitted || sheet?.submission);
    currentAssessment = {
      enabled,
      code: sheet?.share_code || currentAssessment.code || '',
      sheetName: sheet?.name || currentAssessment.sheetName || '',
      submitted,
      submission: sheet?.submission || null,
      leaderboard: normalizeLeaderboard(sheet?.leaderboard),
      allTimeLeaderboard: normalizeLeaderboard(sheet?.all_time_leaderboard || currentAssessment.allTimeLeaderboard)
    };
    window.studentGameAssessmentMode = enabled;
    window.studentGameAssessmentSubmitted = submitted;
    document.body.classList.toggle('assessment-mode', enabled);
    if (enabled && typeof clearAllRowSolutions === 'function') clearAllRowSolutions();

    const submitBtn = document.getElementById('assessmentSubmitBtn');
    const leaderboardBtn = document.getElementById('assessmentLeaderboardBtn');
    const assessmentSolutionBtn = document.getElementById('assessmentSolutionBtn');
    const note = document.getElementById('customChallengeNote');
    if (submitBtn) submitBtn.classList.toggle('is-hidden', !enabled || submitted);
    if (leaderboardBtn) leaderboardBtn.classList.remove('is-hidden');
    if (assessmentSolutionBtn) assessmentSolutionBtn.classList.toggle('is-hidden', !enabled || !submitted);
    lockAssessmentGame(submitted);

    if (note) {
      if (!enabled) {
        note.classList.toggle('is-hidden', !window.studentGameIsCustom);
      } else {
        note.classList.remove('is-hidden');
        note.textContent = submitted && currentAssessment.submission
          ? `Submitted · ${percentageLabel(currentAssessment.submission.score_percent)}`
          : `Graded challenge · ${currentAssessment.sheetName || currentAssessment.code}`;
      }
    }
    if (enabled && typeof setFeedbackLegend === 'function') setFeedbackLegend(null);
  }

  function collectStudentPayload() {
    const rows = Array.isArray(window.referenceData) ? window.referenceData.map(padRow) : [];
    const tableRows = document.querySelectorAll('#studentTable tbody tr');
    const closingRowIndex = Math.max(0, rows.length - 3);
    const answerRows = rows.map((row, rowIndex) => {
      const next = padRow(row);
      if (rowIndex === 0 || rowIndex > closingRowIndex) return next;
      const tr = tableRows[rowIndex];
      for (let col = 0; col < COLUMN_COUNT; col++) {
        const cell = rowIndex === closingRowIndex
          ? document.getElementById(`closing${col}`)
          : tr?.querySelector(`td[data-colidx="${col}"]`);
        next[col + 1] = cell && typeof getCellUserValue === 'function' ? getCellUserValue(cell) : '';
      }
      return next;
    });
    return {
      version: 1,
      updatedAt: new Date().toISOString(),
      rows: answerRows
    };
  }

  function ensureAssessmentModal() {
    let backdrop = document.getElementById('assessmentResultModal');
    if (backdrop) return backdrop;
    backdrop = document.createElement('div');
    backdrop.id = 'assessmentResultModal';
    backdrop.className = 'assessment-modal-backdrop is-hidden';
    backdrop.innerHTML = `
      <section class="assessment-modal" role="dialog" aria-modal="true" aria-labelledby="assessmentModalTitle">
        <div class="assessment-modal-kicker" id="assessmentModalKicker">Challenge submitted</div>
        <h2 id="assessmentModalTitle">Result</h2>
        <div class="assessment-score" id="assessmentModalScore">0%</div>
        <div class="assessment-stars" id="assessmentModalStars" aria-label="Stars"></div>
        <p id="assessmentModalDetail"></p>
        <div class="leaderboard-list is-hidden" id="assessmentLeaderboardList"></div>
        <div class="assessment-modal-actions">
          <button type="button" id="assessmentModalLeaderboardBtn">Leaderboard</button>
          <button type="button" id="assessmentModalAllTimeBtn">All-time</button>
          <button type="button" id="assessmentModalSolutionBtn">Show solution</button>
          <button type="button" class="primary" id="assessmentModalCloseBtn">Close</button>
        </div>
      </section>`;
    document.body.appendChild(backdrop);
    backdrop.addEventListener('click', event => {
      if (event.target === backdrop) backdrop.classList.add('is-hidden');
    });
    backdrop.querySelector('#assessmentModalCloseBtn')?.addEventListener('click', () => {
      backdrop.classList.add('is-hidden');
    });
    return backdrop;
  }

  function pointsLabel(value) {
    const number = Number(value || 0);
    return Number.isInteger(number) ? String(number) : number.toFixed(1).replace(/\.0$/, '');
  }

  function escapeLeaderboardHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#039;'
    }[char]));
  }

  function leaderboardAvatarPath(avatarId) {
    const safeId = Math.max(1, Math.min(25, Number.parseInt(avatarId, 10) || 1));
    return `./images/avatars/avatar-${String(safeId).padStart(2, '0')}.png?v=5`;
  }

  function renderLeaderboardRows(leaderboard, type = 'challenge') {
    const normalized = normalizeLeaderboard(leaderboard);
    const list = normalized.items;
    if (!list.length) {
      return '<p>No submissions yet.</p>';
    }
    return list.map(entry => {
      const current = Number(entry.is_current_user || 0) ? ' current' : '';
      const scoreText = type === 'all-time'
        ? `${pointsLabel(entry.total_score)} pts`
        : `${percentageLabel(entry.score_percent)} · ${Number(entry.stars || 0)}/3 ★`;
      const name = escapeLeaderboardHtml(entry.name || entry.display_name || 'User');
      const avatarId = Math.max(1, Math.min(25, Number.parseInt(entry.avatar_id, 10) || 1));
      return `
        <div class="leaderboard-row${current}">
          <span class="leaderboard-rank">#${entry.rank}</span>
          <img class="leaderboard-avatar" src="${leaderboardAvatarPath(avatarId)}" alt="" aria-hidden="true">
          <span class="leaderboard-name" title="${name}">${name}</span>
          <span class="leaderboard-score">${scoreText}</span>
        </div>`;
    }).join('');
  }

  function showSubmittedAssessmentSolution() {
    if (!currentAssessment.enabled || !currentAssessment.submitted) return;
    const backdrop = document.getElementById('assessmentResultModal');
    if (backdrop) backdrop.classList.add('is-hidden');
    if (!showSolutionActive && typeof showSolution === 'function') {
      showSolution({ allowAssessment: true });
    }
  }

  function openAssessmentModal(submission, leaderboard, mode = 'result') {
    const backdrop = ensureAssessmentModal();
    const kicker = backdrop.querySelector('#assessmentModalKicker');
    const title = backdrop.querySelector('#assessmentModalTitle');
    const score = backdrop.querySelector('#assessmentModalScore');
    const stars = backdrop.querySelector('#assessmentModalStars');
    const detail = backdrop.querySelector('#assessmentModalDetail');
    const list = backdrop.querySelector('#assessmentLeaderboardList');
    const leaderboardBtn = backdrop.querySelector('#assessmentModalLeaderboardBtn');
    const allTimeBtn = backdrop.querySelector('#assessmentModalAllTimeBtn');
    const solutionBtn = backdrop.querySelector('#assessmentModalSolutionBtn');
    const data = submission || currentAssessment.submission || { score_percent: 0, correct_count: 0, total_count: 0, stars: 0 };

    if (mode === 'leaderboard') {
      kicker.textContent = 'Leaderboard';
      title.textContent = currentAssessment.sheetName || 'Challenge ranking';
      score.classList.add('is-hidden');
      stars.classList.add('is-hidden');
      detail.textContent = 'Compare submitted results for this graded challenge.';
      list.classList.remove('is-hidden');
      list.innerHTML = renderLeaderboardRows(leaderboard || currentAssessment.leaderboard);
      leaderboardBtn.classList.add('is-hidden');
      leaderboardBtn.textContent = 'This challenge';
      leaderboardBtn.onclick = () => openAssessmentModal(data, leaderboard || currentAssessment.leaderboard, 'leaderboard');
      if (allTimeBtn) {
        allTimeBtn.classList.remove('is-hidden');
        allTimeBtn.textContent = 'All-time';
        allTimeBtn.onclick = showAllTimeChallengeLeaderboard;
      }
      if (solutionBtn) solutionBtn.classList.add('is-hidden');
    } else if (mode === 'all-time') {
      kicker.textContent = 'All-time leaderboard';
      title.textContent = 'All graded challenges';
      score.classList.add('is-hidden');
      stars.classList.add('is-hidden');
      detail.textContent = 'Ranked by total percentage points across all graded challenges.';
      list.classList.remove('is-hidden');
      list.innerHTML = renderLeaderboardRows(currentAssessment.allTimeLeaderboard, 'all-time');
      leaderboardBtn.textContent = 'This challenge';
      leaderboardBtn.onclick = () => openAssessmentModal(data, leaderboard || currentAssessment.leaderboard, 'leaderboard');
      leaderboardBtn.classList.toggle('is-hidden', !currentAssessment.enabled);
      if (allTimeBtn) {
        allTimeBtn.classList.add('is-hidden');
        allTimeBtn.textContent = 'All-time';
        allTimeBtn.onclick = showAllTimeChallengeLeaderboard;
      }
      if (solutionBtn) solutionBtn.classList.add('is-hidden');
    } else {
      kicker.textContent = 'Challenge submitted';
      title.textContent = data.stars >= 3 ? 'Excellent!' : (data.stars >= 2 ? 'Great job!' : (data.stars >= 1 ? 'Good start!' : 'Submitted'));
      score.classList.remove('is-hidden');
      stars.classList.remove('is-hidden');
      score.textContent = percentageLabel(data.score_percent);
      stars.innerHTML = starsMarkup(data.stars);
      detail.textContent = `${Number(data.correct_count || 0)} of ${Number(data.total_count || 0)} entries correct.`;
      list.classList.add('is-hidden');
      list.innerHTML = '';
      leaderboardBtn.classList.remove('is-hidden');
      leaderboardBtn.textContent = 'Leaderboard';
      leaderboardBtn.onclick = () => openAssessmentModal(data, leaderboard, 'leaderboard');
      if (allTimeBtn) {
        allTimeBtn.classList.remove('is-hidden');
        allTimeBtn.textContent = 'All-time';
        allTimeBtn.onclick = showAllTimeChallengeLeaderboard;
      }
      if (solutionBtn) {
        solutionBtn.classList.toggle('is-hidden', !currentAssessment.submitted);
        solutionBtn.onclick = showSubmittedAssessmentSolution;
      }
    }
    backdrop.classList.remove('is-hidden');
  }

  async function showAssessmentLeaderboard() {
    if (!currentAssessment.enabled || !currentAssessment.code) {
      await showAllTimeChallengeLeaderboard();
      return;
    }
    try {
      const result = await challengeApi('getChallengeLeaderboard', { shareCode: currentAssessment.code });
      currentAssessment.leaderboard = normalizeLeaderboard(result.leaderboard);
      if (result.all_time_leaderboard) {
        currentAssessment.allTimeLeaderboard = normalizeLeaderboard(result.all_time_leaderboard);
      }
      openAssessmentModal(currentAssessment.submission, currentAssessment.leaderboard, 'leaderboard');
    } catch (error) {
      alert(`Leaderboard could not be loaded: ${error.message}`);
    }
  }

  async function showAllTimeChallengeLeaderboard() {
    try {
      const result = await challengeApi('getAllTimeChallengeLeaderboard');
      currentAssessment.allTimeLeaderboard = normalizeLeaderboard(result.leaderboard);
      openAssessmentModal(currentAssessment.submission, currentAssessment.leaderboard, 'all-time');
    } catch (error) {
      alert(`All-time leaderboard could not be loaded: ${error.message}`);
    }
  }

  async function submitAssessment() {
    if (!currentAssessment.enabled || !currentAssessment.code || currentAssessment.submitted) return;
    if (!confirm('Submit this challenge now? You cannot change or replay it afterwards.')) return;
    const submitBtn = document.getElementById('assessmentSubmitBtn');
    if (submitBtn) submitBtn.disabled = true;
    try {
      const result = await challengeApi('submitChallengeAssessment', {
        shareCode: currentAssessment.code,
        payload: collectStudentPayload()
      });
      currentAssessment.submitted = true;
      currentAssessment.submission = result.submission || null;
      currentAssessment.leaderboard = normalizeLeaderboard(result.leaderboard);
      currentAssessment.allTimeLeaderboard = normalizeLeaderboard(result.all_time_leaderboard || currentAssessment.allTimeLeaderboard);
      setAssessmentControls({
        name: currentAssessment.sheetName,
        share_code: currentAssessment.code,
        is_assessment: 1,
        already_submitted: true,
        submission: currentAssessment.submission,
        leaderboard: currentAssessment.leaderboard,
        all_time_leaderboard: currentAssessment.allTimeLeaderboard
      });
      openAssessmentModal(currentAssessment.submission, currentAssessment.leaderboard, 'result');
    } catch (error) {
      if (error.result?.message === 'already_submitted') {
        currentAssessment.submission = error.result.submission || null;
        currentAssessment.leaderboard = normalizeLeaderboard(error.result.leaderboard);
        currentAssessment.allTimeLeaderboard = normalizeLeaderboard(error.result.all_time_leaderboard || currentAssessment.allTimeLeaderboard);
        setAssessmentControls({
          name: currentAssessment.sheetName,
          share_code: currentAssessment.code,
          is_assessment: 1,
          already_submitted: true,
          submission: currentAssessment.submission,
          leaderboard: currentAssessment.leaderboard,
          all_time_leaderboard: currentAssessment.allTimeLeaderboard
        });
        openAssessmentModal(currentAssessment.submission, currentAssessment.leaderboard, 'result');
      } else {
        alert(`Submission failed: ${error.message}`);
      }
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  }

  function renderCustomGame(rows) {
    const table = document.getElementById('studentTable');
    const tbody = table ? table.querySelector('tbody') : null;
    if (!tbody) return;

    const editableRows = rows.slice(0, -3);
    const summaryRows = rows.slice(-3);
    tbody.innerHTML = '';

    editableRows.forEach((rowData, rowIdx) => {
      const row = document.createElement('tr');
      row.dataset.rowidx = String(rowIdx);
      const desc = rowData[0] || (rowIdx === 0 ? 'Opening balance' : '');

      if (rowIdx === 0) {
        row.className = 'opening-balance-row';
        row.appendChild(td(''));
        const descCell = td('');
        descCell.className = 'tx-desc';
        const strong = document.createElement('strong');
        strong.textContent = 'Opening Balance';
        descCell.appendChild(strong);
        row.appendChild(descCell);
        for (let col = 0; col < COLUMN_COUNT; col++) row.appendChild(dataCell(col, rowData[col + 1] || ''));
        tbody.appendChild(row);
        return;
      }

      row.appendChild(td(String(rowIdx)));
      const descCell = td('');
      descCell.className = 'tx-desc';
      const wrapper = document.createElement('div');
      wrapper.className = 'tx-cell';

      if (!window.studentGameIsBasicExample) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn-small open-tx-popup';
        button.dataset.desc = desc;
        button.dataset.rowidx = String(rowIdx);
        button.textContent = '+';
        wrapper.appendChild(button);

        const solutionButton = document.createElement('button');
        solutionButton.type = 'button';
        solutionButton.className = 'btn-small row-solution-btn';
        solutionButton.dataset.rowidx = String(rowIdx);
        solutionButton.title = 'Show solution for this row';
        solutionButton.setAttribute('aria-label', `Show solution for row ${rowIdx}`);
        solutionButton.textContent = '✓';
        wrapper.appendChild(solutionButton);
      }

      const text = document.createElement('div');
      text.className = 'cell-text';
      text.title = desc;
      text.textContent = desc;
      wrapper.appendChild(text);
      descCell.appendChild(wrapper);
      row.appendChild(descCell);

      for (let col = 0; col < COLUMN_COUNT; col++) {
        row.appendChild(dataCell(col, window.studentGameIsBasicExample ? (rowData[col + 1] || '') : ''));
      }
      tbody.appendChild(row);
    });

    [
      ['closing-balance-row', 'Closing Balance', 'closing', summaryRows[0] || padRow(['Closing Balance'])],
      ['sum-groups-row', 'Sum', 'sumgroups', summaryRows[1] || padRow(['Sum'])],
      ['profit-row', 'Profit', 'profit', summaryRows[2] || padRow(['Profit'])]
    ].forEach(([className, label, idPrefix, rowData]) => {
      const row = document.createElement('tr');
      row.className = className;
      row.appendChild(td(''));
      const descCell = td('');
      descCell.className = 'tx-desc';
      const strong = document.createElement('strong');
      strong.textContent = label;
      descCell.appendChild(strong);
      row.appendChild(descCell);
      for (let col = 0; col < COLUMN_COUNT; col++) {
        const cell = td(window.studentGameIsBasicExample ? (rowData[col + 1] || '') : '');
        cell.id = idPrefix + col;
        row.appendChild(cell);
      }
      tbody.appendChild(row);
    });

    window.referenceData = rows;
    showSolutionActive = false;
    if (typeof clearBookingFeedback === 'function') clearBookingFeedback();
    bindTransactionButtons();
    window.studentTableColumnVisibility?.refresh();
    updateClosingBalance();
    lockAssessmentGame(currentAssessment.submitted);
  }

  async function loadChallengeByCode(code) {
    const cleanCode = String(code || '').trim().toUpperCase().replace(/[^A-Z0-9]/g, '');
    const input = document.getElementById('challengeCodeInput');
    const note = document.getElementById('customChallengeNote');
    if (!cleanCode) {
      if (input) input.focus();
      return;
    }

    try {
      if (note) {
        note.classList.remove('is-hidden');
        note.textContent = 'Loading challenge...';
      }
      const result = await challengeApi('getChallengeSheetByCode', { shareCode: cleanCode });
      const sheet = result.sheet || {};
      const payload = sheet.payload || {};
      if (!Array.isArray(payload.rows) || payload.rows.length < 4) {
        throw new Error('invalid_payload');
      }

      localStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
      renderCustomGame(payload.rows.map(padRow));
      setAssessmentControls(sheet);
      if (input) input.value = sheet.share_code || cleanCode;
      if (note) {
        note.classList.remove('is-hidden');
        if (!Number(sheet.is_assessment || 0)) note.textContent = `${sheet.name || 'Custom challenge'} (${sheet.share_code || cleanCode})`;
      }
      const form = document.getElementById('challengeCodeLoader');
      const trigger = document.getElementById('challengeCodeTrigger');
      if (form) form.classList.remove('is-open');
      if (trigger) trigger.setAttribute('aria-expanded', 'false');
      if (Number(sheet.is_assessment || 0) && (sheet.already_submitted || sheet.submission)) {
        openAssessmentModal(sheet.submission, sheet.leaderboard, 'result');
      }
    } catch (error) {
      if (note) {
        note.classList.remove('is-hidden');
        note.textContent = 'Code not found';
      }
    }
  }

  document.addEventListener('DOMContentLoaded', function() {
    const codeForm = document.getElementById('challengeCodeLoader');
    const codeInput = document.getElementById('challengeCodeInput');
    const codeTrigger = document.getElementById('challengeCodeTrigger');
    const codeControl = document.querySelector('.challenge-code-control');
    if (codeTrigger && codeForm) {
      codeTrigger.addEventListener('click', () => {
        const open = !codeForm.classList.contains('is-open');
        codeForm.classList.toggle('is-open', open);
        codeTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open && codeInput) codeInput.focus();
      });

      document.addEventListener('click', event => {
        if (!codeControl || codeControl.contains(event.target)) return;
        codeForm.classList.remove('is-open');
        codeTrigger.setAttribute('aria-expanded', 'false');
      });

      document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        codeForm.classList.remove('is-open');
        codeTrigger.setAttribute('aria-expanded', 'false');
      });
    }

    if (codeForm) {
      codeForm.addEventListener('submit', event => {
        event.preventDefault();
        loadChallengeByCode(codeInput ? codeInput.value : '');
      });
    }

    document.getElementById('assessmentSubmitBtn')?.addEventListener('click', submitAssessment);
    document.getElementById('assessmentLeaderboardBtn')?.addEventListener('click', showAssessmentLeaderboard);
    document.getElementById('assessmentSolutionBtn')?.addEventListener('click', showSubmittedAssessmentSolution);

    const urlCode = new URLSearchParams(window.location.search).get('challengeCode');
    if (urlCode) {
      if (codeInput) codeInput.value = urlCode.toUpperCase();
      loadChallengeByCode(urlCode);
      return;
    }

    bindTransactionButtons();

    if (!window.studentGameIsCustom) return;

    const rows = readCustomRows();
    const note = document.getElementById('customChallengeNote');
    if (!rows) {
      if (note) note.textContent = 'No custom challenge saved';
      setAssessmentControls(null);
      return;
    }
    setAssessmentControls(null);
    renderCustomGame(rows);
  });
})();
</script>
<?php endif; ?>

<script>
// Account header names array - defines all available accounts for transaction entry
const headers = [
  "Cash", "PPE", "MAT", "WIP", "FG", "Accounts Receivable", "Pre-payments",
  "Loans", "Pre-payments", "Accounts Payable", "Equity",
  "Sales", "Non-operating revenues",
  "CoGS", "SG&A", "Labor", "Depreciation", "Interest",
  "PPE", "MAT", "WIP", "FG",
  "ETI", "DE", "DR", "EQ",
  "Direct Removals", "External Offsets",
  "CEGS", "SG&A (CE)", "Depreciation (CE)"
];

// Global variables for transaction popup management
let txEntryListDiv = null;        // Container for displaying transaction entries
let currentRowIdx = null;         // Currently selected transaction row
let showSolutionActive = false;   // Flag to track if solution is currently displayed

/**
 * Smart number parser that handles both German format input and already converted numbers
 * @param {string} value - The value to parse
 * @returns {number} - The parsed number or NaN if invalid
 */
function parseSmartNumber(value) {
  return window.BalanceCalculator ? window.BalanceCalculator.parseNumber(value) : (parseFloat(value) || NaN);
}

function isStudentEntryLocked() {
  return Boolean(
    window.studentGameAssessmentMode ||
    window.studentGameAssessmentSubmitted ||
    showSolutionActive ||
    document.querySelector('#studentTable tr.row-solution-active')
  );
}

function clearStudentEntryCell(td, options = {}) {
  if (!td) return;
  td.textContent = "";
  delete td.dataset.userValue;
  td.classList.remove('booking-extra', 'booking-wrong', 'booking-missing', 'booking-correct', 'solution-match', 'has-solution', 'solution-only', 'has-solution-difference');
  delete td.dataset.solutionValue;
  if (td.dataset.bookingTitle === '1' || td.dataset.solutionTitle === '1') {
    td.removeAttribute('title');
    delete td.dataset.bookingTitle;
    delete td.dataset.solutionTitle;
  }
  if (!options.skipRecalculate) {
    clearCellHighlights();
    checkBookingsActive = false;
    setFeedbackLegend(null);
    updateClosingBalance();
  }
}

function setStudentEntryCell(td, value, options = {}) {
  if (!td) return;
  const normalized = value === undefined || value === null ? "" : String(value).trim();
  if (normalized === "") {
    clearStudentEntryCell(td, options);
    return;
  }

  td.textContent = "";
  td.dataset.userValue = normalized;

  const wrapper = document.createElement("div");
  wrapper.className = "student-cell-entry";

  const valueEl = document.createElement("span");
  valueEl.className = "student-cell-entry-value";
  valueEl.textContent = normalized;
  wrapper.appendChild(valueEl);

  if (!window.studentGameIsBasicExample) {
    const deleteBtn = document.createElement("button");
    deleteBtn.type = "button";
    deleteBtn.className = "student-cell-delete";
    deleteBtn.title = "Remove this entry";
    deleteBtn.setAttribute("aria-label", "Remove this entry");
    deleteBtn.textContent = "\u00D7";
    deleteBtn.addEventListener("click", event => {
      event.preventDefault();
      event.stopPropagation();
      if (isStudentEntryLocked()) return;
      clearStudentEntryCell(td);
    });
    wrapper.appendChild(deleteBtn);
  }

  td.appendChild(wrapper);
}

function refreshStudentEntryCells(root = document) {
  const scope = root || document;
  scope.querySelectorAll('#studentTable td[data-user-value]').forEach(td => {
    setStudentEntryCell(td, td.dataset.userValue, { skipRecalculate: true });
  });
}

/**
 * Populates the account dropdown menu in the transaction popup
 * Creates options for all available accounts from the headers array
 */
function populateNewTxAccountDropdown() {
  const select = document.getElementById("newTxAccount");
  select.innerHTML = '';
  headers.forEach((acc, i) => {
    const opt = document.createElement('option');
    opt.value = i;
    opt.textContent = acc;
    select.appendChild(opt);
  });
}

/**
 * Shows the transaction entry popup for a specific transaction
 * @param {string} desc - Transaction description to display
 * @param {number} rowIdx - Index of the transaction row
 */
function showTransactionPopup(desc, rowIdx) {
  if (typeof clearAllRowSolutions === 'function') clearAllRowSolutions();
  document.getElementById("overlay").style.display = "block";
  document.getElementById("transactionPopup").style.display = "block";
  document.getElementById("popupTransactionDesc").value = desc;
  document.getElementById("newTxAmount").value = "";
  document.getElementById("newTxAccount").selectedIndex = 0;
  txEntryListDiv = document.querySelector('.accountValueInputs');
  txEntryListDiv.innerHTML = "";
  populateNewTxAccountDropdown();
  currentRowIdx = rowIdx;
}

/**
 * Hides the transaction entry popup and resets all values
 */
function hideTransactionPopup() {
  document.getElementById("overlay").style.display = "none";
  document.getElementById("transactionPopup").style.display = "none";
  currentRowIdx = null;
}

/**
 * Adds a new account entry to the transaction entry list
 * Validates input and prevents duplicate account selections
 */
function addTxEntryToList() {
  const amount = parseGermanNumber(document.getElementById("newTxAmount").value);
  const accIdx = parseInt(document.getElementById("newTxAccount").value, 10);
  const accName = headers[accIdx];
  
  // Validate input
  if (isNaN(amount) || amount === 0 || isNaN(accIdx)) {
    alert("Please enter a valid amount and account.");
    return;
  }
  
  // Error-Check: Account cannot be selected twice
  const existing = Array.from(txEntryListDiv.children).some(e => parseInt(e.dataset.idx, 10) === accIdx);
  if (existing) {
    alert("You cannot select the same account more than once for this transaction.");
    return;
  }
  
  // Create and add the entry element
  const entry = document.createElement("div");
  entry.className = "student-entry";
  entry.dataset.idx = accIdx;
  entry.dataset.amount = amount;

  const label = document.createElement("span");
  label.textContent = `${accName}: ${formatDE(amount)}`;
  entry.appendChild(label);
  
  // Add remove button
  const removeBtn = document.createElement("button");
  removeBtn.textContent = "\u00D7";
  removeBtn.className = "student-entry-remove";
  removeBtn.title = "Remove entry";
  removeBtn.onclick = () => entry.remove();
  entry.appendChild(removeBtn);
  
  txEntryListDiv.appendChild(entry);
  
  // Clear input fields and focus amount input for next entry
  document.getElementById("newTxAmount").value = "";
  document.getElementById("newTxAccount").selectedIndex = 0;
  document.getElementById("newTxAmount").focus();
}

/**
 * Commits the multi-entry transaction to the table
 * Processes all entries and updates the corresponding table cells
 */
function commitMultiEntryTransaction() {
  const desc = document.getElementById("popupTransactionDesc").value.trim();
  if (!desc) {
    alert("please enter a transaction description");
    return;
  }
  
  // Add pending entry if present (user didn't click Add button for last entry)
  const pendingAmount = parseGermanNumber(document.getElementById("newTxAmount").value);
  const pendingIdx = parseInt(document.getElementById("newTxAccount").value, 10);
  
  // Error-Check: Account cannot be selected twice (also for the last Add before Submit)
  if (!isNaN(pendingAmount) && pendingAmount !== 0 && !isNaN(pendingIdx)) {
    const alreadyExists = Array.from(txEntryListDiv.children).some(e => parseInt(e.dataset.idx, 10) === pendingIdx);
    if (alreadyExists) {
      alert("You cannot select the same account more than once for this transaction.");
      return;
    }
    
    const accName = headers[pendingIdx];
    const entry = document.createElement("div");
    entry.className = "student-entry";
    entry.dataset.idx = pendingIdx;
    entry.dataset.amount = pendingAmount;

    const label = document.createElement("span");
    label.textContent = `${accName}: ${formatDE(pendingAmount)}`;
    entry.appendChild(label);
    
    const removeBtn = document.createElement("button");
    removeBtn.textContent = "\u00D7";
    removeBtn.className = "student-entry-remove";
    removeBtn.title = "Remove entry";
    removeBtn.onclick = () => entry.remove();
    entry.appendChild(removeBtn);
    
    txEntryListDiv.appendChild(entry);
    document.getElementById("newTxAmount").value = "";
    document.getElementById("newTxAccount").selectedIndex = 0;
  }
  
  const entries = Array.from(txEntryListDiv.children);
  if (entries.length < 1) {
    alert("please add at least one account entry.");
    return;
  }
  // Update table cells with entered values (only update, do not delete existing values)
  if (currentRowIdx !== null) {
    const row = document.querySelector(`#studentTable tbody tr[data-rowidx="${currentRowIdx}"]`);
    if (row) {
      // Enter/overwrite only the entries from entries, leave other cells unchanged
      entries.forEach(e => {
        const idx = parseInt(e.dataset.idx, 10);
        const amount = e.dataset.amount;
        const td = row.querySelector(`td[data-colidx="${idx}"]`);
        if (td) setStudentEntryCell(td, amount);
      });
    }
  }
  hideTransactionPopup();
  updateClosingBalance();
}

function formatDE(n) {
  return window.BalanceCalculator ? window.BalanceCalculator.formatNumber(n) : String(n);
}

function setNumberCell(id, value) {
  const td = document.getElementById(id);
  if (!td) return;
  td.classList.remove("positive", "negative");
  const num = (typeof value === "string") ? parseSmartNumber(value) : value;
  if (num === "" || num === null || num === undefined || Number.isNaN(num)) {
    td.textContent = "";
    return;
  }
  td.textContent = formatDE(num);
}

function clearCell(id) {
  const td = document.getElementById(id);
  if (td) {
    td.textContent = "";
    td.classList.remove("positive", "negative");
  }
}

function setProfitCell(id, value) {
  const td = document.getElementById(id);
  if (!td) return;
  const num = (typeof value === "string") ? parseSmartNumber(value) : value;
  td.classList.remove("positive", "negative");
  if (!isNaN(num) && num !== 0) {
    if (num > 0) td.classList.add("positive");
    else if (num < 0) td.classList.add("negative");
    td.textContent = formatDE(num);
  } else {
    td.textContent = "";
  }
}

/**
 * Calculates and updates the closing balance for all accounts
 * Sums all transaction values per column and displays them in the closing balance row
 */
function updateClosingBalance() {
  // Get all data rows including opening balance (excluding only closing balance, sum and profit rows)
  const rows = Array.from(document.querySelectorAll('#studentTable tbody tr'))
    .filter(tr => !tr.classList.contains('closing-balance-row') && 
                  !tr.classList.contains('sum-groups-row') && 
                  !tr.classList.contains('profit-row'));

  // Calculate sum for each column (account) - now includes opening balance values
  for (let col = 0; col < headers.length; col++) {
    const sum = window.BalanceCalculator ? window.BalanceCalculator.calculateColumnSum(rows, col, true) : 0;
    
    // Update closing balance cell
    const closingTd = document.getElementById('closing' + col);
    if (closingTd) closingTd.textContent = sum !== 0 ? formatDE(sum) : '';
  }
  
  // Update Sum of Groups only when Show Solution is not active
  if (!showSolutionActive) {
    updateSumOfGroups();
    updateProfitCalculation();
  }
}

/**
 * Calculates and displays sums for each main accounting group
 * Groups accounts into categories and calculates subtotals
 */
function updateSumOfGroups() {
  // Clear all Sum cells first
  for (let i = 0; i < 31; i++) {
    const sumTd = document.getElementById('sumgroups' + i);
    if (sumTd) sumTd.textContent = '';
  }

  // Define the groups based on the fixed data structure
  // Each group has specific sum positions and corresponding value positions
  
  // Assets Sum (Position 5 = "Sum" label, Position 6 = calculated value) 
  let assetsSum = 0;
  for (let col = 0; col <= 6; col++) { // Cash to Pre-payments (Columns 0-6)
    const closingTd = document.getElementById('closing' + col);
    if (closingTd && closingTd.textContent.trim() !== '') {
      const val = parseSmartNumber(closingTd.textContent);
      if (!isNaN(val)) assetsSum += val;
    }
  }
  if (assetsSum !== 0) {
    document.getElementById('sumgroups5').textContent = 'Sum';
    setNumberCell('sumgroups6', assetsSum);
  }

  // Liabilities Sum (Position 9 = "Sum" label, Position 10 = calculated value) 
  let liabilitiesSum = 0;
  for (let col = 7; col <= 10; col++) { // Loans to Equity (Columns 7-10)
    const closingTd = document.getElementById('closing' + col);
    if (closingTd && closingTd.textContent.trim() !== '') {
      const val = parseSmartNumber(closingTd.textContent);
      if (!isNaN(val)) liabilitiesSum += val;
    }
  }
  if (liabilitiesSum !== 0) {
    document.getElementById('sumgroups9').textContent = 'Sum';
    setNumberCell('sumgroups10', liabilitiesSum);
  }

  // Revenues Sum (Position 11 = "Sum" label, Position 12 = calculated value) 
  let revenuesSum = 0;
  for (let col = 11; col <= 12; col++) { // Sales to Non-operating revenues (Columns 11-12)
    const closingTd = document.getElementById('closing' + col);
    if (closingTd && closingTd.textContent.trim() !== '') {
      const val = parseSmartNumber(closingTd.textContent);
      if (!isNaN(val)) revenuesSum += val;
    }
  }
  if (revenuesSum !== 0) {
    document.getElementById('sumgroups11').textContent = 'Sum';
    setNumberCell('sumgroups12', revenuesSum);
  }

  // Expenses Sum (Position 16 = "Sum" label, Position 17 = calculated value) 
  let expensesSum = 0;
  for (let col = 13; col <= 17; col++) { // CoGS to Interest (Columns 13-17)
    const closingTd = document.getElementById('closing' + col);
    if (closingTd && closingTd.textContent.trim() !== '') {
      const val = parseSmartNumber(closingTd.textContent);
      if (!isNaN(val)) expensesSum += val;
    }
  }
  if (expensesSum !== 0) {
    document.getElementById('sumgroups16').textContent = 'Sum';
    setNumberCell('sumgroups17', expensesSum);
  }

  // CO2 in Assets Sum (Position 20 = "Sum" label, Position 21 = calculated value) 
  let co2AssetsSum = 0;
  for (let col = 18; col <= 21; col++) { // PPE to FG (CO2) (Columns 18-21)
    const closingTd = document.getElementById('closing' + col);
    if (closingTd && closingTd.textContent.trim() !== '') {
      const val = parseSmartNumber(closingTd.textContent);
      if (!isNaN(val)) co2AssetsSum += val;
    }
  }
  if (co2AssetsSum !== 0) {
    document.getElementById('sumgroups20').textContent = 'Sum';
    setNumberCell('sumgroups21', co2AssetsSum);
  }

  // CO2 in Liabilities Sum (Position 24 = "Sum" label, Position 25 = calculated value) 
  let co2LiabilitiesSum = 0;
  for (let col = 22; col <= 25; col++) { // ETI to EQ (CO2) (Columns 22-25)
    const closingTd = document.getElementById('closing' + col);
    if (closingTd && closingTd.textContent.trim() !== '') {
      const val = parseSmartNumber(closingTd.textContent);
      if (!isNaN(val)) co2LiabilitiesSum += val;
    }
  }
  if (co2LiabilitiesSum !== 0) {
    document.getElementById('sumgroups24').textContent = 'Sum';
    setNumberCell('sumgroups25', co2LiabilitiesSum);
  }

  // Offsets Sum (Position 26 = "Sum" label, Position 27 = calculated value) 
  let offsetsSum = 0;
  for (let col = 26; col <= 27; col++) { // Direct Removals to External Offsets
    const closingTd = document.getElementById('closing' + col);
    if (closingTd && closingTd.textContent.trim() !== '') {
      const val = parseSmartNumber(closingTd.textContent);
      if (!isNaN(val)) offsetsSum += val;
    }
  }
  if (offsetsSum !== 0) {
    document.getElementById('sumgroups26').textContent = 'Sum';
    setNumberCell('sumgroups27', offsetsSum);
  }

  // CE Expenses Sum (Position 29 = "Sum" label, Position 30 = calculated value) 
  let ceExpensesSum = 0;
  for (let col = 28; col <= 30; col++) { // CEGS to Depreciation (CE) (Columns 28-30)
    const closingTd = document.getElementById('closing' + col);
    if (closingTd && closingTd.textContent.trim() !== '') {
      const val = parseSmartNumber(closingTd.textContent);
      if (!isNaN(val)) ceExpensesSum += val;
    }
  }
  if (ceExpensesSum !== 0) {
    document.getElementById('sumgroups29').textContent = 'Sum';
    setNumberCell('sumgroups30', ceExpensesSum);
  }
}

/**
 * Calculates and displays profit figures for different categories
 * Computes Equity Profit, Financial Profit, and CE (Carbon/Environmental) Profit
 */
function updateProfitCalculation() {
  // Check if there are any entries in the transaction rows
  const transactionRows = document.querySelectorAll('#studentTable tbody tr:not(.opening-balance-row):not(.closing-balance-row):not(.sum-groups-row):not(.profit-row)');
  let hasAnyEntry = false;
  
  // Determine if any transaction entries exist
  transactionRows.forEach(row => {
    const cells = row.querySelectorAll('td[data-colidx]');
    cells.forEach(cell => {
      if (cell.textContent.trim() !== '') {
        hasAnyEntry = true;
      }
    });
  });
  
  // If no entries exist, clear all Profit cells and exit
  if (!hasAnyEntry) {
    clearCell('profit10');  // Equity Profit
    clearCell('profit16');  // Financial Profit Label
    clearCell('profit17');  // Financial Profit Value
    clearCell('profit29');  // CE Profit Label
    clearCell('profit30');  // CE Profit Value
return;

  }
  
  // 1. Equity Profit Calculation (Closing Balance - Opening Balance in Equity column)
  const equityColIndex = 10;  // Equity column index
  
  // Check if there are any entries in the Equity column in transaction rows
  let hasEquityEntry = false;
  transactionRows.forEach(row => {
    const equityCell = row.querySelector(`td[data-colidx="${equityColIndex}"]`);
    if (equityCell && equityCell.textContent.trim() !== '') {
      hasEquityEntry = true;
    }
  });
  
  // Calculate and display Equity Profit if equity transactions exist
  if (hasEquityEntry) {
    const openingBalanceRow = document.querySelector('tr.opening-balance-row');
    const openingEquityTd = openingBalanceRow ? openingBalanceRow.querySelector(`td[data-colidx="${equityColIndex}"]`) : null;
    const openingValue = openingEquityTd ? parseSmartNumber(openingEquityTd.textContent) || 0 : 0;
    
    const closingEquityTd = document.getElementById('closing' + equityColIndex);
    const closingValue = closingEquityTd ? parseSmartNumber(closingEquityTd.textContent) || 0 : 0;
    
    const equityProfit = closingValue - openingValue;
    const profitTd = document.getElementById('profit' + equityColIndex);
    if (profitTd) {
      if (equityProfit !== 0) setNumberCell('profit' + equityColIndex, equityProfit);
      else profitTd.textContent = '';
    }
  } else {
    // Clear Equity Profit if no entries in Equity column
    const profitTd = document.getElementById('profit' + equityColIndex);
    if (profitTd) {
      profitTd.textContent = '';
    }
  }
  
  // 2. Financial Profit Calculation (Revenues - Expenses)
  
  // Calculate total revenues from columns 11-12 (Sales, Non-operating revenues)
  let revenuesTotal = 0;
  for (let col = 11; col <= 12; col++) {
    const closingTd = document.getElementById('closing' + col);
    if (closingTd && closingTd.textContent.trim() !== '') {
      const val = parseSmartNumber(closingTd.textContent);
      if (!isNaN(val)) revenuesTotal += val;
    }
  }
  
  // Calculate total expenses from columns 13-17 (CoGS, SG&A, Labor, Depreciation, Interest)
  let expensesTotal = 0;
  for (let col = 13; col <= 17; col++) {
    const closingTd = document.getElementById('closing' + col);
    if (closingTd && closingTd.textContent.trim() !== '') {
      const val = parseSmartNumber(closingTd.textContent);
      if (!isNaN(val)) expensesTotal += val;
    }
  }
  
  const financialProfit = revenuesTotal - expensesTotal;
  
  // Display Financial Profit: Position 16 = "Profit" label, Position 17 = calculated value
  if (financialProfit !== 0) {
  document.getElementById('profit16').textContent = 'Profit'; // Label bleibt normal
  setProfitCell('profit17', financialProfit);                 // VALUE -> grün/rot + formatiert
}

  
  // 3. CE (Carbon/Environmental) Profit Calculation (Offsets - CE Expenses)
  
  // Calculate total offsets from columns 26-27 (Direct Removals, External Offsets)
  let offsetsTotal = 0;
  for (let col = 26; col <= 27; col++) {
    const closingTd = document.getElementById('closing' + col);
    if (closingTd && closingTd.textContent.trim() !== '') {
      const val = parseSmartNumber(closingTd.textContent);
      if (!isNaN(val)) offsetsTotal += val;
    }
  }
  
  // Calculate total CE expenses from columns 28-30 (CEGS, SG&A (CE), Depreciation (CE))
  let ceExpensesTotal = 0;
  for (let col = 28; col <= 30; col++) {
    const closingTd = document.getElementById('closing' + col);
    if (closingTd && closingTd.textContent.trim() !== '') {
      const val = parseSmartNumber(closingTd.textContent);
      if (!isNaN(val)) ceExpensesTotal += val;
    }
  }
  
  const ceProfit = offsetsTotal - ceExpensesTotal;
  
  // Display CE Profit: Position 29 = "Profit" label, Position 30 = calculated value
  if (ceProfit !== 0) {
  document.getElementById('profit29').textContent = 'Profit'; // Label
  setProfitCell('profit30', ceProfit);                        // VALUE → grün/rot + formatiert
}

}

// Initialize the application when DOM is loaded
document.addEventListener("DOMContentLoaded", function() {
  // Update calculations on page load
  updateClosingBalance();
  
  // Set up event handlers for popup interactions
  const cancelTxBtn = document.getElementById("cancelTxBtn");
  const addTxEntryBtn = document.getElementById("addTxEntryBtn");
  const confirmTxBtn = document.getElementById("confirmTxBtn");
  if (cancelTxBtn) cancelTxBtn.onclick = hideTransactionPopup;
  if (addTxEntryBtn) addTxEntryBtn.onclick = addTxEntryToList;
  if (confirmTxBtn) confirmTxBtn.onclick = commitMultiEntryTransaction;
  
  // Set up click handlers for all transaction buttons
  document.querySelectorAll(".open-tx-popup").forEach(btn => {
    btn.onclick = function() {
      if (window.studentGameAssessmentSubmitted) return;
      showTransactionPopup(this.dataset.desc, this.dataset.rowidx);
    };
  });
  document.querySelectorAll(".row-solution-btn").forEach(btn => {
    btn.onclick = function() {
      if (window.studentGameAssessmentMode || window.studentGameAssessmentSubmitted) return;
      if (typeof showRowSolution === 'function') showRowSolution(this.dataset.rowidx);
    };
  });

});
</script>

<!-- Load reference data from external file for solution checking -->
<script src="StudentGame_Check.php"></script>

<script>
/**
 * Helper function: normalize value for robust number comparison
 * Removes formatting characters and converts to standardized number format
 * @param {any} val - Value to normalize (can be string, number, null, undefined)
 * @returns {string} - Normalized string representation of the number
 */
function normalizeValue(val) {
  if (val === undefined || val === null) return "";
  let s = String(val).replace(/\s/g, '').replace(/€/g, '');
  if (s === "" || s === "-") return "";

  if (s.includes(",") && s.includes(".")) {
    s = s.replace(/\./g, '').replace(/,/g, '.');
  } else if (s.includes(",")) {
    s = s.replace(/,/g, '.');
  } else if (/^-?\d{1,3}(\.\d{3})+$/.test(s)) {
    s = s.replace(/\./g, '');
  }

  let num = Number(s);
  if (!isNaN(num)) return num.toString();
  return s;
}

function isNormalizedNumber(value) {
  return value !== "" && !Number.isNaN(Number(value));
}

/**
 * Removes error highlighting from all table cells
 */
function clearCellHighlights() {
  document.querySelectorAll('#studentTable td[data-colidx]').forEach(td => {
    td.classList.remove('booking-extra', 'booking-wrong', 'booking-missing', 'booking-correct');
    if (td.dataset.bookingTitle === '1') {
      td.removeAttribute('title');
      delete td.dataset.bookingTitle;
    }
  });
}

function getCellUserValue(td) {
  if (!td) return "";
  if (td.dataset.userValue !== undefined) return td.dataset.userValue;
  const clone = td.cloneNode(true);
  clone.querySelectorAll('.solution-value').forEach(el => el.remove());
  clone.querySelectorAll('button, input, select, textarea, .student-cell-delete').forEach(el => el.remove());
  return clone.textContent.trim();
}

function clearSolutionOverlays(root = document) {
  const scope = root || document;
  scope.querySelectorAll('.solution-value').forEach(el => el.remove());
  scope.querySelectorAll('.student-cell-value').forEach(el => {
    const td = el.closest('td');
    if (!td) return;
    td.insertBefore(document.createTextNode(el.textContent), el);
    el.remove();
  });
  scope.querySelectorAll('.has-solution, .solution-only, .has-solution-difference, .summary-solution-cell').forEach(td => {
    td.classList.remove('has-solution', 'solution-only', 'has-solution-difference', 'summary-solution-cell');
    delete td.dataset.solutionValue;
    if (td.dataset.solutionTitle === '1') {
      td.removeAttribute('title');
      delete td.dataset.solutionTitle;
    }
  });
  scope.querySelectorAll('.solution-match').forEach(td => {
    td.classList.remove('solution-match');
    delete td.dataset.solutionValue;
    if (td.dataset.solutionTitle === '1') {
      td.removeAttribute('title');
      delete td.dataset.solutionTitle;
    }
  });
  refreshStudentEntryCells(scope);
}

function setSolutionOverlay(td, rawValue) {
  if (!td) return;
  td.querySelectorAll('.solution-value').forEach(el => el.remove());
  td.classList.remove('solution-match', 'has-solution', 'solution-only', 'has-solution-difference', 'summary-solution-cell');
  delete td.dataset.solutionValue;
  if (td.dataset.solutionTitle === '1') {
    td.removeAttribute('title');
    delete td.dataset.solutionTitle;
  }

  const value = rawValue !== undefined && rawValue !== null ? String(rawValue).trim() : "";
  if (value === "") return;

  const userValue = getCellUserValue(td);
  const userNorm = normalizeValue(userValue);
  const solutionNorm = normalizeValue(value);
  if (!isNormalizedNumber(solutionNorm)) return;

  if (userNorm !== "" && userNorm === solutionNorm) {
    td.classList.add('solution-match');
    td.dataset.solutionValue = value;
    td.title = `Your entry matches the solution: ${value}`;
    td.dataset.solutionTitle = '1';
    return;
  }

  td.dataset.solutionValue = value;
  td.classList.add('has-solution');
  if (td.closest('.closing-balance-row, .sum-groups-row, .profit-row')) {
    td.classList.add('summary-solution-cell');
  }
  const solution = document.createElement('span');
  solution.className = 'solution-value';

  if (userNorm === "") {
    td.classList.add('solution-only');
    solution.textContent = value;
    td.title = `Instructor solution: ${value}`;
    td.dataset.solutionTitle = '1';
  } else if (userNorm !== solutionNorm) {
    td.classList.add('has-solution-difference');
    solution.classList.add('solution-difference');
    solution.textContent = value;
    td.title = `Your entry: ${userValue}\nSolution: ${value}`;
    td.dataset.solutionTitle = '1';

    const currentNodes = Array.from(td.childNodes).filter(node => {
      if (node.nodeType === Node.ELEMENT_NODE && node.classList?.contains('solution-value')) return false;
      return (node.textContent || '').trim() !== '';
    });

    if (!td.querySelector('.student-cell-value') && currentNodes.length > 0) {
      const userDisplay = document.createElement('span');
      userDisplay.className = 'student-cell-value';
      userDisplay.textContent = userValue;
      currentNodes.forEach(node => node.remove());
      td.appendChild(userDisplay);
    }
  } else {
    return;
  }

  td.appendChild(solution);
}

function clearAllRowSolutions() {
  document.querySelectorAll('#studentTable tbody tr.row-solution-active').forEach(row => {
    clearSolutionOverlays(row);
    row.classList.remove('row-solution-active');
    const button = row.querySelector('.row-solution-btn');
    if (button) {
      button.classList.remove('is-active');
      button.title = 'Show solution for this row';
      button.setAttribute('aria-pressed', 'false');
    }
  });
  if (!showSolutionActive && typeof checkBookingsActive !== 'undefined' && !checkBookingsActive) {
    setFeedbackLegend(null);
  }
}

function showRowSolution(rowIdx) {
  if (window.studentGameAssessmentMode || window.studentGameAssessmentSubmitted) return;
  if (!window.referenceData || !Array.isArray(window.referenceData)) {
    alert("Reference data not loaded!");
    return;
  }
  if (showSolutionActive) showSolution();

  const row = Array.from(document.querySelectorAll('#studentTable tbody tr[data-rowidx]'))
    .find(candidate => candidate.dataset.rowidx === String(rowIdx));
  const refRow = window.referenceData[Number(rowIdx)];
  if (!row || !refRow) return;

  const wasActive = row.classList.contains('row-solution-active');
  clearAllRowSolutions();
  if (wasActive) return;

  row.querySelectorAll('td[data-colidx]').forEach((td, index) => {
    setSolutionOverlay(td, refRow[index + 1]);
  });
  row.classList.add('row-solution-active');
  const button = row.querySelector('.row-solution-btn');
  if (button) {
    button.classList.add('is-active');
    button.title = 'Hide solution for this row';
    button.setAttribute('aria-pressed', 'true');
  }
  clearCellHighlights();
  checkBookingsActive = false;
  setFeedbackLegend('solution');
}

// Global flag to track Check Bookings state
let checkBookingsActive = false;

function setFeedbackLegend(type, counts = null) {
  const legend = document.getElementById('bookingFeedbackLegend');
  if (!legend) return;
  legend.classList.remove('is-visible');
  legend.innerHTML = '';

  if (type === 'check') {
    const suffix = counts
      ? ` <span class="feedback-count">Correct ${counts.correct} · Wrong place ${counts.extra} · Wrong value ${counts.wrong} · Missing ${counts.missing}</span>`
      : '';
    legend.innerHTML = '<span class="feedback-key correct">Correct</span><span class="feedback-key extra">Wrong place</span><span class="feedback-key wrong">Wrong value</span><span class="feedback-key missing">Missing entry</span>' + suffix;
    if (counts && counts.extra + counts.wrong + counts.missing === 0 && counts.correct > 0) {
      legend.innerHTML = '<span class="feedback-key solution">Checked entries look good</span>';
    }
  } else if (type === 'solution') {
    legend.innerHTML = '<span class="feedback-key yours">Your entry</span><span class="feedback-key solution">Instructor solution</span>';
  }

  if (legend.innerHTML) legend.classList.add('is-visible');
}

/**
 * Toggles the booking check functionality
 * Compares student entries with reference solution and highlights errors
 */
function checkBookings() {
  if (window.studentGameAssessmentMode) return;
  if (!checkBookingsActive) {
    clearCellHighlights();
    const feedbackCounts = { correct: 0, extra: 0, wrong: 0, missing: 0 };
    
    // Verify reference data is loaded
    if (!window.referenceData || !Array.isArray(window.referenceData)) {
      alert("Reference data not loaded!");
      return;
    }
    
    const table = document.getElementById('studentTable');
    const rows = table.querySelectorAll('tbody tr:not(.closing-balance-row):not(.sum-groups-row):not(.profit-row)');
    
    // Compare each row with reference data
    for (let r = 0; r < rows.length && r < window.referenceData.length; r++) {
      const tds = rows[r].querySelectorAll('td[data-colidx]');
      
      // Check if student has entered any values in this row
      const hasUserEntry = Array.from(tds).some(td => normalizeValue(getCellUserValue(td)) !== "");
      if (!hasUserEntry) continue; // Skip completely empty rows
      
      const refRow = window.referenceData[r];
      if (!refRow) continue;
      
      // Compare each cell with reference value
      for (let c = 0; c < tds.length && c + 1 < refRow.length; c++) {
        const userVal = normalizeValue(getCellUserValue(tds[c]));
        const refVal = normalizeValue(refRow[c + 1]);
        
        // Error conditions:
        // 1. Student entered value but reference shows empty
        if (userVal !== "" && refVal === "") {
          tds[c].classList.add('booking-extra');
          tds[c].title = 'Wrong place: this account should stay empty.';
          tds[c].dataset.bookingTitle = '1';
          feedbackCounts.extra++;
        }
        // 2. Both values exist but are different
        else if (refVal !== "" && userVal !== "" && userVal !== refVal) {
          tds[c].classList.add('booking-wrong');
          tds[c].title = 'Wrong value: this is the right account, but the amount differs.';
          tds[c].dataset.bookingTitle = '1';
          feedbackCounts.wrong++;
        }
        // 3. Student entered the exact expected value
        else if (refVal !== "" && userVal !== "" && userVal === refVal) {
          tds[c].classList.add('booking-correct');
          tds[c].title = 'Correct: this entry matches the instructor solution.';
          tds[c].dataset.bookingTitle = '1';
          feedbackCounts.correct++;
        }
        // 3. Reference has value but student left empty
        else if (refVal !== "" && userVal === "") {
          tds[c].classList.add('booking-missing');
          tds[c].title = 'Missing entry: a value belongs in this account.';
          tds[c].dataset.bookingTitle = '1';
          feedbackCounts.missing++;
        }
      }
    }
    setFeedbackLegend('check', feedbackCounts);
    checkBookingsActive = true;
  } else {
    // Turn off error checking
    clearCellHighlights();
    setFeedbackLegend(null);
    checkBookingsActive = false;
  }
}

// Initialize button handlers when DOM is loaded
document.addEventListener("DOMContentLoaded", function() {
  const checkBookingsBtn = document.getElementById("checkBookingsBtn");
  if (checkBookingsBtn) checkBookingsBtn.onclick = checkBookings;
  const showSolutionBtn = document.getElementById("showSolutionBtn");
  if (showSolutionBtn) showSolutionBtn.onclick = showSolution;
});
</script>


<script>
/**
 * Toggles the display of the complete solution
 * Shows/hides all correct answers and disables/enables transaction entry
 */
function showSolution(options = {}) {
  const allowAssessmentSolution = Boolean(options && options.allowAssessment);
  if (window.studentGameAssessmentMode && !allowAssessmentSolution) return;
  // Verify reference data is available
  if (!window.referenceData || !Array.isArray(window.referenceData)) {
    alert("Reference data not loaded!");
    return;
  }
  
  // Get all table elements for manipulation
  const rows = document.querySelectorAll('#studentTable tbody tr:not(.closing-balance-row):not(.sum-groups-row):not(.profit-row)');
  const addButtons = document.querySelectorAll('.open-tx-popup');
  const rowSolutionButtons = document.querySelectorAll('.row-solution-btn');
  const closingRow = document.querySelector('tr.closing-balance-row');
  const closingTds = closingRow ? closingRow.querySelectorAll('td[id^="closing"]') : [];
  const sumGroupsRow = document.querySelector('tr.sum-groups-row');
  const sumGroupsTds = sumGroupsRow ? sumGroupsRow.querySelectorAll('td[id^="sumgroups"]') : [];
  const profitRow = document.querySelector('tr.profit-row');
  const profitTds = profitRow ? profitRow.querySelectorAll('td[id^="profit"]') : [];
  const table = document.getElementById('studentTable');

  if (!showSolutionActive) {
    // === SHOW SOLUTION ===
    clearAllRowSolutions();
    clearSolutionOverlays();
    setFeedbackLegend('solution');
    
    // Show reference values without overwriting the student's own entries.
    for (let r = 0; r < rows.length && r < window.referenceData.length - 1; r++) {
      const tds = rows[r].querySelectorAll('td[data-colidx]');
      const refRow = window.referenceData[r];
      if (!refRow) continue;
      
      for (let c = 0; c < tds.length && c + 1 < refRow.length; c++) {
        setSolutionOverlay(tds[c], refRow[c + 1]);
        tds[c].classList.remove('booking-extra', 'booking-wrong', 'booking-missing');
      }
    }
    
    // Show Closing Balance reference values as overlays.
    const refClosing = window.referenceData[window.referenceData.length - 3];
    if (closingRow && refClosing) {
      for (let c = 0; c < closingTds.length && c + 1 < refClosing.length; c++) {
        setSolutionOverlay(closingTds[c], refClosing[c + 1]);
      }
    }
    
    // Show Sum of Groups reference values as overlays.
    const refSumGroups = window.referenceData[window.referenceData.length - 2];
    if (sumGroupsRow && refSumGroups) {
      for (let c = 0; c < sumGroupsTds.length && c + 1 < refSumGroups.length; c++) {
        setSolutionOverlay(sumGroupsTds[c], refSumGroups[c + 1]);
      }
    }
    
    // Show Profit reference values as overlays.
    const refProfit = window.referenceData[window.referenceData.length - 1];
    if (profitRow && refProfit) {
      for (let c = 0; c < profitTds.length && c + 1 < refProfit.length; c++) {
        setSolutionOverlay(profitTds[c], refProfit[c + 1]);
      }
    }
    
    // Clear any error highlighting and disable transaction entry
    clearCellHighlights();
    checkBookingsActive = false;
    addButtons.forEach(btn => btn.disabled = true);
    rowSolutionButtons.forEach(btn => btn.disabled = true);
    showSolutionActive = true;
    if (table) table.classList.add('solution-view-active');
    
  } else {
    // === HIDE SOLUTION ===
    clearSolutionOverlays();
    setFeedbackLegend(null);

    // Re-enable transaction entry and recalculate
    addButtons.forEach(btn => btn.disabled = false);
    rowSolutionButtons.forEach(btn => {
      btn.disabled = Boolean(window.studentGameAssessmentMode);
      btn.title = window.studentGameAssessmentMode ? '' : 'Show solution for this row';
    });
    showSolutionActive = false;
    if (table) table.classList.remove('solution-view-active');
    updateClosingBalance();
  }
}

// Initialize solution toggle functionality
document.addEventListener("DOMContentLoaded", function() {
  const checkBookingsBtn = document.getElementById("checkBookingsBtn");
  if (checkBookingsBtn) checkBookingsBtn.onclick = checkBookings;
  const showSolutionBtn = document.getElementById("showSolutionBtn");
  if (showSolutionBtn) showSolutionBtn.onclick = showSolution;
});
</script>


<style>
/* FIX: make Unlinked/Linked radio-buttons visible & clickable */
.txTypeRadio {
  appearance: auto !important;
  -webkit-appearance: radio !important;
  position: static !important;
  opacity: 1 !important;
  margin-right: 4px;
  cursor: pointer;
}

.txPopup label {
  cursor: pointer;
}
</style>






<style>
/* === FINAL TABLE LAYOUT OVERRIDES === */
.sg-btn,
.mode-btn {
  border-radius: 12px !important;
}

.mode-btn {
  border-radius: 999px !important;
}

#studentTable {
  table-layout: fixed !important;
  border-collapse: separate !important;
  border-spacing: 0 !important;
  border-radius: 0 !important;
  box-shadow: none !important;
  margin-bottom: 0 !important;
  overflow: visible !important;
  width: calc(var(--student-index-col) + var(--student-desc-col) + (var(--visible-account-cols) * var(--student-account-col))) !important;
  min-width: calc(var(--student-index-col) + var(--student-desc-col) + (var(--visible-account-cols) * var(--student-account-col))) !important;
}

#studentTable thead,
#studentTable tbody,
#studentTable tr {
  overflow: visible !important;
}

#studentTable th,
#studentTable td {
  box-sizing: border-box !important;
}

#studentTable th:first-child,
#studentTable td:first-child {
  width: var(--student-index-col) !important;
  min-width: var(--student-index-col) !important;
  max-width: var(--student-index-col) !important;
  padding: 0 6px !important;
  text-align: center !important;
}

#studentTable th:nth-child(2),
#studentTable td:nth-child(2) {
  width: var(--student-desc-col) !important;
  min-width: var(--student-desc-col) !important;
  max-width: var(--student-desc-col) !important;
  padding: 10px 12px !important;
  white-space: normal !important;
}

#studentTable td[data-colidx],
#studentTable td[id^="closing"],
#studentTable td[id^="sumgroups"],
#studentTable td[id^="profit"],
#studentTable thead tr:last-child th:not(:nth-child(1)):not(:nth-child(2)) {
  width: var(--student-account-col) !important;
  min-width: var(--student-account-col) !important;
  max-width: var(--student-account-col) !important;
}

#studentTable thead th {
  position: -webkit-sticky !important;
  position: sticky !important;
  background: #e3f8fb !important;
  color: #278878 !important;
  box-shadow: inset 0 -1px 0 #d7e6e8 !important;
}

#studentTable thead tr:nth-child(1) th { top: 0 !important; }
#studentTable thead tr:nth-child(2) th { top: 48px !important; }
#studentTable thead tr:nth-child(3) th { top: 96px !important; }

#studentTable thead tr:nth-child(1) th,
#studentTable thead tr:nth-child(2) th {
  height: 48px !important;
  padding-top: 8px !important;
  padding-bottom: 8px !important;
}

#studentTable thead tr:nth-child(3) th {
  height: 64px !important;
  padding-top: 8px !important;
  padding-bottom: 8px !important;
}

#studentTable thead tr:nth-child(1) th.sheet-head {
  color: #ffffff !important;
  font-size: .82rem !important;
  font-weight: 850 !important;
  letter-spacing: .02em !important;
  text-transform: uppercase !important;
  border-right-color: rgba(255,255,255,.24) !important;
  box-shadow: inset 0 -1px 0 rgba(255,255,255,.18) !important;
}

#studentTable thead tr:nth-child(1) th.sheet-financial {
  background: #217f86 !important;
}

#studentTable thead tr:nth-child(1) th.sheet-profit {
  background: #4b778d !important;
}

#studentTable thead tr:nth-child(1) th.sheet-carbon {
  background: #387b5b !important;
}

#studentTable thead tr:nth-child(1) th.sheet-ce-profit {
  background: #7a6f91 !important;
}

#studentTable thead tr:nth-child(2) th.sub-head {
  background: #f6fbfb !important;
  color: #315f5a !important;
  font-size: .82rem !important;
  font-weight: 850 !important;
  border-bottom-color: #d5e5e7 !important;
  box-shadow: inset 0 3px 0 rgba(0,150,130,.28) !important;
}

#studentTable thead tr:nth-child(2) th.sub-liabilities,
#studentTable thead tr:nth-child(2) th.sub-expenses,
#studentTable thead tr:nth-child(2) th.sub-ce-liabilities {
  background: #f3f7fa !important;
  box-shadow: inset 0 3px 0 rgba(75,119,141,.30) !important;
}

#studentTable thead tr:nth-child(2) th.sub-carbon,
#studentTable thead tr:nth-child(2) th.sub-ce-assets,
#studentTable thead tr:nth-child(2) th.sub-offsets {
  background: #f3fbf7 !important;
  box-shadow: inset 0 3px 0 rgba(56,123,91,.30) !important;
}

#studentTable thead tr:nth-child(2) th.sub-revenues,
#studentTable thead tr:nth-child(2) th.sub-ce-expenses {
  background: #f8f5fb !important;
  box-shadow: inset 0 3px 0 rgba(122,111,145,.30) !important;
}

#studentTable thead tr:nth-child(3) th.account-head {
  background: #fbfdfd !important;
  color: #2e625d !important;
  font-size: .82rem !important;
  font-weight: 850 !important;
  letter-spacing: 0 !important;
  overflow: visible !important;
  position: sticky !important;
}



#studentTable th:first-child,
#studentTable td:first-child {
  position: -webkit-sticky !important;
  position: sticky !important;
  left: 0 !important;
  background: #f7fafb !important;
}

#studentTable th:nth-child(2),
#studentTable td:nth-child(2) {
  position: -webkit-sticky !important;
  position: sticky !important;
  left: var(--student-index-col) !important;
  background: #ffffff !important;
}

#studentTable thead th:first-child,
#studentTable thead th:nth-child(2) {
  background: #ffffff !important;
  z-index: 80 !important;
}

#studentTable tbody td:first-child,
#studentTable tbody td:nth-child(2) {
  z-index: 40 !important;
}

#studentTable tbody tr:nth-child(even) td:first-child,
#studentTable tbody tr:nth-child(even) td:nth-child(2) {
  background: #f9fbfb !important;
}

#studentTable tbody tr:hover td:first-child,
#studentTable tbody tr:hover td:nth-child(2) {
  background: #eef8f6 !important;
}

#studentTable .tx-cell .cell-text {
  display: block !important;
  -webkit-line-clamp: unset !important;
  -webkit-box-orient: initial !important;
  overflow: visible !important;
}

#studentTable.tx-desc-collapsed {
  --student-desc-col: var(--student-desc-col-collapsed) !important;
}

#studentTable.tx-desc-collapsed th.tx-desc,
#studentTable.tx-desc-collapsed td.tx-desc {
  padding: 8px !important;
  text-align: center !important;
}

#studentTable.tx-desc-collapsed .tx-desc-label,
#studentTable.tx-desc-collapsed td.tx-desc strong,
#studentTable.tx-desc-collapsed td.tx-desc .cell-text {
  display: none !important;
}

#studentTable.tx-desc-collapsed .tx-desc-head-content,
#studentTable.tx-desc-collapsed .tx-cell {
  justify-content: center !important;
}

#studentTable.tx-desc-collapsed .open-tx-popup,
#studentTable.tx-desc-collapsed .row-solution-btn {
  margin: 0 auto !important;
}

#studentTable.tx-desc-collapsed .tx-desc-column-toggle {
  min-width: 66px !important;
  padding: 0 10px !important;
}

#studentTable thead tr:nth-child(-n+2) th.sticky-index-head,
#studentTable thead tr:nth-child(-n+2) th.sticky-desc-head {
  background: #ffffff !important;
  border-color: transparent !important;
  box-shadow: none !important;
}

#studentTable thead tr:nth-child(-n+2) th.sticky-desc-head {
  border-right: 1px solid #d9e5e7 !important;
}

#studentTable thead tr:nth-child(3) th.sticky-index-head,
#studentTable thead tr:nth-child(3) th.tx-desc {
  border-top: 1px solid #dfe8ea !important;
}

/* Spreadsheet behavior: fixed left description column + fixed multi-row header. */
.table-scroll-wrapper {
  isolation: isolate !important;
  overflow: auto !important;
  height: calc(100dvh - 72px) !important;
  max-height: calc(100dvh - 72px) !important;
  background: transparent !important;
  border: 0 !important;
  border-radius: 0 !important;
  box-shadow: none !important;
}

<?php if ($pageIsEmbedded): ?>
.table-scroll-wrapper {
  height: 100dvh !important;
  max-height: 100dvh !important;
}
<?php endif; ?>

#studentTable thead th {
  position: -webkit-sticky !important;
  position: sticky !important;
  z-index: 90 !important;
  background: #e3f8fb !important;
  background-clip: padding-box !important;
}

#studentTable thead tr:nth-child(1) th {
  top: 0 !important;
}

#studentTable thead tr:nth-child(2) th {
  top: 48px !important;
}

#studentTable thead tr:nth-child(3) th {
  top: 96px !important;
}

#studentTable th.sticky-index-head,
#studentTable td:first-child {
  position: -webkit-sticky !important;
  position: sticky !important;
  left: 0 !important;
  z-index: 100 !important;
  background: #f7fafb !important;
  background-clip: padding-box !important;
}

#studentTable th.tx-desc,
#studentTable td.tx-desc {
  position: -webkit-sticky !important;
  position: sticky !important;
  left: var(--student-index-col) !important;
  z-index: 100 !important;
  background: #ffffff !important;
  background-clip: padding-box !important;
  box-shadow: 1px 0 0 #d9e5e7, 12px 0 18px -18px rgba(15, 23, 42, 0.35) !important;
}

#studentTable thead th.sticky-index-head,
#studentTable thead th.tx-desc {
  z-index: 160 !important;
}

#studentTable thead tr:nth-child(1) th.sticky-index-head,
#studentTable thead tr:nth-child(1) th.tx-desc {
  top: 0 !important;
}

#studentTable thead tr:nth-child(2) th.sticky-index-head,
#studentTable thead tr:nth-child(2) th.tx-desc {
  top: 48px !important;
}

#studentTable thead tr:nth-child(3) th.sticky-index-head,
#studentTable thead tr:nth-child(3) th.tx-desc {
  top: 96px !important;
}

#studentTable tbody tr:nth-child(even) td.tx-desc,
#studentTable tbody tr:nth-child(even) td:first-child {
  background: #f9fbfb !important;
}

#studentTable tbody tr:hover td.tx-desc,
#studentTable tbody tr:hover td:first-child {
  background: #eef8f6 !important;
}
</style>

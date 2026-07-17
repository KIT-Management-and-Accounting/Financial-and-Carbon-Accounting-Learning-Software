<?php
// Build Your World accounting page - allows users to create and manage multiple companies
session_start();
require_once 'auth_guard.php';
include 'templates/header.php';
?>



<style>
.create-world-modal {
  position: fixed;
  inset: 0;
  display: none;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background: rgba(15, 23, 42, 0.28);
  backdrop-filter: blur(14px);
  z-index: 10000;
}

.create-world-dialog {
  width: min(560px, 100%);
  padding: 28px;
  border: 1px solid rgba(255,255,255,0.72);
  border-radius: 18px;
  background: rgba(255,255,255,0.96);
  box-shadow: 0 28px 80px rgba(15, 23, 42, 0.22);
}

.create-world-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 18px;
  margin-bottom: 22px;
}

.create-world-head h5 {
  margin: 0;
  color: #172233;
  font-size: 1.45rem;
  font-weight: 800;
  line-height: 1.2;
}

.create-world-head p {
  margin: 6px 0 0;
  color: #64748b;
  font-size: 0.95rem;
  line-height: 1.45;
}

.create-world-close {
  width: 34px;
  height: 34px;
  border: 0;
  border-radius: 50%;
  background: #eef3f2;
  color: #172233;
  cursor: pointer;
  font-size: 20px;
  line-height: 34px;
}

.create-world-field {
  margin-bottom: 18px;
}

.create-world-field label {
  display: block;
  margin-bottom: 8px;
  color: #172233;
  font-size: 0.9rem;
  font-weight: 800;
}

.create-world-field input {
  width: 100%;
  height: 48px;
  box-sizing: border-box;
  padding: 0 14px;
  border: 1px solid #d5dddf;
  border-radius: 12px;
  background: #ffffff;
  color: #172233;
  font-size: 1rem;
  outline: none;
  box-shadow: none !important;
  margin: 0 !important;
}

.create-world-field input:focus {
  border-color: #009682;
  box-shadow: 0 0 0 4px rgba(0,150,130,0.12);
}

.create-world-options {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
  margin-bottom: 24px;
}

.create-world-option {
  cursor: pointer;
}

.create-world-option input {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}

.create-world-option-body {
  display: flex;
  flex-direction: column;
  justify-content: flex-start;
  min-height: 132px;
  box-sizing: border-box;
  padding: 18px;
  border: 1px solid #dce5e7;
  border-radius: 14px;
  background: #ffffff;
  transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease;
}

.create-world-option input:checked + .create-world-option-body {
  border-color: #009682;
  box-shadow: 0 12px 28px rgba(0,150,130,0.16), inset 0 0 0 1px #009682;
}

.create-world-option-body strong {
  display: block;
  color: #172233;
  font-size: 1.02rem;
  font-weight: 800;
  line-height: 1.25;
}

.create-world-option-body span {
  display: block;
  margin-top: 10px;
  color: #64748b;
  font-size: 0.88rem;
  line-height: 1.45;
}

.create-world-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 10px;
}

.create-world-msg {
  min-height: 20px;
  margin-top: 14px;
  color: #64748b;
  font-size: 0.9rem;
}

.world-api-status {
  display: none;
  flex: 1 0 100%;
  width: 100%;
  margin-top: 12px;
  padding: 12px 14px;
  border: 1px solid #d8ece8;
  border-radius: 10px;
  background: #f5fbfa;
  color: #2f7d72;
  font-size: 0.9rem;
  font-weight: 700;
  line-height: 1.35;
}

.world-api-status.is-error {
  display: block;
  border-color: #f0c8c5;
  background: #fff7f6;
  color: #b6403b;
}

.world-api-status.is-info {
  display: block;
}

@media (max-width: 620px) {
  .create-world-options {
    grid-template-columns: 1fr;
  }

  .create-world-option-body {
    min-height: auto;
  }
}
</style>

<div class="company-view-page knowledge-page">
  <div class="knowledge-shell">

<!-- World navigation and controls -->
<div class="knowledge-head">
  <div>
    <h1>Build your world</h1>
    <p>Sandbox mode to build your company and send transactions to friends.</p>
  </div>
  <div style="display:flex; align-items:center; gap:12px; flex-wrap:nowrap; justify-content:flex-end;">
    <!-- Toggle -->
    <div class="knowledge-tabs" style="display:inline-flex; align-items:center; gap:4px;">
      <button type="button" id="tab-data" class="knowledge-tab active" onclick="switchMainTab('data')">Data Entry</button>
      <button type="button" id="tab-dashboard" class="knowledge-tab" onclick="switchMainTab('dashboard')">Dashboard</button>
    </div>
    
    <!-- World Select -->
    <div id="world-select-wrap" style="display:flex; align-items:center; gap:8px;">
      <span style="font-weight:600; font-size:0.95rem; color:#172233;">World:</span>
      <select id="worldSelect" class="browser-default" style="min-width:180px; height:40px; border-radius:12px; border:1px solid #d5dddf; color:#172233; padding:0 12px; font-size:0.95rem; font-weight:600;"></select>
      <button id="leaveWorldBtn" class="sg-btn danger" style="display:none; background:#e74c3c; color:white; height:40px; border-radius:12px; padding:0 16px; border:none; font-weight:800; font-size:0.95rem; cursor:pointer;">Leave</button>
      <button id="deleteWorldBtn" class="sg-btn danger" style="display:none; background:#e74c3c; color:white; height:40px; border-radius:12px; padding:0 16px; border:none; font-weight:800; font-size:0.95rem; cursor:pointer;">Delete</button>
    </div>
    
    <!-- Create World -->
    <button id="createWorldBtn" class="sg-btn" style="background:#009682; color:white; height:40px; border-radius:12px; padding:0 16px; border:none; font-weight:800; font-size:0.95rem; cursor:pointer;">Create World</button>
  </div>
</div>
<div id="worldApiStatus" class="world-api-status" role="status" aria-live="polite" style="margin-top:-15px; margin-bottom:20px;"></div>
<div id="createWorldPanel" class="create-world-modal" role="dialog" aria-modal="true" aria-labelledby="createWorldTitle">
  <div class="create-world-dialog">
    <div class="create-world-head">
      <div>
        <h5 id="createWorldTitle">Create World</h5>
        <p>Start a clean workspace for your accounting scenario.</p>
      </div>
      <button id="createWorldCancel" class="create-world-close" type="button" aria-label="Close">&times;</button>
    </div>

    <div class="create-world-field">
      <label for="createWorldName">World name</label>
      <input id="createWorldName" type="text" placeholder="e.g. Sustainability Simulation">
    </div>

    <div class="create-world-options">
      <label class="create-world-option">
        <input class="with-gap" name="worldMode" type="radio" value="0" checked>
        <span class="create-world-option-body">
          <strong>Singleplayer</strong>
          <span>Private workspace for your own companies and transactions.</span>
        </span>
      </label>
      <label class="create-world-option">
        <input class="with-gap" name="worldMode" type="radio" value="1">
        <span class="create-world-option-body">
          <strong>Multiplayer</strong>
          <span>Shared world with invite code and one company per participant.</span>
        </span>
      </label>
    </div>

    <div class="create-world-actions">
      <button id="createWorldDismiss" class="sg-btn sm outline" type="button">Cancel</button>
      <button id="createWorldConfirm" class="sg-btn sm" type="button">Create World</button>
    </div>
    <div id="createWorldMsg" class="create-world-msg"></div>
  </div>
</div>

<script>
async function switchMainTab(tab) {
  const dashboardView = document.getElementById('main-view-dashboard');
  const isLeavingDashboard = dashboardView && dashboardView.style.display !== 'none';
  if (isLeavingDashboard && typeof saveDashboardFilterState === 'function') {
    saveDashboardFilterState();
  }

  if (tab === 'data') {
    document.getElementById('main-view-data').style.display = 'block';
    document.getElementById('main-view-dashboard').style.display = 'none';
    document.getElementById('tab-data').className = 'knowledge-tab active';
    document.getElementById('tab-dashboard').className = 'knowledge-tab';
  } else {
    document.getElementById('main-view-data').style.display = 'none';
    document.getElementById('main-view-dashboard').style.display = 'block';
    document.getElementById('tab-data').className = 'knowledge-tab';
    document.getElementById('tab-dashboard').className = 'knowledge-tab active';
    
    // Auto-save before showing dashboard
    if (typeof window.saveFullCompanies === 'function') {
      try {
        await window.saveFullCompanies(true);
      } catch (err) {
        console.error("Auto-save before dashboard switch failed:", err);
      }
    }

    // Refresh dashboard data
    if (typeof loadDashboardData === 'function') {
      await loadDashboardData();
    } else if (typeof processDashboardData === 'function' && typeof dashboardData !== 'undefined') {
      processDashboardData(dashboardData);
    }
  }
}
</script>

<div id="main-view-data">

<div class="controls knowledge-table-toolbar" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:15px; margin-top:15px; margin-bottom:25px;">
  <div class="toolbar-primary-actions" style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
    <button id="showButton" class="sg-btn" onclick="showAddCompany()"><i class="material-icons">add</i>New Company</button>
    <button id="save-full-companies-btn" class="sg-btn outline"><i class="material-icons">save</i>Save to Database</button>

    <div class="companies-dropdown-control dropdown-container" style="position:relative;">
      <button type="button" class="sg-btn outline dropdown-toggle" id="companiesDropdownToggle" data-target="companiesDropdownPanel" aria-expanded="false" style="border-radius:20px; color:#007969;">
        Companies <i class="material-icons" style="font-size:18px; margin-left:4px;">expand_more</i>
      </button>
      <div id="companiesDropdownPanel" class="hidden-columns-panel dropdown-menu" style="left:0; right:auto; width:min(360px, 78vw);">
        <div id="companyOverview" style="display:block;">
          <div id="companyOverviewBody">
            <div id="companyList" style="display:flex; flex-direction:column; gap:8px;"></div>
          </div>
          <span id="worldModeIndicator" style="display:none;"></span>
          <button id="toggleCompanyOverview" style="display:none;"></button>
        </div>
      </div>
    </div>

    <div class="column-visibility-control dropdown-container" style="position:relative;">
      <button type="button" class="sg-btn outline dropdown-toggle" id="globalColumnToggle" data-target="globalHiddenColumnsPanel" aria-expanded="false" style="border-radius:20px; color:#007969;">
        Columns <span id="globalHiddenColumnCount" style="margin-left:4px;">0</span> <i class="material-icons" style="font-size:18px; margin-left:4px;">expand_more</i>
      </button>
      <div class="hidden-columns-panel dropdown-menu" id="globalHiddenColumnsPanel" style="left:0; right:auto; width:min(360px, 78vw);" aria-label="Hidden columns"></div>
    </div>
    <button type="button" class="sg-btn outline" id="globalShowAllColumnsBtn" title="Show all columns" style="border-radius:20px; color:#007969;">Show all</button>
  </div>

  <div class="toolbar-filter-actions" style="display:flex; align-items:center; gap:15px; flex-wrap:wrap;">
    
    <div class="more-functions-control dropdown-container" style="position:relative;">
      <button type="button" class="sg-btn outline dropdown-toggle" id="moreFunctionsToggle" data-target="moreFunctionsPanel" aria-expanded="false" style="border-radius:20px; color:#007969;">
        More functions <i class="material-icons" style="font-size:18px; margin-left:4px;">expand_more</i>
      </button>
      <div id="moreFunctionsPanel" class="hidden-columns-panel dropdown-menu" style="right:0; left:auto; width:min(300px, 78vw);">
        <button id="inbox-toggle-btn" class="sg-btn outline" style="width:100%; margin-bottom:8px; justify-content:center;"><i class="material-icons" style="margin-right:6px;">content_copy</i>Inbox</button>
        <button id="clearAll" class="sg-btn danger" style="width:100%; margin-bottom:12px; justify-content:center; background:#e74c3c; color:white; border:none;">Clear All</button>
        
        <div id="inviteBox" style="display:none; flex-direction:column; gap:6px; padding:10px; border:1px solid #eee; border-radius:8px; background:#fdfdfd; margin-bottom:8px;">
          <span style="font-weight:600; font-size:0.85rem; color:#333;">Invite code:</span>
          <div style="display:flex; align-items:center; gap:6px;">
            <span id="inviteCodeText" style="font-family:monospace; background:#fff; padding:6px 8px; border-radius:6px; border:1px solid #ddd; font-size:14px; flex-grow:1; text-align:center;">-</span>
            <button id="copyInviteBtn" class="sg-btn sm outline" style="padding:0 12px; height:32px; min-height:32px;">Copy</button>
          </div>
          <span id="copyInviteMsg" style="font-size:0.8rem; color:#666; text-align:center;"></span>
        </div>
        
        <div id="joinWorldBox" style="display:flex; flex-direction:column; gap:6px; padding:10px; border:1px solid #eee; border-radius:8px; background:#fdfdfd;">
          <span style="font-weight:600; font-size:0.85rem; color:#333;">Join World:</span>
          <div style="display:flex; align-items:center; gap:6px;">
            <input id="joinWorldCode" type="text" placeholder="Code" style="width:100px; padding:6px 8px; border:1px solid #ddd; border-radius:6px; font-size:14px; height:32px; box-sizing:border-box; margin:0;">
            <button id="joinWorldBtn" type="button" class="sg-btn sm outline" style="padding:0 12px; height:32px; min-height:32px; border:1px solid #009682;">Join</button>
          </div>
          <span id="joinWorldMsg" style="font-size:12px; text-align:center;"></span>
        </div>
      </div>
    </div>

    <div class="mode-filter" style="display:inline-flex; gap:0;">
      <button type="button" class="mode-btn" onclick="window.setMode('Financial')" style="border-radius: 20px 0 0 20px;">Financial</button>
      <button type="button" class="mode-btn" onclick="window.setMode('Carbon')" style="border-radius: 0;">Carbon</button>
      <button type="button" class="mode-btn active" onclick="window.setMode('All')" style="border-radius: 0 20px 20px 0;">All</button>
    </div>
  </div>
</div>

<script>
// Close dropdowns when clicking outside
document.addEventListener('click', function(e) {
  const morePanel = document.getElementById('moreFunctionsPanel');
  const moreToggle = document.getElementById('moreFunctionsToggle');
  if (morePanel && morePanel.style.display === 'block' && !morePanel.contains(e.target) && e.target !== moreToggle && !moreToggle.contains(e.target)) {
    morePanel.style.display = 'none';
  }

  const compPanel = document.getElementById('companiesDropdownPanel');
  const compToggle = document.getElementById('companiesDropdownToggle');
  if (compPanel && compPanel.style.display === 'block' && !compPanel.contains(e.target) && e.target !== compToggle && !compToggle.contains(e.target)) {
    compPanel.style.display = 'none';
  }
});
</script>

<!-- Container for dynamically generated company tables -->
<div id="outputCompanyName"></div>

<!-- INBOX SIDEBAR + BACKDROP -->
<div id="inbox-backdrop" style="
  display:none;
  position:fixed;
  inset:0;
  background: rgba(0,0,0,0.35);
  z-index:9998;
"></div>

<aside id="inbox-sidebar" style="
  display:none;
  position:fixed;
  top:0;
  right:0;
  height:100vh;
  width: min(420px, 92vw);
  background:#fff;
  border-left:1px solid #e5e5e5;
  box-shadow:-10px 0 30px rgba(0,0,0,0.18);
  z-index:100000;
  padding:14px 14px;
  overflow:auto;
">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:10px;">
    <h5 style="margin:0;">Inbox</h5>
    <div style="display:flex;gap:8px;align-items:center;">
      <button id="inbox-refresh-btn" class="btn-small">Refresh</button>
      <button id="inbox-close-btn" class="btn-small grey" type="button">Close</button>
    </div>
  </div>

  <div id="inbox-empty-msg" style="display:none;color:#777;font-size:0.9rem;">
    No open invoices in your inbox.
  </div>

  <div id="inbox-list" style="display:flex;flex-direction:column;gap:10px;"></div>
</aside>





<!-- Add COMPANY POPUP -->
<div id="addCompanyPopup" style="display:none; position:fixed; top:30%; left:50%; transform:translate(-50%, 0); background:#fff; border:1px solid #ccc; padding:30px; z-index:1000;">
  <h5>Add New Company</h5>
  <form id="companyForm">
    <input type="text" id="companyNameInput" placeholder="Company Name">
    <button class="btn-small" type="submit">Submit</button>
    <button class="btn-small grey" type="button" onclick="hideAddCompany()">Cancel</button>
  </form>
</div>

<!-- Add SHEET TEMPLATE -->
<template id="sheet-template">
  <?php include 'templates/sheet_header.php'; ?>
</template>

<!-- Add TRANSACTION TEMPLATE -->
<template id="addTransactionTemplate">
  <div class="addTransactionDiv" style="display: none; position: fixed; top:50%; left:50%; transform:translate(-50%,-50%); z-index:1000;">
    <div class="overlay" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5);"></div>

    <div class="popup txPopup" style="position:relative; background:white; padding:1rem; border-radius:.5rem; box-shadow:0 2px 10px rgba(0,0,0,0.2);">
      <h5>Add New Business Transaction</h5>

      <div style="margin-bottom: 1rem;">
        <label>
          <input type="radio" name="txType" class="txTypeRadio" value="unlinked" checked>
          Book only
        </label>
        <label style="margin-left: 1rem;">
          <input type="radio" name="txType" class="txTypeRadio" value="linked">
          Book and send
        </label>
      </div>
    

      <div class="txBaseFields" style="display:flex; flex-direction:column; gap:.75rem; margin-bottom:1rem;">
        <input type="text" class="transactionDesc" placeholder="Transaction Description">
        <div style="display:flex; align-items:center; gap:.5rem;">
          <label style="margin:0; font-size:0.9rem; color:#64748b; white-space:nowrap; font-weight:700;">Date:</label>
          <input type="date" class="transactionDate" style="flex:1; min-width:160px;">
        </div>
        <div class="txAmountRow" style="display: flex; gap: .5rem;">
          <input type="text" class="newTxAmount" placeholder="Amount " style="flex:1;">
          <input class="newTxAccount" type="text" placeholder="Account Name" list="FinancialAccountsList" style="flex:2;"></input>
          <datalist id="FinancialAccountsList"></datalist>
          <button class="btn AddTxEntryBtn">➕</button>
        </div>
      </div>

      <!-- Entry List - shared between unlinked and linked -->
      <div class="accountValueInputs" style="margin-top: 0.5rem; margin-bottom: 1rem;"></div>

      <div class="unlinkedFields">

        <div class="carbonToggle" style="margin-bottom: 1rem;">
          <label>
            <input type="radio" name="carbonToggle" class="carbonToggleRadio" value="noCarbon">
            No Carbon Involved
          </label>
          <label style="margin-left: 1rem;">
            <input type="radio" name="carbonToggle" class="carbonToggleRadio" value="carbon">
            Carbon Involved
          </label>
        </div>

        <div class="carbonFieldsContainer" style="display:none;gap:.5rem;align-items:center;"></div>

        <!-- Scope Selection for Unlinked -->
        <div class="scopeSelection" style="display:none; margin-bottom:1rem; padding:12px; background:#f9f9f9; border-radius:6px;">
          <label style="display:block; margin-bottom:0.5rem; font-weight:600; color:#333;">
            Carbon Scope Classification:
          </label>
          <div style="display:flex; flex-direction:column; gap:0.5rem;">
            <label style="cursor:pointer;">
              <input type="radio" name="carbonScope" value="1" checked class="with-gap">
              <span style="font-weight:500;">Scope 1 - Direct Emissions</span>
              <div style="font-size:0.85rem; color:#666; margin-left:28px;">
                From owned/controlled sources (e.g., company vehicles, heating, manufacturing)
              </div>
            </label>
            <label style="cursor:pointer;">
              <input type="radio" name="carbonScope" value="2" class="with-gap">
              <span style="font-weight:500;">Scope 2 - Indirect Energy Emissions</span>
              <div style="font-size:0.85rem; color:#666; margin-left:28px;">
                From purchased electricity, steam, heating, cooling
              </div>
            </label>
            <label style="cursor:pointer;">
              <input type="radio" name="carbonScope" value="3" class="with-gap">
              <span style="font-weight:500;">Scope 3 - Supply Chain Emissions</span>
              <div style="font-size:0.85rem; color:#666; margin-left:28px;">
                From suppliers, purchased goods, transportation, waste
              </div>
            </label>
          </div>
        </div>
      </div>

      <div class="linkedFields" style="display:none;">
        <div class="carbonToggleLinked" style="margin-bottom: 1rem;">
          <label>
            <input type="radio" name="carbonToggleLinked" class="carbonToggleRadioLinked" value="noCarbon">
            No Carbon Involved
          </label>
          <label style="margin-left: 1rem;">
            <input type="radio" name="carbonToggleLinked" class="carbonToggleRadioLinked" value="carbon">
            Carbon Involved
          </label>
        </div>

        <div class="carbonFieldsContainerLinked" style="display:none;gap:.5rem;align-items:center;"></div>

        <!-- Scope Selection for Linked -->
        <div class="scopeSelectionLinked" style="display:none; margin-bottom:1rem; padding:12px; background:#f9f9f9; border-radius:6px;">
          <label style="display:block; margin-bottom:0.5rem; font-weight:600; color:#333;">
            Carbon Scope Classification:
          </label>
          <div style="display:flex; flex-direction:column; gap:0.5rem;">
            <label style="cursor:pointer;">
              <input type="radio" name="carbonScopeLinked" value="1" checked class="with-gap">
              <span style="font-weight:500;">Scope 1 - Direct Emissions</span>
              <div style="font-size:0.85rem; color:#666; margin-left:28px;">
                From owned/controlled sources (e.g., company vehicles, heating, manufacturing)
              </div>
            </label>
            <label style="cursor:pointer;">
              <input type="radio" name="carbonScopeLinked" value="2" class="with-gap">
              <span style="font-weight:500;">Scope 2 - Indirect Energy Emissions</span>
              <div style="font-size:0.85rem; color:#666; margin-left:28px;">
                From purchased electricity, steam, heating, cooling
              </div>
            </label>
            <label style="cursor:pointer;">
              <input type="radio" name="carbonScopeLinked" value="3" class="with-gap">
              <span style="font-weight:500;">Scope 3 - Supply Chain Emissions</span>
              <div style="font-size:0.85rem; color:#666; margin-left:28px;">
                From suppliers, purchased goods, transportation, waste
              </div>
            </label>
          </div>
        </div>

        <div class="linkedCompaniesContainer" style="margin-bottom: 1rem;"></div>

        <button type="button" class="addLinkedCompanyBtn btn-small">Add another company</button>
      </div>

      <div style="margin-top: 1rem;">
        <button class="confirmTxBtn btn-small">Add Transaction</button>
        <button class="cancelTxBtn btn-small grey">Cancel</button>
      </div>

    </div>
  </div>
</template>

<!-- Add ACCOUNT TEMPLATE -->
<template id="addAccountTemplate">
  <div class="addAccountDiv" style="display:none; position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); z-index:1000;">
    <div class="overlay" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5);"></div>

    <div class="popup" style="position:relative; background:white; padding:1rem; border-radius:.5rem; box-shadow:0 2px 10px rgba(0,0,0,0.2);">
      <label><input class="newAccountName" type="text" placeholder="New Account Name"/></label>

      <div style="margin-top: .5rem; text-align: right;">
        <button class="confirmAccBtn btn-small">Confirm</button>
        <button class="cancelAccBtn btn-small grey">Cancel</button>
      </div>
    </div>
  </div>
</template>

<!-- BACKGROUND OVERLAY -->
<div id="overlay" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.3); z-index:900;" onclick="hideAllPopups()"></div>

<!-- OPENING BALANCE POPUP -->
<div id="openingBalancePopup" style="display:none; position:fixed; top:15%; left:50%; transform:translate(-50%, 0); background:#fff; border:1px solid #ccc; padding:30px 40px; z-index:1000; width:480px; max-height:90vh; overflow-y:auto; border-radius:.5rem;">
  <h5 style="margin-bottom:1.2rem;">Opening Balance</h5>

  <div class="openingBalanceEntryList" style="display:flex; flex-direction:column; gap:.5rem; margin-bottom:0.5rem;"></div>

  <div style="display:flex; gap:.5rem; margin-bottom:1rem;">
    <input type="text" id="openingBalanceAmount" placeholder="Amount " style="flex:1;">
    <select id="openingBalanceAccount" class="browser-default" style="flex:2;">
      <option value="">-- Select Account --</option>
    </select>
    <button class="btn-small" id="addOpeningBalanceEntryBtn">+ Add</button>
  </div>

  <div style="margin-top:1rem;">
    <button class="btn" id="confirmOpeningBalanceBtn">Add Opening Balance</button>
    <button class="btn-small grey" id="cancelOpeningBalanceBtn">Cancel</button>
  </div>
</div>

<div id="workflowGuide" class="workflow-guide" data-state="expanded">
  <div class="workflow-guide-card">
    <div class="workflow-guide-head">
      <strong>Structured Guide</strong>
      <div class="workflow-guide-actions">
        <button type="button" class="workflow-guide-mini" aria-label="Minimize guide">-</button>
        <button type="button" class="workflow-guide-max" aria-label="Open full guide">+</button>
      </div>
    </div>
    <div id="workflowGuideCurrentStep" class="workflow-guide-current-step">
      <!-- Dynamically filled by JS -->
    </div>
  </div>
  <button type="button" class="workflow-guide-bubble" aria-label="Open guide">?</button>
</div>

<div id="workflowGuideModal" class="workflow-guide-modal" aria-hidden="true">
  <div class="workflow-guide-dialog" role="dialog" aria-modal="true" aria-labelledby="workflowGuideTitle">
    <div class="workflow-guide-dialog-head">
      <div>
        <h5 id="workflowGuideTitle">Structured Guide</h5>
        <p>Follow the steps in order to build a world, add companies, book transactions and save your progress.</p>
      </div>
      <button type="button" class="workflow-guide-close" aria-label="Close guide">&times;</button>
    </div>
    <ol class="workflow-guide-large">
      <li>
        <strong>Create a World</strong>
        <span>The first step is to create a workspace for your companies.</span>
        <button type="button" class="sg-btn sm" data-guide-action="world">Create World</button>
      </li>
      <li>
        <strong>Create a Company</strong>
        <span>Once inside a world, set up your first company.</span>
        <button type="button" class="sg-btn sm" data-guide-action="company">New Company</button>
      </li>
      <li>
        <strong>Create new company or new account</strong>
        <span>Add another company or add accounts to the current company to prepare bookings.</span>
        <div class="workflow-guide-button-row">
          <button type="button" class="sg-btn sm" data-guide-action="company">New Company</button>
          <button type="button" class="sg-btn sm outline" data-guide-action="account">New Account</button>
        </div>
      </li>
      <li>
        <strong>Create new transaction, new account or new company</strong>
        <span>Book your first business transaction and extend the setup when needed.</span>
        <div class="workflow-guide-button-row">
          <button type="button" class="sg-btn sm" data-guide-action="transaction">New Transaction</button>
          <button type="button" class="sg-btn sm outline" data-guide-action="account">New Account</button>
          <button type="button" class="sg-btn sm outline" data-guide-action="company">New Company</button>
        </div>
      </li>
      <li>
        <strong>Save your progress</strong>
        <span>Click Save to Database after creating or changing worlds, companies, accounts or transactions.</span>
        <button type="button" class="sg-btn sm" data-guide-action="save">Save to Database</button>
      </li>
    </ol>
  </div>
</div>

<script>
/* === BASIC POPUPS === */
function showAddCompany() {
  document.getElementById("addCompanyPopup").style.display = "block";
  document.getElementById("overlay").style.display = "block";
  document.getElementById("companyNameInput").focus();
}

function hideAddCompany() {
  document.getElementById("addCompanyPopup").style.display = "none";
  document.getElementById("overlay").style.display = "none";
  document.getElementById("companyNameInput").value = "";
}

function hideAllPopups() {
  hideAddCompany();
  var openingBalancePopup = document.getElementById("openingBalancePopup");
  if (openingBalancePopup) openingBalancePopup.style.display = "none";
}

function triggerFirstCompanyAction(buttonText) {
  var buttons = document.querySelectorAll('#outputCompanyName button');
  var wanted = String(buttonText || '').trim().toLowerCase();
  for (var i = 0; i < buttons.length; i++) {
    if (buttons[i].disabled) continue;
    if (buttons[i].textContent.trim().toLowerCase().includes(wanted)) {
      buttons[i].click();
      return true;
    }
  }
  return false;
}

function closeWorkflowGuideModal() {
  var modal = document.getElementById('workflowGuideModal');
  if (!modal) return;
  modal.classList.remove('is-open');
  modal.setAttribute('aria-hidden', 'true');
}

function openWorkflowGuideModal() {
  var modal = document.getElementById('workflowGuideModal');
  if (!modal) return;
  modal.classList.add('is-open');
  modal.setAttribute('aria-hidden', 'false');
  updateWorkflowGuideState();
}

function hasSelectedWorld() {
  var worldSelect = document.getElementById('worldSelect');
  if (!worldSelect) return false;
  return Boolean(worldSelect.value);
}

function hasRenderedCompany() {
  return Boolean(document.querySelector('#outputCompanyName .table-scroll-wrapper, #outputCompanyName .table-wrapper'));
}

function hasCustomAccount() {
  return Boolean(document.querySelector('#outputCompanyName [data-has-custom-account="true"]'));
}

function updateWorkflowGuideState() {
  var guide = document.getElementById('workflowGuide');
  if (!guide) return;

  var worldReady = hasSelectedWorld();
  var companyReady = hasRenderedCompany();
  var accountReady = hasCustomAccount();

  var currentStep = 1;
  if (worldReady) currentStep = 2;
  if (worldReady && companyReady) currentStep = 3;
  if (worldReady && companyReady && accountReady) currentStep = 4;
  // Note: We leave Step 5 as "always available once company exists"

  // Update mini card (current step)
  var currentStepContainer = document.getElementById('workflowGuideCurrentStep');
  if (currentStepContainer) {
    var stepHtml = '';
    if (currentStep === 1) {
      stepHtml = `
        <div style="font-size: 0.9rem; margin-bottom: 8px;"><strong>Step 1: Create a World</strong></div>
        <div style="font-size: 0.85rem; color: #64748b; margin-bottom: 12px;">Create the workspace for your companies.</div>
        <button type="button" class="sg-btn sm" onclick="runWorkflowGuideAction('world')">Create World</button>
      `;
    } else if (currentStep === 2) {
      stepHtml = `
        <div style="font-size: 0.9rem; margin-bottom: 8px;"><strong>Step 2: Create a Company</strong></div>
        <div style="font-size: 0.85rem; color: #64748b; margin-bottom: 12px;">Set up the first company inside the selected world.</div>
        <button type="button" class="sg-btn sm" onclick="runWorkflowGuideAction('company')">New Company</button>
      `;
    } else if (currentStep === 3) {
      stepHtml = `
        <div style="font-size: 0.9rem; margin-bottom: 8px;"><strong>Step 3: Create new company or new account</strong></div>
        <div style="font-size: 0.85rem; color: #64748b; margin-bottom: 12px;">Add another company or create accounts for your current company.</div>
        <div style="display:flex; gap:8px;">
          <button type="button" class="sg-btn sm" onclick="runWorkflowGuideAction('company')">New Company</button>
          <button type="button" class="sg-btn sm outline" onclick="runWorkflowGuideAction('account')">New Account</button>
        </div>
      `;
    } else {
      stepHtml = `
        <div style="font-size: 0.9rem; margin-bottom: 8px;"><strong>Step 4: Bookings &amp; Save</strong></div>
        <div style="font-size: 0.85rem; color: #64748b; margin-bottom: 12px;">Book transactions and save your progress.</div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
          <button type="button" class="sg-btn sm" onclick="runWorkflowGuideAction('transaction')">New Transaction</button>
          <button type="button" class="sg-btn sm outline" onclick="runWorkflowGuideAction('save')">Save to Database</button>
        </div>
      `;
    }
    currentStepContainer.innerHTML = stepHtml;
  }

  // Update modal buttons and list items
  var modalList = document.querySelector('.workflow-guide-large');
  if (modalList) {
    var items = modalList.querySelectorAll('li');
    items.forEach(function(li, index) {
      var stepNumber = index + 1;
      var isDisabled = stepNumber > currentStep && stepNumber !== 5; // Step 5 (Save) is available if companyReady

      if (stepNumber === 5) {
        isDisabled = !companyReady;
      }

      if (isDisabled) {
        li.style.opacity = '0.4';
        li.style.pointerEvents = 'none';
        li.querySelectorAll('button').forEach(b => b.disabled = true);
      } else {
        li.style.opacity = '1';
        li.style.pointerEvents = 'auto';
        li.querySelectorAll('button').forEach(b => b.disabled = false);
      }
      
      // Highlight current step
      if (stepNumber === currentStep) {
        li.style.borderColor = '#009682';
        li.style.boxShadow = '0 4px 12px rgba(0, 150, 130, 0.1)';
      } else {
        li.style.borderColor = '#dce5e7';
        li.style.boxShadow = 'none';
      }
    });
  }
}

function runWorkflowGuideAction(action) {
  if (!action) return;
  closeWorkflowGuideModal();

  if (action === 'world') {
    var worldBtn = document.getElementById('createWorldBtn');
    if (worldBtn) worldBtn.click();
    return;
  }

  if (action === 'company') {
    if (!hasSelectedWorld()) {
      alert('Please create or select a world first.');
      return;
    }
    showAddCompany();
    return;
  }

  if (action === 'account') {
    if (!triggerFirstCompanyAction('NEW ACCOUNT')) {
      alert('Please create a company first.');
    }
    return;
  }

  if (action === 'transaction') {
    if (!triggerFirstCompanyAction('NEW BUSINESS TRANSACTION')) {
      alert('Please create a company first.');
    }
    return;
  }

  if (action === 'save') {
    var saveBtn = document.getElementById('save-full-companies-btn');
    if (saveBtn) {
      saveBtn.click();
    } else {
      alert('Save to Database is currently not available on this page.');
    }
  }
}

document.addEventListener('DOMContentLoaded', function() {
  var guide = document.getElementById('workflowGuide');
  var modal = document.getElementById('workflowGuideModal');
  if (!guide || !modal) return;

  var savedState = localStorage.getItem('workflowGuideState');
  if (savedState === 'minimized' || savedState === 'expanded') {
    guide.dataset.state = savedState;
  }

  guide.querySelector('.workflow-guide-mini')?.addEventListener('click', function(event) {
    event.stopPropagation();
    guide.dataset.state = 'minimized';
    localStorage.setItem('workflowGuideState', 'minimized');
  });

  guide.querySelector('.workflow-guide-max')?.addEventListener('click', function(event) {
    event.stopPropagation();
    openWorkflowGuideModal();
  });

  guide.querySelector('.workflow-guide-bubble')?.addEventListener('click', function() {
    guide.dataset.state = 'expanded';
    localStorage.setItem('workflowGuideState', 'expanded');
  });

  guide.addEventListener('dblclick', function(event) {
    event.preventDefault();
    openWorkflowGuideModal();
  });

  document.querySelectorAll('[data-guide-action]').forEach(function(button) {
    button.addEventListener('click', function() {
      if (button.disabled) return;
      runWorkflowGuideAction(button.dataset.guideAction);
    });
  });

  modal.querySelector('.workflow-guide-close')?.addEventListener('click', closeWorkflowGuideModal);
  modal.addEventListener('click', function(event) {
    if (event.target === modal) closeWorkflowGuideModal();
  });

  var worldSelect = document.getElementById('worldSelect');
  var output = document.getElementById('outputCompanyName');
  if (worldSelect) {
    worldSelect.addEventListener('change', updateWorkflowGuideState);
    new MutationObserver(updateWorkflowGuideState).observe(worldSelect, { childList: true });
  }
  if (output) {
    new MutationObserver(updateWorkflowGuideState).observe(output, {
      childList: true,
      subtree: true,
      attributes: true,
      attributeFilter: ['data-has-custom-account']
    });
  }
  updateWorkflowGuideState();
});

/* === COMPANY FORM (NEW COMPANY) === */
// Event-Listener wird jetzt in script.js registriert (Zeile 3721-3752)
// um Duplikate zu vermeiden

/* === JOIN WORLD LOGIC === */
document.addEventListener("DOMContentLoaded", function() {
  const joinBtn = document.getElementById("joinWorldBtn");
  const codeInp = document.getElementById("joinWorldCode");
  const msgEl = document.getElementById("joinWorldMsg");

  if (joinBtn && codeInp) {
    joinBtn.addEventListener("click", async function() {
      const code = codeInp.value.trim();
      if (!code) {
        if (msgEl) msgEl.textContent = "Please enter a code.";
        return;
      }

      if (msgEl) msgEl.textContent = "Joining...";
      
      try {
        const response = await fetch('db.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ command: 'joinWorld', inviteCode: code })
        });
        
        const res = await response.json();
        
        if (res.status === 'success' || res.status === 'already_member') {
          if (msgEl) msgEl.textContent = res.status === 'success' ? "Joined!" : "Already member.";
          codeInp.value = "";
          
          // Reload world selector and select the new world
          if (typeof loadWorldSelectorBuildYourWorld === 'function') {
            await loadWorldSelectorBuildYourWorld();
            const select = document.getElementById('worldSelect');
            if (select) {
              select.value = String(res.world_id);
              select.dispatchEvent(new Event('change'));
            }
          } else {
            window.location.reload();
          }
        } else {
          if (msgEl) msgEl.textContent = "Error: " + (res.message || "unknown");
        }
      } catch (err) {
        console.error("Join world error:", err);
        if (msgEl) msgEl.textContent = "Error joining world.";
      }
    });
  }
});



</script>

<!-- ========================================================= -->
<!-- ===============  LEGEND + RADIO CSS  ==================== -->
<!-- ========================================================= -->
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

/* Legends removed *//* =====================  StudentGame-like button + filter styling  ===================== */


.company-view-page .table-scroll-wrapper {
  height: auto !important;
  max-height: 75vh !important;
}

#main-view-data, #main-view-dashboard {
  flex: 1;
  overflow-y: auto;
  padding-bottom: 90px;
}

.world-toolbar {
  max-width: 1860px;
  margin: 0 auto 24px;
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 12px;
  align-items: center;
}

.company-view-buttons {
  min-width: 0;
  min-height: 74px;
  padding: 14px 18px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-wrap: wrap;
  gap: 14px !important;
  background: rgba(255,255,255,0.92);
  border: 1px solid rgba(15,23,42,0.06);
  border-radius: 20px;
  box-shadow: 0 16px 40px rgba(15,23,42,0.08);
}

.sg-btn{
  display:inline-flex;
  align-items:center;
  justify-content:center;
  gap:9px;
  appearance:none;
  background:#009682;
  color:#fff;
  border:2px solid transparent;
  border-radius:9px;
  min-height:46px;
  padding:0 22px;
  font-size:15px;
  font-weight:800;
  line-height:1;
  cursor:pointer;
  box-shadow:0 10px 22px rgba(0,150,130,0.18);
  transition: transform .05s ease, filter .15s ease, box-shadow .15s ease;
  user-select:none;
  white-space:nowrap;
}
.sg-btn .material-icons{
  font-size:18px;
  line-height:1;
}
.sg-btn:hover{ filter:brightness(0.97); }
.sg-btn:active{ transform: translateY(1px); box-shadow:0 4px 10px rgba(0,0,0,0.12); }

.sg-btn.outline{
  background:#fff;
  color:#009682;
  border-color:#009682;
  box-shadow:none;
}
.sg-btn.danger{
  background:#d9534f;
  border-color:#d9534f;
  color:#fff;
  box-shadow:none;
}
.sg-btn.sm{
  min-height:42px;
  padding:0 18px;
  font-size:14px;
  border-radius:9px;
}

/* Make selects/inputs match the cleaner header look */
.company-view-buttons select,
.company-view-buttons input[type="text"]{
  border-radius:9px !important;
  border:1px solid #dce5e7 !important;
  padding:0 14px !important;
  height:46px !important;
  background:#fff;
  box-shadow:none !important;
  margin:0 !important;
}

#world-select-wrap {
  min-height:46px;
}

#joinWorldCode {
  width: 150px !important;
}

.world-view-switch {
  display: inline-flex;
  align-items: center;
  align-self: center;
  justify-content: center;
  gap: 6px;
  padding: 8px;
  border: 1px solid rgba(0,150,130,0.18);
  border-radius: 20px;
  background: rgba(255,255,255,0.92);
  box-shadow: 0 16px 40px rgba(15,23,42,0.08);
}

.world-view-switch .sg-btn {
  min-height: 42px;
  padding: 0 16px;
  border-radius: 9px;
  box-shadow: none;
}

.world-view-switch .sg-btn.outline {
  background: transparent;
  border-color: transparent;
}

/* Filter pills like Student Game */
.mode-filter{ margin-left: 16px !important; }
.mode-btn{
  appearance:none;
  border:2px solid #009682;
  background:#fff;
  color:#009682;
  border-radius:999px;
  min-height:42px;
  padding:0 20px;
  font-size:14px;
  font-weight:800;
  line-height:1;
  cursor:pointer;
  transition: filter .15s ease;
}
.mode-btn:hover{ filter:brightness(0.98); }
.mode-btn.active{
  background:#009682;
  color:#fff;
  box-shadow:0 10px 22px rgba(0,150,130,0.22);
}

.knowledge-table-toolbar .sg-btn {
  min-height: 44px;
  padding: 0 20px;
  border-radius: 14px !important;
  border: none;
  font-size: 15px;
  font-weight: 600;
  box-shadow: 0 6px 18px rgba(0,0,0,0.12);
}

.knowledge-table-toolbar .sg-btn.outline {
  background: #ffffff;
  color: #007969 !important;
  border: 1px solid rgba(0,150,130,0.32) !important;
  box-shadow: none;
}

.knowledge-table-toolbar .sg-btn.outline:hover {
  background: rgba(0,150,130,0.08);
}

.knowledge-table-toolbar .sg-btn.danger {
  background: #e74c3c;
  border: none !important;
  color: #ffffff !important;
  box-shadow: 0 6px 18px rgba(231,76,60,0.16);
}

.knowledge-table-toolbar .sg-btn .material-icons {
  font-size: 18px;
  line-height: 1;
}

.knowledge-table-toolbar .toolbar-primary-actions,
.knowledge-table-toolbar .toolbar-filter-actions {
  gap: 10px !important;
}

.knowledge-table-toolbar #companiesDropdownToggle,
.knowledge-table-toolbar #globalColumnToggle,
.knowledge-table-toolbar #globalShowAllColumnsBtn,
.knowledge-table-toolbar #moreFunctionsToggle {
  min-height: 38px;
  padding: 0 14px;
  border: 1px solid rgba(0,150,130,0.35) !important;
  border-radius: 999px !important;
  background: #ffffff;
  color: #007969 !important;
  box-shadow: none;
  font-size: .86rem;
  font-weight: 850;
  gap: 8px;
}

.knowledge-table-toolbar #companiesDropdownToggle:hover,
.knowledge-table-toolbar #companiesDropdownToggle:focus,
.knowledge-table-toolbar #globalColumnToggle:hover,
.knowledge-table-toolbar #globalColumnToggle:focus,
.knowledge-table-toolbar #globalShowAllColumnsBtn:hover,
.knowledge-table-toolbar #globalShowAllColumnsBtn:focus,
.knowledge-table-toolbar #moreFunctionsToggle:hover,
.knowledge-table-toolbar #moreFunctionsToggle:focus {
  background: rgba(0,150,130,0.08);
  border-color: rgba(0,150,130,0.52) !important;
  outline: none;
}

.knowledge-table-toolbar .mode-filter {
  display: inline-flex !important;
  align-items: center !important;
  gap: 8px !important;
  margin-left: 0 !important;
}

.knowledge-table-toolbar .mode-filter .mode-btn {
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  height: 38px !important;
  min-height: 38px;
  max-height: 38px !important;
  padding: 0 18px !important;
  border-width: 2px !important;
  border-radius: 999px !important;
  font-size: .86rem !important;
  font-weight: 600;
  line-height: 1 !important;
  box-shadow: none;
  box-sizing: border-box;
}

.knowledge-table-toolbar .mode-filter .mode-btn.active {
  box-shadow: 0 6px 18px rgba(0,150,130,0.16);
}

.company-view-page .balance-table thead tr:nth-child(1) th.sheet-head,
.company-view-page .balance-table thead tr:nth-child(2) th.sub-head {
  text-align: center !important;
  vertical-align: middle !important;
  padding-left: 14px !important;
  padding-right: 14px !important;
}

.company-view-page .balance-table thead th.sticky-index-head,
.company-view-page .balance-table tbody td:first-child {
  text-align: center !important;
  vertical-align: middle !important;
  padding-left: 6px !important;
  padding-right: 6px !important;
}

.company-view-page .balance-table thead th.tx-desc,
.company-view-page .balance-table thead .tx-desc-head-content {
  justify-content: center !important;
  text-align: center !important;
}

.company-view-page .balance-table tbody td.tx-desc {
  text-align: left !important;
}

.company-view-page .balance-table tbody td.tx-desc .tx-row-content {
  justify-content: flex-start !important;
  text-align: left !important;
}

.company-view-page .balance-table tbody td.tx-desc .tx-row-description {
  text-align: left !important;
}

.company-view-page .balance-table tbody tr.opening-balance-row td.tx-desc .tx-row-content,
.company-view-page .balance-table tbody tr.closing-balance-row td.tx-desc .tx-row-content,
.company-view-page .balance-table tbody tr.sum-groups-row td.tx-desc,
.company-view-page .balance-table tbody tr.profit-row td.tx-desc {
  justify-content: flex-start !important;
  text-align: left !important;
  font-weight: 400 !important;
}

.company-view-page .balance-table tbody tr.opening-balance-row td,
.company-view-page .balance-table tbody tr.closing-balance-row td,
.company-view-page .balance-table tbody tr.sum-groups-row td,
.company-view-page .balance-table tbody tr.profit-row td {
  font-weight: 400 !important;
}



.table-wrapper th button,
.accountValueInputs button,
.entry-list button,
.openingBalanceEntryList button {
  width: 28px !important;
  min-width: 28px !important;
  height: 26px !important;
  min-height: 26px !important;
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  margin-left: 4px !important;
  padding: 0 !important;
  border: 1px solid rgba(15,23,42,0.08) !important;
  border-radius: 6px !important;
  background: rgba(255,255,255,0.78) !important;
  color: #172233 !important;
  font-size: 12px !important;
  line-height: 1 !important;
  box-shadow: none !important;
  vertical-align: middle !important;
}

.table-wrapper th button.account-delete-btn,
.table-wrapper td button.transaction-delete-btn {
  width: 30px !important;
  min-width: 30px !important;
  height: 30px !important;
  min-height: 30px !important;
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  margin-left: 8px !important;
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
  vertical-align: middle !important;
}

.table-wrapper td button.transaction-delete-btn {
  position: static !important;
  transform: none !important;
}

.table-wrapper th button.account-delete-btn:hover,
.table-wrapper td button.transaction-delete-btn:hover {
  background: #fff5f5 !important;
  border-color: rgba(220, 38, 38, 0.28) !important;
}

.table-wrapper th button:hover,
.accountValueInputs button:hover,
.entry-list button:hover,
.openingBalanceEntryList button:hover {
  background: #ffffff !important;
  filter: none !important;
}

.table-wrapper th .account-head-actions button {
  position: static !important;
  width: 18px !important;
  min-width: 18px !important;
  height: 18px !important;
  min-height: 18px !important;
  margin: 0 !important;
  padding: 0 !important;
  border-radius: 6px !important;
  font-size: 13px !important;
  line-height: 1 !important;
  box-shadow: 0 2px 6px rgba(15,23,42,0.08) !important;
  opacity: 0.7;
  transform: none !important;
  transition: opacity .15s ease, background .15s ease, border-color .15s ease, transform .15s ease !important;
}

.table-wrapper th .account-head-actions .account-column-hide {
  border: 1px solid rgba(0,150,130,0.2) !important;
  background: rgba(255,255,255,0.94) !important;
  color: #007969 !important;
}

.table-wrapper th .account-head-actions .account-delete-btn {
  border: 1px solid rgba(198,40,40,0.18) !important;
  background: #fff8f8 !important;
  color: #c62828 !important;
}

.table-wrapper th .account-head-actions button:hover,
.table-wrapper th .account-head-actions button:focus-visible {
  opacity: 1;
  transform: scale(1.06) !important;
}

.table-wrapper th .account-head-actions .account-column-hide:hover,
.table-wrapper th .account-head-actions .account-column-hide:focus-visible {
  border-color: rgba(0,150,130,0.46) !important;
  background: #f0faf8 !important;
}

.table-wrapper th .account-head-actions .account-delete-btn:hover,
.table-wrapper th .account-head-actions .account-delete-btn:focus-visible {
  border-color: rgba(198,40,40,0.38) !important;
  background: #fff1f1 !important;
}

.company-view-page .balance-table thead tr:nth-child(3) th.sticky-index-head,
.company-view-page .balance-table thead tr:nth-child(3) th.tx-desc {
  background: #ffffff !important;
}

.company-view-page .balance-table th.company-toolbar-head {
  padding: 8px 14px !important;
  background: #ffffff !important;
  vertical-align: middle !important;
  overflow: visible !important;
}

.company-view-page .company-table-toolbar {
  display: flex;
  align-items: center;
  justify-content: flex-start;
  gap: 8px;
  min-height: 54px;
  width: 100%;
  min-width: 0;
  overflow: hidden;
}

.company-view-page .company-table-title-wrap {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
  flex: 0 1 auto;
}

.company-view-page .company-owner-avatar {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  object-fit: cover;
  flex: 0 0 28px;
  background: #e8f6f4;
  border: 1px solid rgba(0,150,130,0.22);
  box-shadow: 0 4px 10px rgba(15,23,42,0.12);
}

.company-view-page .company-table-title {
  margin: 0 !important;
  color: #172233;
  font-size: .95rem;
  font-weight: 700;
  line-height: 1.1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.company-view-page .balance-table th.company-toolbar-head .company-table-action {
  width: auto !important;
  min-width: 0 !important;
  height: 32px !important;
  min-height: 32px !important;
  margin: 0 !important;
  padding: 0 12px !important;
  border: 1px solid #009682 !important;
  border-radius: 8px !important;
  background: #009682 !important;
  color: #ffffff !important;
  font: inherit !important;
  font-size: .7rem !important;
  font-weight: 800 !important;
  line-height: 1 !important;
  letter-spacing: 0 !important;
  box-shadow: 0 6px 14px rgba(0,150,130,0.14) !important;
  white-space: nowrap;
}

.company-view-page .balance-table th.company-toolbar-head .company-table-action:hover,
.company-view-page .balance-table th.company-toolbar-head .company-table-action:focus-visible {
  background: #007f70 !important;
  border-color: #007f70 !important;
  outline: none;
}

.company-view-page .balance-table th.company-toolbar-head .company-rename-btn {
  width: 20px !important;
  min-width: 20px !important;
  height: 20px !important;
  min-height: 20px !important;
  margin: 0 !important;
  padding: 0 !important;
  border: 1px solid rgba(0,150,130,0.2) !important;
  border-radius: 6px !important;
  background: rgba(255,255,255,0.94) !important;
  color: #007969 !important;
  box-shadow: 0 2px 6px rgba(15,23,42,0.08) !important;
  opacity: 0.78;
  display: inline-flex !important;
  align-items: center !important;
  justify-content: center !important;
  flex: 0 0 auto;
}

.company-view-page .balance-table th.company-toolbar-head .company-rename-btn .material-icons {
  font-size: 14px !important;
  line-height: 1 !important;
}

.company-view-page .balance-table th.company-toolbar-head .company-rename-btn:hover,
.company-view-page .balance-table th.company-toolbar-head .company-rename-btn:focus-visible {
  opacity: 1;
  border-color: rgba(0,150,130,0.46) !important;
  background: #f0faf8 !important;
  transform: scale(1.06) !important;
  outline: none;
}

.company-view-page .balance-table.tx-desc-collapsed th.company-toolbar-head .company-table-title,
.company-view-page .balance-table.tx-desc-collapsed th.company-toolbar-head .company-owner-avatar,
.company-view-page .balance-table.tx-desc-collapsed th.company-toolbar-head .company-table-action {
  display: none !important;
}

.company-view-page .balance-table.tx-desc-collapsed th.company-toolbar-head .company-table-toolbar {
  justify-content: center;
}

.accountValueInputs > div,
.entry-list > div,
.openingBalanceEntryList > div {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  margin: 6px 0;
}



#toggleCompanyOverview {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-height: 42px;
  padding: 0 18px;
  border: 1px solid #dce5e7;
  border-radius: 8px;
  background: #ffffff;
  color: #172233;
  box-shadow: none;
  text-transform: none;
  font-weight: 800;
}

#toggleCompanyOverview .material-icons {
  font-size: 18px;
  line-height: 1;
}

.company-empty-state {
  min-height: 280px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  text-align: center;
  color: #172233;
}

.company-empty-visual {
  width: 150px;
  height: 150px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 18px;
  border-radius: 50%;
  background:
    linear-gradient(180deg, rgba(0,150,130,0.18) 0%, rgba(0,150,130,0.02) 74%),
    #f8fbfa;
  color: #009682;
}

.company-empty-visual .material-icons {
  font-size: 74px;
  opacity: 0.72;
}

.company-empty-state h4 {
  margin: 0;
  color: #172233;
  font-size: 1.7rem;
  line-height: 1.2;
  font-weight: 800;
}

.company-empty-state p {
  max-width: 390px;
  margin: 12px auto 28px;
  color: #64748b;
  font-size: 1rem;
  line-height: 1.45;
  font-weight: 600;
}

.company-empty-actions {
  display: flex;
  gap: 14px;
  flex-wrap: wrap;
  justify-content: center;
}

.workflow-guide {
  position: fixed;
  right: 28px;
  bottom: 24px;
  z-index: 9997;
  color: #172233;
}

.workflow-guide-card {
  width: min(420px, calc(100vw - 32px));
  padding: 16px 18px;
  border: 1px solid rgba(15,23,42,0.08);
  border-radius: 16px;
  background: rgba(255,255,255,0.96);
  box-shadow: 0 18px 44px rgba(15,23,42,0.16);
}

.workflow-guide-head,
.workflow-guide-actions,
.workflow-guide-button-row {
  display: flex;
  align-items: center;
  gap: 8px;
}

.workflow-guide-head {
  justify-content: space-between;
  margin-bottom: 10px;
}

.workflow-guide-head strong {
  font-size: 0.95rem;
  font-weight: 800;
}

.workflow-guide-intro {
  margin: -4px 0 12px;
  color: #64748b;
  font-size: 0.84rem;
  line-height: 1.35;
}

.workflow-guide-actions button,
.workflow-guide-bubble,
.workflow-guide-close {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 0;
  cursor: pointer;
  font-weight: 800;
}

.workflow-guide-actions button {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  background: #eef3f2;
  color: #172233;
}

.workflow-guide-steps {
  margin: 0;
  padding-left: 18px;
  font-size: 0.9rem;
  line-height: 1.45;
}

.workflow-guide-steps li {
  margin: 8px 0;
  padding-left: 2px;
}

.workflow-guide-step-title {
  display: flex;
  align-items: baseline;
  flex-wrap: wrap;
  gap: 5px;
}

.workflow-guide-step-copy {
  display: block;
  margin-top: 2px;
  color: #64748b;
  font-size: 0.82rem;
}

.workflow-guide-steps button {
  border: 0;
  background: transparent;
  color: #009682;
  cursor: pointer;
  font: inherit;
  font-weight: 800;
  padding: 0;
}

.workflow-guide-steps button:disabled,
.workflow-guide-large button:disabled {
  opacity: 0.42;
  cursor: not-allowed;
}

.workflow-guide-bubble {
  display: none;
  width: 46px;
  height: 46px;
  border-radius: 50%;
  background: #009682;
  color: #fff;
  box-shadow: 0 14px 28px rgba(0,150,130,0.28);
  font-size: 22px;
}

.workflow-guide[data-state="minimized"] .workflow-guide-card {
  display: none;
}

.workflow-guide[data-state="minimized"] .workflow-guide-bubble {
  display: inline-flex;
}

.workflow-guide-modal {
  position: fixed;
  inset: 0;
  display: none;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background: rgba(15, 23, 42, 0.28);
  backdrop-filter: blur(14px);
  z-index: 10001;
}

.workflow-guide-modal.is-open {
  display: flex;
}

.workflow-guide-dialog {
  width: min(820px, 100%);
  max-height: min(760px, calc(100vh - 72px));
  overflow: auto;
  padding: 22px;
  border: 1px solid rgba(255,255,255,0.72);
  border-radius: 18px;
  background: rgba(255,255,255,0.98);
  box-shadow: 0 28px 80px rgba(15, 23, 42, 0.22);
}

.workflow-guide-dialog-head {
  display: flex;
  justify-content: space-between;
  gap: 18px;
  margin-bottom: 14px;
}

.workflow-guide-dialog h5 {
  margin: 0;
  color: #172233;
  font-size: 1.35rem;
  font-weight: 800;
}

.workflow-guide-dialog p {
  margin: 6px 0 0;
  color: #64748b;
  font-size: 0.9rem;
}

.workflow-guide-close {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: #eef3f2;
  color: #172233;
  font-size: 20px;
}

.workflow-guide-large {
  display: flex;
  flex-direction: column;
  gap: 8px;
  counter-reset: workflow-step;
  margin: 0;
  padding: 0;
  list-style: none;
}

.workflow-guide-large li {
  position: relative;
  display: grid;
  grid-template-columns: 42px minmax(0, 1fr) auto;
  grid-template-areas:
    "number title action"
    "number copy action";
  align-items: center;
  column-gap: 14px;
  row-gap: 4px;
  min-height: 84px;
  padding: 12px 16px;
  border: 1px solid #dce5e7;
  border-radius: 14px;
  background: #fff;
}

.workflow-guide-large li::before {
  grid-area: number;
  counter-increment: workflow-step;
  content: counter(workflow-step);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: rgba(0,150,130,0.12);
  color: #009682;
  font-weight: 900;
}

.workflow-guide-large strong {
  grid-area: title;
  color: #172233;
  font-size: 1.05rem;
  font-weight: 800;
}

.workflow-guide-large span {
  grid-area: copy;
  color: #64748b;
  font-size: 0.9rem;
  line-height: 1.45;
}

.workflow-guide-large > li > .sg-btn,
.workflow-guide-button-row {
  grid-area: action;
  justify-self: end;
}

.workflow-guide-large .sg-btn.sm {
  min-height: 36px;
  padding: 0 14px;
  font-size: 13px;
}

.workflow-guide-button-row {
  flex-wrap: wrap;
  justify-content: flex-end;
  max-width: 460px;
  margin-top: 0;
}

.tx-date-pill {
  display: inline-flex;
  align-items: center;
  margin-left: 8px;
  padding: 2px 8px;
  border-radius: 999px;
  background: rgba(0,150,130,0.1);
  color: #009682;
  font-size: 0.78rem;
  font-weight: 800;
  vertical-align: middle;
}

@media (max-width: 1100px) {
  .world-toolbar {
    grid-template-columns: 1fr;
  }

  .company-view-buttons {
    align-items: center !important;
  }

  #world-select-wrap,
  #joinWorldBox,
  .mode-filter {
    margin-left: 0 !important;
  }
}

@media (max-width: 760px) {
  .company-view-page {
    padding: 20px 14px 80px;
  }

  .company-view-buttons,
  .world-view-switch {
    border-radius: 14px !important;
  }

  .world-toolbar {
    margin-bottom: 22px;
  }

  .company-view-buttons .sg-btn,
  .company-view-buttons input[type="text"],
  .company-view-buttons select {
    width: 100% !important;
  }

  .world-view-switch {
    width: 100%;
  }

  .world-view-switch .sg-btn {
    flex: 1;
    width: auto !important;
  }

  .mode-filter {
    width: 100%;
  }

  .mode-filter .mode-btn {
    flex: 1;
  }

  .workflow-guide {
    right: 14px;
    bottom: 78px;
  }

  .workflow-guide-large {
    gap: 10px;
  }

  .workflow-guide-large li {
    grid-template-columns: 38px minmax(0, 1fr);
    grid-template-areas:
      "number title"
      "number copy"
      "number action";
    align-items: start;
  }

  .workflow-guide-large > li > .sg-btn,
  .workflow-guide-button-row {
    justify-self: start;
    margin-top: 8px;
  }
}

</style>

<!-- Legends removed -->


<script>
(function() {
  let currentMode = 'all'; // 'all', 'financial', 'carbon'
  const seen = new WeakSet();

  function getCellElements(row) {
    return Array.from(row.children).filter(el => el.tagName === 'TH' || el.tagName === 'TD');
  }

  function rememberOrigColspans(table) {
    table.querySelectorAll('tr').forEach(row => {
      getCellElements(row).forEach(cell => {
        if (!cell.dataset.origColspan) {
          const cs = parseInt(cell.getAttribute('colspan') || '1', 10);
          cell.dataset.origColspan = String(cs);
        }
      });
    });
  }

  function applyVisibleColumns(table, visibleCols, totalCols) {
    table.querySelectorAll('tr').forEach(row => {
      const cells = getCellElements(row);
      let colPos = 0;
      cells.forEach(cell => {
        const orig = parseInt(cell.dataset.origColspan || cell.getAttribute('colspan') || '1', 10);
        const start = colPos;
        const end = colPos + orig - 1;

        let visCount = 0;
        for (let c = start; c <= end; c++) {
          if (c >= 0 && c < totalCols && visibleCols[c]) visCount++;
        }

        if (visCount === 0) {
          cell.style.display = 'none';
        } else {
          cell.style.display = '';
          cell.setAttribute('colspan', String(visCount));
        }
        colPos += orig;
      });
    });
  }

  function getHeaderMeta(table) {
    const thead = table.querySelector('thead');
    if (!thead) return null;
    const topRow = thead.querySelector('tr');
    if (!topRow) return null;

    const cells = getCellElements(topRow);
    let idx = 0;
    const segments = [];
    cells.forEach(c => {
      const cs = parseInt(c.getAttribute('colspan') || '1', 10);
      const label = (c.textContent || '').trim();
      const lower = label.toLowerCase();
      segments.push({ lower, start: idx, end: idx + cs - 1 });
      idx += cs;
    });

    const fixed = { start: 0, end: 1 };
    const segBS   = segments.find(s => s.lower.includes('financial balance'));
    const segFinPL= segments.find(s => s.lower.includes('finanical profit') || (s.lower.includes('financial') && s.lower.includes('profit')));
    const segCO2  = segments.find(s => s.lower.includes('co2'));
    const segCE   = segments.find(s => s.lower.startsWith('ce ') || s.lower.includes('ce profit'));

    const financialRange = (segBS && segFinPL) ? { start: segBS.start, end: segFinPL.end } : (segBS ? { start: segBS.start, end: segBS.end } : null);
    const carbonRange = (segCO2 && segCE) ? { start: segCO2.start, end: segCE.end } : (segCO2 ? { start: segCO2.start, end: segCO2.end } : null);

    return { fixed, financialRange, carbonRange, totalCols: idx };
  }

  function buildVisibleCols(totalCols, fixed, main) {
    const visible = new Array(totalCols).fill(false);
    for (let i = fixed.start; i <= fixed.end; i++) visible[i] = true;
    if (main) for (let i = main.start; i <= main.end; i++) visible[i] = true;
    return visible;
  }

  function applyModeToTable(table, mode) {
    if (!table) return;
    rememberOrigColspans(table);
    const meta = getHeaderMeta(table);
    if (!meta) return;

    if (mode === 'all') {
      applyVisibleColumns(table, new Array(meta.totalCols).fill(true), meta.totalCols);
    } else if (mode === 'financial') {
      const visible = buildVisibleCols(meta.totalCols, meta.fixed, meta.financialRange);
      applyVisibleColumns(table, visible, meta.totalCols);
    } else if (mode === 'carbon') {
      const visible = buildVisibleCols(meta.totalCols, meta.fixed, meta.carbonRange);
      applyVisibleColumns(table, visible, meta.totalCols);
    }
  }

  function applyToAllTables() {
    const root = document.getElementById('outputCompanyName') || document.body;
    root.querySelectorAll('table').forEach(t => applyModeToTable(t, currentMode));
    updateFilterButtonsUI();
  }

  function updateFilterButtonsUI() {
    const allBtns = document.querySelectorAll('.mode-filter .mode-btn');
    allBtns.forEach(b => {
      const bMode = b.textContent.toLowerCase();
      b.classList.toggle('active', bMode === currentMode);
    });
  }

  window.setMode = function(mode) {
    currentMode = mode.toLowerCase();
    applyToAllTables();
  };

  function watchTables() {
    const root = document.getElementById('outputCompanyName');
    if (!root) return;

    const observer = new MutationObserver((mutations) => {
      mutations.forEach(m => {
        m.addedNodes.forEach(node => {
          if (!(node instanceof Element)) return;
          const tables = node.matches('table') ? [node] : Array.from(node.querySelectorAll('table'));
          tables.forEach(t => {
            if (!seen.has(t)) {
              seen.add(t);
              applyModeToTable(t, currentMode);
            }
          });
        });
      });
    });
    observer.observe(root, { childList: true, subtree: true });

    // Initial tables
    root.querySelectorAll('table').forEach(t => {
      if (!seen.has(t)) {
        seen.add(t);
        applyModeToTable(t, currentMode);
      }
    });
  }

  function init() {
    watchTables();
    applyToAllTables();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
</script>

<script>
// Global Column Manager for Build Your World
document.addEventListener("DOMContentLoaded", () => {
  const ACCOUNT_OFFSET = 2; // # and Description columns
  const globalHiddenAccountCols = new Set();
  const toggleBtn = document.getElementById("globalColumnToggle");
  const panel = document.getElementById("globalHiddenColumnsPanel");
  const showAllBtn = document.getElementById("globalShowAllColumnsBtn");
  const countSpan = document.getElementById("globalHiddenColumnCount");
  
  if (!toggleBtn || !panel || !showAllBtn || !countSpan) return;

  const storageKey = 'buildyourworld.globalHiddenCols';
  
  // Load from local storage
  try {
    const saved = JSON.parse(localStorage.getItem(storageKey) || '[]');
    if (Array.isArray(saved)) {
      saved.forEach(c => globalHiddenAccountCols.add(Number(c)));
    }
  } catch(e){}

  function getFirstTable() {
    return document.querySelector('.balance-table');
  }

  function getColumnMeta() {
    const t = getFirstTable();
    if (!t) return [];
    return Array.from(t.querySelectorAll('thead tr:last-child th.account-head')).map((header, idx) => ({
      accountIndex: idx,
      tableColumn: idx + ACCOUNT_OFFSET,
      label: (header.dataset.shortLabel || header.textContent || '').trim(),
      full: header.dataset.tooltip || (header.textContent || '').trim()
    }));
  }
  
  function applyToAllTables() {
    // Save
    localStorage.setItem(storageKey, JSON.stringify(Array.from(globalHiddenAccountCols)));
    const metaCols = getColumnMeta();
    if(metaCols.length === 0) return; // no tables yet

    const totalCols = metaCols.length + ACCOUNT_OFFSET;
    const visibleCols = Array(totalCols).fill(true);
    globalHiddenAccountCols.forEach(accountIndex => {
      const tableColIndex = accountIndex + ACCOUNT_OFFSET;
      if (tableColIndex >= 0 && tableColIndex < totalCols) visibleCols[tableColIndex] = false;
    });

    document.querySelectorAll('.balance-table').forEach(table => {
      // Update colgroup
      Array.from(table.querySelectorAll('colgroup col')).forEach((col, idx) => {
        col.style.display = visibleCols[idx] ? '' : 'none';
      });

      // Update widths via CSS variable
      const visibleAccountCount = visibleCols.reduce((count, visible, idx) => {
        return count + (idx >= ACCOUNT_OFFSET && visible ? 1 : 0);
      }, 0);
      table.style.setProperty('--visible-account-cols', String(Math.max(1, visibleAccountCount)));

      // Update colspans
      table.querySelectorAll('tr').forEach(row => {
        const cells = Array.from(row.children).filter(el => el.tagName === 'TH' || el.tagName === 'TD');
        let colPos = 0;
        cells.forEach(cell => {
          if (!cell.dataset.origColspan) cell.dataset.origColspan = cell.getAttribute('colspan') || '1';
          const orig = parseInt(cell.dataset.origColspan, 10);
          if (orig > 1) {
             let visCount = 0;
             for (let i = 0; i < orig; i++) {
               if (visibleCols[colPos + i]) visCount++;
             }
             if (visCount === 0) {
               cell.style.display = 'none';
               cell.setAttribute('colspan', '1');
             } else {
               cell.style.display = '';
               cell.setAttribute('colspan', visCount.toString());
             }
          } else {
             if (!visibleCols[colPos]) {
               cell.style.display = 'none';
             } else {
               cell.style.display = '';
             }
          }
          colPos += orig;
        });
      });
    });

    // Update UI
    const count = globalHiddenAccountCols.size;
    countSpan.textContent = count;
    if(count > 0) {
      countSpan.style.display = 'inline-flex';
      showAllBtn.style.display = 'inline-flex';
    } else {
      countSpan.style.display = 'none';
      showAllBtn.style.display = 'none';
    }
  }

  function renderPanel() {
    const metaCols = getColumnMeta();
    if(metaCols.length === 0) {
      panel.innerHTML = '<div style="padding:10px;">No tables available yet.</div>';
      return;
    }
    
    const hiddenCols = metaCols.filter(col => globalHiddenAccountCols.has(col.accountIndex));
    
    if (hiddenCols.length === 0) {
      panel.innerHTML = '<div class="hidden-columns-empty">No hidden columns. Use the small eye button in a column header to hide one.</div>';
      return;
    }

    let html = '<div class="hidden-columns-grid">';
    hiddenCols.forEach(col => {
      const nameText = col.full && col.full !== col.label ? `${col.label} · ${col.full}` : col.label;
      html += `
        <div class="hidden-column-chip">
          <span class="hidden-column-name" title="${col.full}">${nameText}</span>
          <button type="button" class="hidden-column-show" data-account-index="${col.accountIndex}">Show</button>
        </div>
      `;
    });
    html += '</div>';
    html += '<button type="button" class="hidden-columns-show-all">Show all hidden columns</button>';
    panel.innerHTML = html;
  }

  // Generic dropdown toggle logic to ensure mutual exclusivity
  document.addEventListener('click', (e) => {
    const clickedToggle = e.target.closest('.dropdown-toggle');
    
    if (clickedToggle) {
      e.stopPropagation();
      const targetId = clickedToggle.dataset.target;
      const targetPanel = document.getElementById(targetId);
      
      // Close all others
      document.querySelectorAll('.dropdown-menu').forEach(p => {
        if (p !== targetPanel) p.style.display = 'none';
      });
      document.querySelectorAll('.dropdown-toggle').forEach(b => {
        if (b !== clickedToggle) b.setAttribute('aria-expanded', 'false');
      });

      // Toggle current
      const isExpanded = clickedToggle.getAttribute('aria-expanded') === 'true';
      if (!isExpanded) {
        if (targetId === 'globalHiddenColumnsPanel') renderPanel();
        targetPanel.style.display = 'block';
        clickedToggle.setAttribute('aria-expanded', 'true');
      } else {
        targetPanel.style.display = 'none';
        clickedToggle.setAttribute('aria-expanded', 'false');
      }
      return;
    }

    // Close all if clicked outside
    if (!e.target.closest('.dropdown-menu')) {
      document.querySelectorAll('.dropdown-menu').forEach(p => p.style.display = 'none');
      document.querySelectorAll('.dropdown-toggle').forEach(b => b.setAttribute('aria-expanded', 'false'));
    }
  });

  document.addEventListener('click', (e) => {
    const txDescToggle = e.target.closest('.tx-desc-column-toggle');
    if (txDescToggle && txDescToggle.dataset.collapseReady !== '1') {
      const table = txDescToggle.closest('.balance-table');
      if (table) {
        e.preventDefault();
        e.stopPropagation();
        const isCollapsed = table.classList.toggle('tx-desc-collapsed');
        txDescToggle.textContent = isCollapsed ? 'Show' : 'Hide';
        txDescToggle.setAttribute('aria-label', isCollapsed
          ? 'Show transaction description column'
          : 'Hide transaction description column');
        txDescToggle.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
        txDescToggle.title = isCollapsed
          ? 'Show transaction description column'
          : 'Hide transaction description column';
        return;
      }
    }
    
    // Catch inline hide buttons from table headers globally
    const hideBtn = e.target.closest('.account-column-hide');
    if (hideBtn) {
      e.stopPropagation();
      const accountIndex = Number(hideBtn.dataset.accountIndex);
      if (Number.isInteger(accountIndex)) {
        globalHiddenAccountCols.add(accountIndex);
        applyToAllTables();
      }
    }
  });

  panel.addEventListener('click', (e) => {
    const showBtn = e.target.closest('.hidden-column-show');
    if (showBtn) {
      const idx = Number(showBtn.dataset.accountIndex);
      globalHiddenAccountCols.delete(idx);
      applyToAllTables();
      renderPanel();
    }
    
    if (e.target.closest('.hidden-columns-show-all')) {
      globalHiddenAccountCols.clear();
      applyToAllTables();
      renderPanel();
    }
  });

  showAllBtn.addEventListener('click', () => {
    globalHiddenAccountCols.clear();
    applyToAllTables();
  });

  // Watch for new tables being added by script.js to apply rules immediately
  const observer = new MutationObserver(() => {
    if (getFirstTable()) {
       applyToAllTables();
    }
  });
  observer.observe(document.getElementById('outputCompanyName'), { childList: true, subtree: true });

});
</script>
</div> <!-- End of main-view-data -->

<div id="main-view-dashboard" style="display: none; margin-top: 16px;">
  <?php include 'dashboard.php'; ?>
</div>

</div> <!-- End of knowledge-shell -->
</div> <!-- End of company-view-page -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="dashboard.js?v=<?= filemtime(__DIR__ . '/dashboard.js') ?>"></script>

<?php include 'templates/footer.php'; ?>

<?php
// Start session and include header template
session_start(); 
require_once 'auth_guard.php';
$pageIsEmbedded = isset($_GET['embedded']) && $_GET['embedded'] === '1';
include 'templates/header.php';
?>


<div class="container">
    <!-- Page Title -->
   <!-- <p>This is styled with Materialize and a custom stylesheet located at <code>templates/style.php</code>.</p>-->
  </div>

  <!-- Horizontal scroll wrapper -->
<div class="table-scroll-wrapper">

  <button id="addTransactionBtn" class="floating-action-btn" style="top: 85px; left: 20px; position: fixed;">
    ➕ Add Business Transaction
  </button>

<div id="topActions" style="display:flex; justify-content:center; align-items:center; margin:16px 0; min-height: 50px;">

  <style>
  .mode-filter {
    display: inline-flex;
    gap: 10px;
    align-items: center;
    background: rgba(255, 255, 255, 0.5);
    padding: 5px 15px;
    border-radius: 999px;
  }
  .mode-btn {
    appearance: none;
    border: 2px solid #009682;
    background: #fff;
    color: #009682;
    border-radius: 999px;
    padding: 8px 18px;
    font-size: 14px;
    font-weight: 600;
    line-height: 1;
    cursor: pointer;
    transition: all .2s ease;
  }
  .mode-btn:hover {
    background: rgba(0,150,130,0.05);
  }
  .mode-btn.active {
    background: #009682;
    color: #fff;
  }
  </style>

  <div id="viewFilter" class="mode-filter">
    <button type="button" id="filterFinancial" class="mode-btn">Financial</button>
    <button type="button" id="filterCarbon" class="mode-btn">Carbon</button>
    <button type="button" id="filterAll" class="mode-btn active">All</button>
  </div>
</div>

<script>
(function() {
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

  // Apply visibility using REAL column positions (colspans-aware)
  function applyVisibleColumns(table, visibleCols, totalCols) {
    table.querySelectorAll('tr').forEach(row => {
      const cells = getCellElements(row);
      let colPos = 0;

      cells.forEach(cell => {
        const orig = parseInt(cell.dataset.origColspan || cell.getAttribute('colspan') || '1', 10);
        const start = colPos;
        const end = colPos + orig - 1;

        // count how many covered columns are visible
        let visCount = 0;
        for (let c = start; c <= end; c++) {
          if (c >= 0 && c < totalCols && visibleCols[c]) visCount++;
        }

        if (visCount === 0) {
          cell.style.display = 'none';
        } else {
          cell.style.display = '';
          // shrink colspan to only the visible part (prevents "empty table" areas)
          cell.setAttribute('colspan', String(visCount));
        }

        // IMPORTANT: advance by original colspan to keep alignment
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

      segments.push({ label, lower, start: idx, end: idx + cs - 1, colspan: cs });
      idx += cs;
    });

    // Fixed columns (# + description)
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

  function buildVisibleCols(totalCols, ranges) {
    const visible = new Array(totalCols).fill(false);
    const mark = (r) => {
      if (!r) return;
      for (let i = r.start; i <= r.end; i++) visible[i] = true;
    };
    mark(ranges.fixed);
    if (ranges.main) mark(ranges.main);
    return visible;
  }

  function init() {
    const table = document.getElementById('businessTable');
    if (!table) return;


    const viewFilter = document.getElementById('viewFilter');
    rememberOrigColspans(table);

    const meta = getHeaderMeta(table);
    if (!meta) return;

    const btnF = document.getElementById('filterFinancial');
    const btnC = document.getElementById('filterCarbon');
    const btnA = document.getElementById('filterAll');

    

    function setActive(activeBtn){
      [btnF, btnC, btnA].forEach(b => b && b.classList.remove('active'));
      activeBtn && activeBtn.classList.add('active');
    }function showAll() {
      setActive(btnA);
      const visible = new Array(meta.totalCols).fill(true);
      applyVisibleColumns(table, visible, meta.totalCols);
    }

    function showFinancial() {
      setActive(btnF);
      const main = meta.financialRange;
      const visible = buildVisibleCols(meta.totalCols, { fixed: meta.fixed, main });
      applyVisibleColumns(table, visible, meta.totalCols);
    }

    function showCarbon() {
      setActive(btnC);
      const main = meta.carbonRange;
      const visible = buildVisibleCols(meta.totalCols, { fixed: meta.fixed, main });
      applyVisibleColumns(table, visible, meta.totalCols);
    }

    btnF && btnF.addEventListener('click', showFinancial);
    btnC && btnC.addEventListener('click', showCarbon);
    btnA && btnA.addEventListener('click', showAll);

    showAll();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
</script>
</div>



  <!-- Table for balance with existing data-->
  
<!-- ========================================================= -->
<!-- ===============  VIEW FILTER (Financial / Carbon) ======== -->
<!-- ========================================================= -->


<table id="businessTable" class="balance-table">
  
  <thead>
    <tr>
      <th></th>
      <th colspan="1"></th>
      
      <th colspan="11">Financial Balance Sheet</th>
      
      <th colspan="7">Finanical Profit and Loss Account</th>
      
      <th colspan="8">CO2 in tons</th>
      
      <th colspan="5">CE Profit and Loss Account</th>
    </tr>
    <tr>
      <th></th>
      <th></th>
      <th colspan="7">Assets</th>
      
      <th colspan="4">Liabilities</th>
      
      <th colspan="2">Revenues</th>
      
      <th colspan="5">Expenses</th>
      
      <th colspan="4">CE in Assets</th>
      
      <th colspan="4">CE in liabilities and Equity</th>
      
      <th colspan="2">Offsets</th>
      
      <th colspan="3">CE Expenses</th>
    </tr>
    <tr>
      <th>#</th>
      <th>Transaction Description</th>
      <th>Cash</th><th>PPE</th><th>MAT</th><th>WIP</th><th>FG</th><th>Accounts Receivable</th><th>Pre-payments</th>
      
      <th>loans</th><th>Pre-payments</th><th>Accounts Payable</th><th>Equity</th>
      
      <th>Sales</th><th>Non-operating revenues</th>
      
      <th>CoGS</th><th>SG&A</th><th>Labor</th><th>Depreciation</th><th>Interest</th>
      
      <th>PPE</th><th>MAT</th><th>WIP</th><th>FG</th>
      
      <th>ETI</th><th>DE</th><th>DR</th><th>EQ</th>
      
      <th>Direct Removals</th><th>External Offsets</th>
      
      <th>CEGS</th><th>SG&A</th><th>Depreciation</th>
    </tr>
  </thead>

  <!-- Datenzeilen -->
  <tbody>
    <tr class="opening-row">
      <td></td><td><strong>Opening balance</strong></td>
      
      <td class = "cash"><strong>100.000 </strong><td class = "ppe"><strong>198.500 </strong></td><td class = "mat"><strong>20.000 </strong></td><td class ="wip"><strong>0 </strong></td><td class = "fg"><strong>10.000 </strong></td><td class = "ar"><strong>6.000 </strong></td><td><strong></strong></td>
      
      <td class = "loans"><strong>220.000 </strong></td><td class = "lprep"><strong>0 </strong></td><td class = "ap"><strong>3.050 </strong></td><td class = "eq"><strong>111.450 </strong></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td class = "co2ppe"><strong>19,0</strong></td><td class = "co2mat"><strong>3,0</strong></td><td class = "co2wip"><strong>0,0</strong></td><td class = "co2fg"><strong>10,0</strong></td>
    
      <td class ="co2eti"><strong>32,0</strong></td><td class ="co2de"><strong>4,0</strong></td class ="co2dr"><td><strong>0,0</strong></td><td class ="co2eq"><strong>-4,0</strong></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>1</td><td>The company issued a sales invoice (#437) for goods (PCF 2.3t CO2 cost 3,000) sold to customer BTM AG totaling 15,000.</td>
      
      <td></td><td></td><td></td><td></td><td class = "fg">-3.000 </td><td class = "ar">15.000 </td><td></td>
      
      <td></td><td></td><td></td><td class = "eq">12.000 </td>
      
      <td class ="sales">15.000 </td><td></td>
      
      <td class = "cogs">3.000 </td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td class = "co2fg">-2,3</td>
    
      <td></td><td></td><td></td><td class ="co2eq">-2,3</td>
      
      <td></td><td></td>
      
      <td class = "cecegs">2,3</td><td></td><td></td>
    </tr>
    <tr>
      <td>2</td><td>The company received office supplies (PCF 0.6t CO2) and the invoice (#QWE) amounting to 750.</td>
      
      <td></td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td class = "ap">750 </td><td class = "eq">-750 </td>
      
      <td></td><td></td>
      
      <td></td><td class = "sga">750 </td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td class ="co2eti">0,6</td><td></td><td></td><td class ="co2eq">-0,6</td>
      
      <td></td><td></td>
      
      <td></td><td class = "cesga">0,6</td><td></td>
    </tr>
    <tr>
      <td>3</td><td>The company places an purchase order for 3,000, for with Supplier Metal Ltd (order #ABC)</td>
      
      <td></td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>4</td><td>A payment of 750 was made to a supplier for an outstanding purchase invoice (#QWE).</td>
      
      <td class = "cash">-750 </td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td class = "ap">-750 </td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>5</td><td>A customer paid 4,500 to settle an outstanding account.</td>
      
      <td class = "cash">4.500 </td><td></td><td></td><td></td><td></td><td class = "ar">-4.500 </td><td></td>
      
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>6</td><td>The company paid monthly employee salaries totaling 8,000.</td>
      
      <td class = "cash">-8.000 </td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td class = "eq">- 8.000 </td>
      
      <td></td><td></td>
      
      <td></td><td></td><td class = "labor">8.000 </td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>7</td><td>A recurring monthly rent payment of 2,000 was made for the office premises (PCF 1.3t CO2).</td>
      
      <td class ="cash">-2.000 </td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td class = "eq">-2.000 </td>
      
      <td></td><td></td>
      
      <td></td><td class = "sga">2.000 </td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td class ="co2eti">1,3</td><td></td><td></td><td class ="co2eq">-1,3</td>
      
      <td></td><td></td>
      
      <td></td><td class = "cesga">1,3</td><td></td>
    </tr>
    <tr>
      <td>8</td><td>A supplier delivers the material (PCF 3.2t CO2) (order #ABC) and sends the purchase invoice over 3,300 payable in 2 weeks.</td>
      
      <td></td><td></td><td class = "mat">3.300 </td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td class = "ap">3.300 </td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td class = "co2mat">3,2</td><td></td><td></td>
    
      <td class ="co2eti">3,2</td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>9</td><td>The company places an order (#KLM) and makes a prepayment of 10,000 EUR</td>
      
      <td class ="cash">-10.000 </td><td></td><td></td><td></td><td></td><td></td><td class = "prep">10.000 </td>
      
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>10</td><td>Customer GMT places an order (#843) for 9,000 EUR and makes a prepayment for the full amount</td>
      
      <td class ="cash">9.000 </td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td class = "lprep">9.000 </td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>11</td><td>The outstanding electricity (PCF 0.8t CO2) bill amounting to 350 was paid by the company.</td>
      
      <td class ="cash">-350 </td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td class = "ap">-350 </td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>12</td><td>Metal to be used in the production (PCF 7.2t CO2) is delivered and paid in cash 12,500.</td>
      
      <td class ="cash">- 12.500 </td><td></td><td class = "mat">12.500 </td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td class = "co2mat">7,2</td><td></td><td class = "co2fg"></td>
    
      <td class ="co2eti">7,2</td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>13</td><td>Customer ASD places an order for 8,500 EUR of 65 units of the company's product (ordernumber #890)</td>
      
      <td></td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>14</td><td>Natural gas for the production (PCF 1.3t CO2) is delivered for 6,000, paid in cash</td>
      
      <td class ="cash">-6.000 </td><td></td><td class = "mat">6.000 </td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td class = "co2mat">1,3</td><td></td><td></td>
    
      <td class ="co2eti">1,3</td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>15</td><td>Started production using metal and the gas worth 18,500 EUR in the production, burning the gas and emitting 16.1t of CO2.</td>
      
      <td></td><td></td><td class = "mat">-18.500 </td><td class ="wip">18.500 </td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td class = "co2mat">-8,5</td><td class = "co2wip">24,6</td><td></td>
    
      <td></td><td class ="co2de">16,1</td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>16</td><td>The company pays the purchase invoice for order #ABC.</td>
      
      <td class ="cash">-3.300 </td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td class = "ap">-3.300 </td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>17</td><td>The company delivers order #843 (PCF 6.3t CO2 cost 3,000) and sends the sales invoice to the customer.</td>
      
      <td></td><td></td><td></td><td></td><td class = "fg">- 3.000 </td><td></td><td></td>
      
      <td></td><td class = "lprep">-9.000 </td><td></td><td class = "eq">6.000 </td>
      
      <td class ="sales">9.000  </td><td></td>
      
      <td class = "cogs">3.000 </td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td class = "co2fg">-6,3</td>
    
      <td></td><td></td><td></td><td class ="co2eq">-6,3</td>
      
      <td></td><td></td>
      
      <td class = "cecegs">6,3</td><td></td><td></td>
    </tr>
    <tr>
      <td>18</td><td>Work-in-progress is moved to finished goods completely.</td>
      
      <td></td><td></td><td></td><td class ="wip">- 18.500 </td><td class = "fg">18.500 </td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td class = "co2wip">-24,6</td><td class = "co2fg">24,6</td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>19</td><td>The company made a loan repayment installment of 3,000 to the bank.</td>
      
      <td class ="cash">3.000 </td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td class = "loans">3.000 </td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>20</td><td>Interest income of 120 was received from the bank.</td>
      
      <td class ="cash">120 </td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td class = "eq">120 </td>
      
      <td></td><td class = "nor">120 </td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>21</td><td>The company delivers order #890  (PCF 1.4t CO2 cost 4,500) and sends the sales invoice of 8,500 to the customer.</td>
      
      <td></td><td></td><td></td><td></td><td class = "fg">- 4.500 </td><td class = "ar">8.500 </td><td></td>
      
      <td></td><td></td><td></td><td class = "eq">4.000 </td>
      
      <td class ="sales">8.500 </td><td></td>
      
      <td class = "cogs">4.500 </td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td class = "co2fg">-1,4</td>
    
      <td></td><td></td><td></td><td class ="co2eq">-1,4</td>
      
      <td></td><td></td>
      
      <td class = "cecegs">1,4</td><td></td><td></td>
    </tr>
    <tr>
      <td>22</td><td>The customer pays the invoice for order #890.</td>
      
      <td class ="cash">8.500 </td><td></td><td></td><td></td><td></td><td class = "ar">-8.500 </td><td></td>
      
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>23</td><td>Waste from production (containing wood and other burnable material; 0.7t CO2) is burned by the company to heat the office building</td>
      
      <td></td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td class ="co2de">0,7</td><td></td><td class ="co2eq">- 0,7</td>
      
      <td></td><td></td>
      
      <td></td><td class = "cesga">0,7</td><td></td>
    </tr>
    <tr>
      <td>24</td><td>The company receives an invoice (#ING) for interest on loan of  180.</td>
      
      <td></td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td class = "ap">180 </td><td class = "eq">-180 </td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td class = "interest">180 </td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>25</td><td>The company paid loan interest expenses totaling €180 (invoice #ING)</td>
      
      <td class ="cash">-180 </td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td class = "ap">-180 </td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>26</td><td>The company delivers the order #843 to customer ASD</td>
      
      <td></td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>27</td><td>The company purchases a large drilling michine (PCF 55t CO2) for 50.000 (it will be depreciated in 5 years, linearly)</td>
      
      <td></td><td class = "ppe">50.000 </td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td class = "ap">50.000 </td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td class = "co2ppe">55,0</td><td></td><td></td><td></td>
    
      <td class ="co2eti">55,0</td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>28</td><td>The drilling machine depreciation for the month was recorded at 10,000. The same ratio is depreciated for CO2.</td>
      
      <td></td><td class = "ppe">-10.000 </td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td class = "eq">-10.000 </td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td class = "depre">10.000 </td><td></td>
      
      <td class = "co2ppe">-11,0</td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td class ="co2eq">-11,0</td>
      
      <td></td><td></td>
      
      <td></td><td></td><td class = "cedepre">11,0</td>
    </tr>
    <tr>
      <td>29</td><td>An outstanding invoice for an insurance premium for premises totaling 900 was made.</td>
      
      <td class ="cash">-900 </td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td class = "ap">-900 </td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>30</td><td>The company purchases a carbon offset certificate (5.0t CO2) from a carbon capture and storage facility and receives an invoice (#COZ) for 700</td>
      
      <td></td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td class = "ap">700 </td><td class = "eq">-700 </td>
      
      <td></td><td></td>
      
      <td></td><td class = "sga">700 </td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td class ="co2eti">-5,0</td><td></td><td></td><td class ="co2eq">5,0</td>
      
      <td></td><td class = "ceeoffsets">5,0</td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>31</td><td>The company distributed dividends of 5,000 to shareholders.</td>
      
      <td class ="cash">-5.000 </td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td class = "eq">-5.000 </td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>32</td><td>An outanding invoice for advertising (PCF 0.2 CO2) of 1,800 was paid to a marketing agency.</td>
      
      <td class ="cash">-1.800 </td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td class = "ap">-1.800 </td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td></td><td></td><td></td><td></td>
      
      <td></td><td></td>
      
      <td></td><td></td><td></td>
    </tr>
    <tr>
      <td>33</td><td>Employee travel expenses (0.4t CO2) were reimbursed by the company in the amount of 650.</td>
      
      <td class ="cash">-650 </td><td></td><td></td><td></td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td class = "eq">- 650 </td>
      
      <td></td><td></td>
      
      <td></td><td class = "sga">650 </td><td></td><td></td><td></td>
      
      <td></td><td></td><td></td><td></td>
    
      <td class ="co2eti">0,4</td><td></td><td></td><td class ="co2eq">-0,4</td>
      
      <td></td><td></td>
      
      <td></td><td class = "cesga">0,4</td><td></td>
    </tr>

    <tr id="closingRow">
  <td></td>
  <td class="bold">Closing Balance</td>
  <!-- Financial Balance Sheet - Assets -->
  <td></td> <!-- Cash -->
  <td></td> <!-- PPE -->
  <td></td> <!-- Materials -->
  <td></td> <!-- WIP -->
  <td></td> <!-- FG -->
  <td></td> <!-- AR -->
  <td></td> <!-- Pre-payments -->
  
  <!-- Financial Balance Sheet - Liabilities -->
  <td></td> <!-- Loans -->
  <td></td> <!-- Liabilities prepaid -->
  <td></td> <!-- AP -->
  <td></td> <!-- Equity -->
  
  <!-- Financial Profit and Loss Account - Revenues -->
  <td></td> <!-- Sales -->
  <td></td> <!-- Non-operating revenues -->
  
  <!-- Financial Profit and Loss Account - Expenses -->
  <td></td> <!-- CoGS -->
  <td></td> <!-- SGA -->
  <td></td> <!-- Labor -->
  <td></td> <!-- Depreciation -->
  <td></td> <!-- Interest -->
  
  <!-- CO2 in Assets -->
  <td></td> <!-- PPE -->
  <td></td> <!-- Materials -->
  <td></td> <!-- WIP -->
  <td></td> <!-- FG -->
  
  <!-- CO2 in Liabilities and Equity -->
  <td></td> <!-- ETI -->
  <td></td> <!-- DE -->
  <td></td> <!-- DR -->
  <td></td> <!-- EQ -->
  
  <!-- Offsets -->
  <td></td> <!-- Direct Removals -->
  <td></td> <!-- External Offsets -->
  
  <!-- CE Expenses -->
  <td></td> <!-- CEGS -->
  <td></td> <!-- SGA -->
  <td></td> <!-- Depreciation -->
</tr>

    <!-- Static Sum row for basic.php -->
     <!-- Style for cells of entire table-->
    <tr class="sum-groups-row">
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;">Sum</td>
      <!-- Empty cells for Financial Balance Sheet - Assets -->
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;">Sum</td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #dbe5ea;"></td>
      
      <!-- Empty cells for Financial Balance Sheet - Liabilities -->
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;">Sum</td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #dbe5ea;"></td>
      
      <!-- Empty cells for Financial Profit and Loss Account - Revenues -->
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #dbe5ea;">Sum</td>
      
      <!-- Empty cells for Financial Profit and Loss Account - Expenses -->
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;">Sum</td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #dbe5ea;"></td>
      
      <!-- Empty cells for CO2 in tons - CE in Assets -->
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;">Sum</td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #dbe5ea;"></td>
      
      <!-- Empty cells for CO2 in tons - CE in liabilities and Equity -->
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;">Sum</td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #dbe5ea;"></td>
      
      <!-- Empty cells for CE Profit and Loss Account - Offsets -->
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;">Sum</td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #dbe5ea;"></td>
      
      <!-- Empty cells for CE Profit and Loss Account - CE Expenses -->
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;">Sum</td>
      <td style="background-color: #f5f5f5; font-weight: bold; border-top: 2px solid #666; border-right: 1px solid #ccc;"></td>
    </tr>
    
    <!-- Static Profit row for basic.php -->
    <tr class="profit-row">
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;">Profit</td>
      <!-- Empty cells for Financial Balance Sheet - Assets and Liabilities -->
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #dbe5ea;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #dbe5ea;"></td>
      
      <!-- Financial Profit and Loss Account section -->
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #dbe5ea;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;">Profit</td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #dbe5ea; color: #009682;">0.00</td>
      
      <!-- CO2 in tons section -->
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #dbe5ea;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #dbe5ea;"></td>
      
      <!-- CE Profit and Loss Account section -->
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #dbe5ea;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;"></td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc;">Profit</td>
      <td style="background-color: rgba(0,150,130,0.10); font-weight: bold; border-top: 1px solid #666; border-right: 1px solid #ccc; color: #009682;">0.00</td>
    </tr>
    
      
  </tbody>
</table>

<!-- Modal -->
  <div id="transactionModal" class="modal">
    <div class="modal-content">
        <h3>New Business Transaction</h3>

              <!-- Carbon-Toggle (Radio Buttons)-->


        <label>Name:&nbsp;
          <input type="text" id="transactionName" placeholder="Transaction Description" />
        </label>

        
        <div id="valueContainer"></div>
      <!-- <button id="addValueRowBtn" type="button">➕ Add</button>-->

      <div class="carbonToggleBasic" style="margin-bottom: 1rem;">
          <label><input type="radio" name="carbonToggleBasic" class="carbonToggleRadioBasic"  value="noCarbon">No Carbon Involved</label>
          <label> <input type="radio" name="carbonToggleBasic" class="carbonToggleRadioBasic" value="carbon">Carbon Involved</label>
      </div>
        

      <div class="carbonFieldsContainerBasic hidden" style="display:flex;gap:.5rem;align-items:center;"></div>
    </div>

      <div class="modal-footer">
         <button id="saveTransactionBtn" type="button" class="confirmTxBtn btn-small">Add Transaction</button>
        <button id="cancelBtn" type="button" class="cancelTxBtn btn-small grey">Cancel</button>
      </div>
    </div>
  </div>
<script>

</script>
<script>
// Helper function to format numbers in German format (comma as decimal separator)
function formatGermanNumber(value) {
  if (value === 0) return '0,00';
  
  const num = Math.abs(value);
  const sign = value < 0 ? '-' : '';
  
  // Convert to string with 2 decimal places
  const numStr = num.toFixed(2);
  const [integerPart, decimalPart] = numStr.split('.');
  
  // Add thousand separators (periods) for integer part
  const withThousands = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  
  // Return with comma as decimal separator
  return sign + withThousands + ',' + decimalPart;
}

// Function to calculate the sum of the groups and subgroups
function berechneSummen() {
  console.log("=== berechneSummen STARTED ===", new Date().toLocaleTimeString());
  
  // Find row of closing balance
  const table = document.getElementById('businessTable');
  const closingRow = document.getElementById('closingRow');
  const sumRow = document.querySelector('.sum-groups-row');
  
  //presence chekc
  if (!table || !closingRow || !sumRow) {
    console.error("Necessary elements could not be found");
    return;
  }
  
  // Group definitions with start and end row
  // sumLabelCol = Column for "Sum" text (second to last column of the group)
  // sumValueCol = Column for the calculated sum value (last column of the group)
  const groups = [
    { name: 'Assets', startCol: 2, endCol: 8, sumLabelCol: 7, sumValueCol: 8 }, // Cash to Pre-payments
    { name: 'Liabilities', startCol: 9, endCol: 12, sumLabelCol: 11, sumValueCol: 12 }, // loans to Equity
    { name: 'Revenues', startCol: 13, endCol: 14, sumLabelCol: 13, sumValueCol: 14 }, // Sales to Non-operating revenues
    { name: 'Expenses', startCol: 15, endCol: 19, sumLabelCol: 18, sumValueCol: 19 }, // CoGS to Interest
    { name: 'CE in Assets', startCol: 20, endCol: 23, sumLabelCol: 22, sumValueCol: 23 }, // PPE to FG
    { name: 'CE in Liabilities', startCol: 24, endCol: 27, sumLabelCol: 26, sumValueCol: 27 }, // ETI to EQ
    { name: 'Offsets', startCol: 28, endCol: 29, sumLabelCol: 28, sumValueCol: 29 }, // Direct Removals to External Offsets
    { name: 'CE Expenses', startCol: 30, endCol: 32, sumLabelCol: 31, sumValueCol: 32 }  // CEGS to Depreciation
  ];
  
  console.log("Untergruppen-Definitionen:", groups);
  
  /// Calculate the sum for each group
  groups.forEach(group => {
    let sum = 0;
    
    console.log(`Berechne Summe für ${group.name} (Spalten ${group.startCol}-${group.endCol})`);
    console.log(`  Sum Label in Spalte ${group.sumLabelCol}, Sum Value in Spalte ${group.sumValueCol}`);
    
    // Iterate through all transaction rows (but not Closing Balance, Sum, or Profit rows)
    const rows = table.querySelectorAll('tbody tr');
    rows.forEach((row, rowIndex) => {
      // Skip Closing Balance, Sum, and Profit rows
      if (row.id === 'closingRow' || 
          row.classList.contains('sum-groups-row') || 
          row.classList.contains('profit-row')) {
        return;
      }
      
      // For each column in the group
      for (let col = group.startCol; col <= group.endCol; col++) {
        if (row.cells[col]) {
          const cellContent = row.cells[col].textContent.trim();
          
          // Use the parseGermanNumber helper function for consistent number parsing
          const value = parseGermanNumber(cellContent);
          
          if (!isNaN(value)) {
            sum += value;
            console.log(`    Zeile ${rowIndex}, Spalte ${col}: Wert ${value}, Laufende Summe: ${sum}`);
          }
        }
      }
    });
    
    // Display "Sum" label in the second-to-last column
    if (sumRow.cells[group.sumLabelCol]) {
      sumRow.cells[group.sumLabelCol].textContent = 'Sum';
      sumRow.cells[group.sumLabelCol].style.fontWeight = 'bold';
      console.log(`  "Sum" Label gesetzt in Spalte ${group.sumLabelCol}`);
    }
    
    // Display calculated sum in the last column
    if (sumRow.cells[group.sumValueCol]) {
      sumRow.cells[group.sumValueCol].textContent = formatGermanNumber(sum);
      sumRow.cells[group.sumValueCol].style.fontWeight = 'bold';
      console.log(`  Summe für ${group.name}: ${formatGermanNumber(sum)} in Spalte ${group.sumValueCol}`);
    } else {
      console.error(`  Keine Summen-Zelle gefunden für ${group.name} (Spalte ${group.sumValueCol})`);
    }
  });
  
  // Perform profit calculations
  calculateProfits();
}

// Function to calculate profit values
function calculateProfits() {
  const sumRow = document.querySelector('.sum-groups-row');
  const profitRow = document.querySelector('.profit-row');
  
  if (!sumRow || !profitRow) {
    console.error("Konnte Sum- oder Profit-Zeile nicht finden");
    return;
  }
  
  // Helper function to parse German number format
  function parseGermanNumber(text) {
    if (!text) return 0;
    
    // Remove all non-numeric characters except comma, dot, and minus
    let valueText = text.replace(/[^\d,.\-]/g, '');
    
    // German number format logic:
    // - Comma (,) = ALWAYS decimal separator  
    // - Dot (.) = ALWAYS thousand separator
    
    if (valueText.includes(',')) {
      // Has comma = decimal separator, all dots are thousand separators
      valueText = valueText.replace(/\./g, '').replace(',', '.');
    } else {
      // No comma = all dots are thousand separators (18.000 = 18000)
      valueText = valueText.replace(/\./g, '');
    }
    
    return parseFloat(valueText) || 0;
  }
  
  // 1. Financial Profit: Revenues - Expenses
  const revenuesSum = parseGermanNumber(sumRow.cells[14]?.textContent);
  const expensesSum = parseGermanNumber(sumRow.cells[19]?.textContent);
  const financialProfit = revenuesSum - expensesSum;
  
  console.log(`Financial Profit Berechnung: ${revenuesSum} - ${expensesSum} = ${financialProfit}`);
  
  // Display financial profit in column 19 (after the "Profit" text)
  if (profitRow.cells[19]) {
    profitRow.cells[19].textContent = formatGermanNumber(financialProfit);
    profitRow.cells[19].style.color = financialProfit >= 0 ? '#009682' : '#d32f2f'; // Grün für positiv, rot für negativ
  }
  
  // 2. CE Profit: Offsets - CE Expenses  
  const offsetsSum = parseGermanNumber(sumRow.cells[29]?.textContent);
  const ceExpensesSum = parseGermanNumber(sumRow.cells[32]?.textContent);
  const ceProfit = offsetsSum - ceExpensesSum;
  
  console.log(`CE Profit Berechnung: ${offsetsSum} - ${ceExpensesSum} = ${ceProfit}`);
  
  // Display CE profit in column 32 (after the "Profit" text)
  if (profitRow.cells[32]) {
    profitRow.cells[32].textContent = formatGermanNumber(ceProfit);
    profitRow.cells[32].style.color = ceProfit >= 0 ? '#009682' : '#d32f2f'; // Green for positive, red for negative
  }
  
  // 3. Equity Profit: Closing Balance minus Opening Balance in the Equity column (column 12)
  const table = document.getElementById('businessTable');
  const closingRow = document.getElementById('closingRow');
  
  if (table && closingRow) {
    // Opening Balance value from the first data row (Equity column 12)
    const firstDataRow = table.querySelector('tbody tr:first-child');
    const openingEquityText = firstDataRow?.cells[12]?.textContent.trim() || '0';
    const openingEquity = parseGermanNumber(openingEquityText);
    
    // Closing Balance value from the Closing Balance row (Equity column 12)  
    const closingEquityText = closingRow.cells[12]?.textContent.trim() || '0';
    const closingEquity = parseGermanNumber(closingEquityText);
    
    // Calculate equity difference
    const equityProfit = closingEquity - openingEquity;
    
    console.log(`Equity Profit Berechnung: Closing ${closingEquity} - Opening ${openingEquity} = ${equityProfit}`);
    
    // Display equity profit in column 12 of the profit row
    if (profitRow.cells[12]) {
      profitRow.cells[12].textContent = formatGermanNumber(equityProfit);
      profitRow.cells[12].style.color = equityProfit >= 0 ? '#009682' : '#d32f2f'; // Green for positive, red for negative
      profitRow.cells[12].style.fontWeight = 'bold';
    }
  }
  
  console.log("=== berechneSummen COMPLETED ===", new Date().toLocaleTimeString());
}

// Function to calculate and fill the Closing Balance row
// DEACTIVATED: calculateClosingBalance is now handled by script.js to prevent continuous calculations


// Event handler for the Add Transaction button
document.addEventListener('DOMContentLoaded', function() {
  // Note: Transaction handling and Closing Balance calculation is now managed by script.js
  // This avoids continuous calculations. We only handle Sum and Profit rows here.
  
  // Debouncing mechanism to prevent multiple calculations in quick succession
  let calculationTimeout = null;
  
  function debouncedBerechneSummen() {
    // Clear any existing timeout
    if (calculationTimeout) {
      clearTimeout(calculationTimeout);
    }
    
    // Set a new timeout
    calculationTimeout = setTimeout(() => {
      if (typeof berechneSummen === 'function') {
        console.log("Executing berechneSummen after debounce");
        berechneSummen();
      }
      calculationTimeout = null;
    }, 150); // Wait 150ms before executing
  }
  
  // Listen for custom events from script.js when transactions are added/removed
  document.addEventListener('transactionChanged', function() {
    console.log("transactionChanged event received");
    debouncedBerechneSummen();
  });
  
  // Initial run on page load - only for Sum and Profit rows
  setTimeout(() => {
    console.log("Initial page load calculation");
    debouncedBerechneSummen();
  }, 500);
});
</script>
<style>
  /* Horizontal scroll container */
  .table-scroll-wrapper {
    overflow-x: auto;
    overflow-y: visible;
    max-width: 100%;
    padding-bottom: 1rem;
  }

  /* Wide table layout; prevent wrapping by default */
  #businessTable {
    border-collapse: collapse;
    min-width: 1800px;
  }

  #businessTable th,
  #businessTable td {
    white-space: nowrap;
    vertical-align: middle;
  }

  /* Sticky header row */
  #businessTable thead th {
    position: sticky;
    top: 0;
    z-index: 3;
    background-color: #e0f7fa;
    vertical-align: middle;
  }
/* Center all table headers */
#businessTable thead th {
  text-align: center;
  vertical-align: middle;
}

/* Center structural rows (Opening balance, Assets, etc.) */
#businessTable .opening-row td,
#businessTable .section-row td {
  text-align: center;
  vertical-align: middle;
  font-weight: 600;
}
/* Center index / row number column (#) */
#businessTable th:first-child,
#businessTable td:first-child {
  text-align: center;
  vertical-align: middle;
}

  /* Column 1 (row index) */
  #businessTable th:nth-child(1),
  #businessTable td:nth-child(1) {
    position: sticky;
    left: 0;
    z-index: 4;
    background-color: #f5f5f5;
    /* Covers content behind sticky column */
    border-right: 1px solid #ddd;
    width: 55px;
    min-width: 55px;
    max-width: 55px;
    text-align: center;
  }

  /* Column 2 (transaction description) */
  #businessTable th:nth-child(2),
  #businessTable td:nth-child(2) {
    position: sticky;
    left: 55px;
    /* Width of column 1 */
    z-index: 4;
    background-color: #ffffff;
    /* Covers content behind sticky column */
    border-right: 1px solid #ddd;
    min-width: 420px;
    text-align: left;
    /* Minimum width for readable descriptions */
  }

  /* Keep sticky header above sticky columns */
  #businessTable thead th:nth-child(1),
  #businessTable thead th:nth-child(2) {
    z-index: 6;
  }

/* Opening & Closing Balance numbers bold (match Student Game) */
tr.opening-balance-row td:not(:first-child),
tr.closing-balance-row td:not(:first-child){
  font-weight:700;
}

</style>

<!-- ========================================================= -->
<!-- ===============  LEGEND + RADIO CSS  ==================== -->
<!-- ========================================================= -->
<style>
/* Ensure radio inputs remain usable */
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

/* ================= LEGEND ================= */
.legend-toggle {
  position: fixed;
  bottom: 30px;
  right: 30px;
  background: #009682;
  color: #fff;
  padding: 12px 20px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: bold;
  box-shadow: 0 4px 12px rgba(0,0,0,0.15);
  z-index: 9999;
}

.legend-panel {
  display: none;
  position: fixed;
  bottom: 90px;
  right: 30px;
  background: #ffffffee;
  backdrop-filter: blur(6px);
  padding: 20px 24px;
  border-radius: 14px;
  width: 330px;
  box-shadow: 0 6px 20px rgba(0,0,0,0.25);
  z-index: 9999;
}

.legend-panel h3 {
  margin: 0 0 12px 0;
  color: #009682;
  font-size: 1.3rem;
}

.legend-section-title {
  font-weight: 700;
  color: #009682;
  margin: 10px 0 6px;
  font-size: 1rem;
}

.legend-panel ul {
  list-style: none;
  padding: 0;
  margin: 0;
}

.legend-panel li {
  margin: 6px 0;
  font-size: 0.95rem;
  display: flex;
  align-items: center;
}

.legend-key {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 56px;
  height: 28px;
  font-weight: bold;
  background: #009682;
  color: #fff;
  border-radius: 6px;
  margin-right: 10px;
  font-size: 0.85rem;
  line-height: 1;
  text-align: center;
}

/* Opening & Closing Balance numbers bold (match Student Game) */
tr.opening-balance-row td:not(:first-child),
tr.closing-balance-row td:not(:first-child){
  font-weight:700;
}

</style>

<!-- ========================================================= -->
<!-- ===============  LEGEND HTML  ============================ -->
<!-- ========================================================= -->

<div class="legend-toggle">ℹ️ Legend</div>

<div class="legend-panel">

  <h3>Legend</h3>

  <!-- ================= FINANCIAL ================= -->
  <div class="legend-section-title">Financial</div>
  <ul>
    <li><span class="legend-key">BLD</span> Buildings</li>
    <li><span class="legend-key">CoGS</span> Cost of Goods Sold</li>
    <li><span class="legend-key">EQ</span> Equity</li>
    <li><span class="legend-key">FG</span> Finished Goods</li>
    <li><span class="legend-key">MAC</span> Machinery &amp; Equipment</li>
    <li><span class="legend-key">MAT</span> Raw Materials</li>
    <li><span class="legend-key">PPE</span> Property, Plant &amp; Equipment</li>
    <li><span class="legend-key">SG&amp;A</span> Selling, General &amp; Admin</li>
    <li><span class="legend-key">WIP</span> Work in Process</li>
  </ul>

  <hr>

  <!-- ================= CARBON ================= -->
  <div class="legend-section-title">Carbon</div>
  <ul>
    <li><span class="legend-key">CEGS</span> Carbon-Equivalent Goods Sold</li>
    <li><span class="legend-key">DE</span> Direct Emissions</li>
    <li><span class="legend-key">DR</span> Direct Removals</li>
    <li><span class="legend-key">ETI</span> Emissions Transferred In</li>
  </ul>

</div>

<!-- ========================================================= -->
<!-- ===============  LEGEND JS  ============================== -->
<!-- ========================================================= -->
<script>
document.addEventListener("DOMContentLoaded", () => {
  const toggle = document.querySelector(".legend-toggle");
  const panel = document.querySelector(".legend-panel");

  if (!toggle || !panel) {
    console.warn("[Legend] Toggle oder Panel nicht gefunden");
    return;
  }

  toggle.addEventListener("click", () => {
    panel.style.display = panel.style.display === "block" ? "none" : "block";
  });

  /* Klick außerhalb schließt die Legend */
  document.addEventListener("click", (e) => {
    if (!panel.contains(e.target) && !toggle.contains(e.target)) {
      panel.style.display = "none";
    }
  });
});
</script>


<script>
(function(){
  function computeFilterTop(){
    const viewFilter = document.getElementById('viewFilter');
    const table = document.getElementById('businessTable');

    const selectors = [
      'header', '.header', '.site-header', '.topbar', '.navbar', '.header-container',
      '.navigation', '.nav', '#header', '#topbar', '#navbar'
    ];
    const els = [];
    selectors.forEach(sel => document.querySelectorAll(sel).forEach(e => els.push(e)));
    if (document.body && document.body.firstElementChild) els.push(document.body.firstElementChild);

    let headerBottom = 0;
    els.forEach(el => {
      if (!el || !el.getBoundingClientRect) return;
      const r = el.getBoundingClientRect();
      if (r.height > 30 && r.top < 40) headerBottom = Math.max(headerBottom, r.bottom);
    });
    if (headerBottom < 40) headerBottom = 90;

    const padding = 10;
    let topPx = Math.round(headerBottom + padding);

    // Clamp to stay BETWEEN navbar and table (so it doesn't overlap the table header)
    if (viewFilter && table) {
      // ensure the filter is measurable
      const fh = viewFilter.offsetHeight || 44;
      const tableTop = table.getBoundingClientRect().top;

      // max top that still stays above the table
      const maxTop = Math.round(tableTop - fh - padding);

      // If there is room between navbar and table, clamp; otherwise keep below navbar
      if (maxTop > headerBottom + padding) {
        topPx = Math.min(topPx, maxTop);
      } else {
        topPx = Math.round(headerBottom + padding);
      }
    }

    document.documentElement.style.setProperty('--vf-top', topPx + 'px');
  }

  window.addEventListener('load', computeFilterTop);
  window.addEventListener('resize', computeFilterTop);
})();
</script>

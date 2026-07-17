<colgroup>
  <col class="student-col-index">
  <col class="student-col-desc">
  <?php for ($i = 0; $i < 31; $i++) echo '<col class="student-col-account">'; ?>
</colgroup>

<!-- Table header structure with grouped columns -->
<thead>
    <tr>
      <th class="sticky-index-head"></th>
      <th class="tx-desc sticky-desc-head" colspan="1"></th>
      
      <th class="sheet-head sheet-financial" colspan="11">Financial Balance Sheet</th>
      
      <th class="sheet-head sheet-profit" colspan="7">Finanical Profit and Loss Account</th>
      
      <th class="sheet-head sheet-carbon" colspan="8">CO2 in tons</th>
      
      <th class="sheet-head sheet-ce-profit" colspan="5">CE Profit and Loss Account</th>
    </tr>
    <tr>
      <th class="sticky-index-head"></th>
      <th class="tx-desc sticky-desc-head"></th>
      <th class="sub-head sub-assets" colspan="7">Assets</th>
      
      <th class="sub-head sub-liabilities" colspan="4">Liabilities</th>
      
      <th class="sub-head sub-revenues" colspan="2">Revenues</th>
      
      <th class="sub-head sub-expenses" colspan="5">Expenses</th>
      
      <th class="sub-head sub-ce-assets" colspan="4">CE in Assets</th>
      
      <th class="sub-head sub-ce-liabilities" colspan="4">CE in liabilities and Equity</th>
      
      <th class="sub-head sub-offsets" colspan="2">Offsets</th>
      
      <th class="sub-head sub-ce-expenses" colspan="3">CE Expenses</th>
    </tr>
    <tr>
      <th class="sticky-index-head">#</th>
      <th class="tx-desc">
        <div class="tx-desc-head-content">
          <span class="tx-desc-label">Transaction Description</span>
          <button type="button" class="tx-desc-column-toggle" id="toggleTxDescColumn" aria-label="Hide transaction description column" aria-expanded="true" title="Hide transaction description column">Hide</button>
        </div>
      </th>
      <th class="account-head" data-tooltip="Cash">Cash</th><th class="account-head" data-tooltip="Property, Plant and Equipment">PPE</th><th class="account-head" data-tooltip="Raw Materials">MAT</th><th class="account-head" data-tooltip="Work in Progress">WIP</th><th class="account-head" data-tooltip="Finished Goods">FG</th><th class="account-head" data-tooltip="Accounts Receivable">Accounts Receivable</th><th class="account-head" data-tooltip="Pre-payments (Asset)">Pre-payments (Asset)</th>
      
      <th class="account-head" data-tooltip="Loans">Loans</th><th class="account-head" data-tooltip="Pre-payments (Liab)">Pre-payments (Liab)</th><th class="account-head" data-tooltip="Accounts Payable">Accounts Payable</th><th class="account-head" data-tooltip="Equity">Equity</th>
      
      <th class="account-head" data-tooltip="Sales">Sales</th><th class="account-head" data-tooltip="Non-operating revenues">Non-operating revenues</th>
      
      <th class="account-head" data-tooltip="Cost of Goods Sold">CoGS</th><th class="account-head" data-tooltip="Selling, General and Administrative Expenses">SG&amp;A</th><th class="account-head" data-tooltip="Labor">Labor</th><th class="account-head" data-tooltip="Depreciation">Depreciation</th><th class="account-head" data-tooltip="Interest">Interest</th>
      
      <th class="account-head" data-tooltip="Property, Plant and Equipment (CO2)">PPE (CO2)</th><th class="account-head" data-tooltip="Raw Materials (CO2)">MAT (CO2)</th><th class="account-head" data-tooltip="Work in Progress (CO2)">WIP (CO2)</th><th class="account-head" data-tooltip="Finished Goods (CO2)">FG (CO2)</th>
      
      <th class="account-head" data-tooltip="Emissions Transferred In (CO2)">ETI (CO2)</th><th class="account-head" data-tooltip="Direct Emissions (CO2)">DE (CO2)</th><th class="account-head" data-tooltip="Direct Removals (CO2)">DR (CO2)</th><th class="account-head" data-tooltip="Equity (CO2)">EQ (CO2)</th>
      
      <th class="account-head" data-tooltip="Direct Removals (CO2)">Direct Removals (CO2)</th><th class="account-head" data-tooltip="External Offsets (CO2)">External Offsets (CO2)</th>
      
      <th class="account-head" data-tooltip="Carbon-Equivalent Goods Sold (CO2)">CEGS (CO2)</th><th class="account-head" data-tooltip="Selling, General and Administrative Expenses (CO2)">SG&amp;A (CO2)</th><th class="account-head" data-tooltip="Depreciation (CO2)">Depreciation (CO2)</th>
    </tr>
  </thead>

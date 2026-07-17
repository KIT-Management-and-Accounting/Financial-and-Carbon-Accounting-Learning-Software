<?php
session_start(); 

include 'templates/header.php';
?>

<!-- Button to open the transaction input popup -->
<div style="margin: 30px;">
  <button class="btn" onclick="showTransactionPopup()">New Business Transaction</button>
  <button class="btn orange" onclick="showAddAccount()">Add Account</button>
</div>

<!-- Popup for adding a new transaction -->
<div id="transactionPopup" style="display:none; position:fixed; top:20%; left:50%; transform:translate(-50%, 0); background:#fff; border:1px solid #ccc; padding:30px; z-index:1000; box-shadow:0 2px 10px rgba(0,0,0,0.2);">
  <h5>Add New Transaction</h5>
  <div class="input-field">
    <input type="text" id="transactionDesc" placeholder="Transaction Description">
  </div>
  <div class="input-field">
    <select id="accountSelect" class="browser-default"></select>
  </div>
  <div class="input-field">
    <input type="text" id="transactionAmount" placeholder="Amount">
  </div>
  <button class="btn" onclick="addTransaction()">Add</button> <!-- if the Add-Button is selected, the addTransaction-function is started -->
  <button class="btn grey" onclick="hideTransactionPopup()">Cancel</button>
</div>

<!-- Popup for adding a new account -->
<div id="addAccountDiv" style="display:none; position:fixed; top:30%; left:50%; transform:translate(-50%, 0); background:#fff; border:1px solid #ccc; padding:30px; z-index:1000; box-shadow:0 2px 10px rgba(0,0,0,0.2);">
  <h5>Add New Account</h5>
  <input type="text" id="newAccountName" placeholder="New Account Name">
  <button class="btn-small" onclick="addAccount()">Confirm</button>
  <button class="btn-small grey" onclick="hideAddAccount()">Cancel</button>
</div>

<!-- Overlay for popups -->
<div id="overlay" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.3); z-index:900;" onclick="hideAllPopups()"></div>

<!-- Container for the transaction table -->
<div id="transactionTableContainer" style="margin: 30px;"></div>

<script>
  // List of account headers (columns)
  let headers = [
    "Cash", "PPE", "MAT", "WIP", "FG", "Accounts Receivable", "Pre-payments", "Loans", "Accounts Payable", "Equity", "Sales", "Non-operating revenues", "CoGS", "SG&A", "Labor", "Depreciation Interest", "Direct Removals", "External Offsets", "CEGS"
  ];

  // Array to store all transaction rows
  const data = [];

  // Show the overlay and a popup
  function showPopup(popupId) {
    document.getElementById("overlay").style.display = "block";
    document.getElementById(popupId).style.display = "block";
  }

  // Hide all popups and overlay
  function hideAllPopups() {
    document.getElementById("overlay").style.display = "none";
    document.getElementById("transactionPopup").style.display = "none";
    document.getElementById("addAccountDiv").style.display = "none";
    // Clear input fields
    document.getElementById("transactionDesc").value = "";
    document.getElementById("transactionAmount").value = "";
    document.getElementById("newAccountName").value = "";
  }

  // Show transaction input popup
  function showTransactionPopup() {
    populateDropdown();   // first populate the dropdown menu via the function populateDropdown
    showPopup("transactionPopup");    // show the chosen popu for the Add Transaction
    document.getElementById("transactionDesc").focus();
  }

  // Hide transaction input popup
  function hideTransactionPopup() {
    hideAllPopups();
  }

  // Show add account popup
  function showAddAccount() {
    showPopup("addAccountDiv");
    document.getElementById("newAccountName").focus();
  }

  // Hide add account popup
  function hideAddAccount() {
    hideAllPopups();
  }

  // Populate the account dropdown with current headers
  function populateDropdown() {
    const select = document.getElementById("accountSelect");
    select.innerHTML = "";
    headers.forEach(header => {
      const option = document.createElement("option");
      option.value = header;
      option.textContent = header;
      select.appendChild(option);
    });
  }

  // Create and render the transaction table
  function createTransactionTable() {
    const container = document.getElementById("transactionTableContainer");
    container.innerHTML = "";

    const table = document.createElement("table");
    table.classList.add("striped");

    const thead = document.createElement("thead");
    const headRow = document.createElement("tr"); //top row of the table/titles

    // First column: Transaction Description
    const thDesc = document.createElement("th");
    thDesc.textContent = "Transaction Description";
    headRow.appendChild(thDesc);

    // Create a column for each account header with a delete button
    headers.forEach((h, idx) => {
      const th = document.createElement("th");
      th.style.position = "relative";
      th.textContent = h + " ";
      // Button to delete the account (column)
      const delBtn = document.createElement("button");
      delBtn.textContent = "❌";
      delBtn.style.marginLeft = "5px";
      delBtn.className = "btn-small red";
      delBtn.onclick = function (e) {
        e.stopPropagation();
        deleteAccount(idx);
      };
      th.appendChild(delBtn);
      headRow.appendChild(th);
    });

    thead.appendChild(headRow);
    table.appendChild(thead);

    const tbody = document.createElement("tbody");
    // Render each transaction row
    data.forEach(row => {
      const tr = document.createElement("tr");

      // First cell: Transaction Description
      const tdDesc = document.createElement("td");
      tdDesc.textContent = row[0];
      tr.appendChild(tdDesc);

      // Cells for each account (amount or empty)
      for (let i = 0; i < headers.length; i++) {
        const td = document.createElement("td");
        td.textContent = row[i + 1] || "";
        tr.appendChild(td);
      }

      tbody.appendChild(tr);
    });

    table.appendChild(tbody);
    container.appendChild(table);
  }

  // Add a new transaction row to the table
  function addTransaction() {
    // save the input as constants
    const desc = document.getElementById("transactionDesc").value.trim(); 
    const account = document.getElementById("accountSelect").value;
    const amountStr = document.getElementById("transactionAmount").value.trim();
    

    // Validate input fields
    if (!desc || !account || amountStr === "") {
      alert("Please fill in all fields.");
      return;
    }
    // check if the input in "Amount" is a number
    const amount = parseFloat(amountStr); //saves the amount as a float number
    if (isNaN(amount)) {
      alert("Please insert a valid number.");
      return;
    }

    // Create a new row with empty cells
    const newRow = new Array(headers.length + 1).fill("");
    newRow[0] = desc;
    const accountIndex = headers.indexOf(account);
    // Set the amount in the correct account column
    if (accountIndex >= 0) {
      newRow[accountIndex + 1] = amount;
    }

    data.push(newRow);
    createTransactionTable();

    // Clear input fields and close popup
    hideTransactionPopup();
  }

  // Add a new account (column) to the table and dropdown
  function addAccount() {
    const name = document.getElementById("newAccountName").value.trim();
    if (!name) {
      alert("Please enter an account name.");
      return;
    }
    headers.push(name);
    // Add an empty cell for the new account to all existing rows
    data.forEach(row => row.push(""));
    hideAddAccount();
    populateDropdown();
    createTransactionTable();
  }

  // Delete an account (column) from the table and dropdown
  function deleteAccount(idx) {
    headers.splice(idx, 1);
    // Remove the corresponding cell from all rows
    data.forEach(row => row.splice(idx + 1, 1));
    populateDropdown();
    createTransactionTable();
  }

  // Initialize dropdown and table on page load
  document.addEventListener("DOMContentLoaded", () => {
    populateDropdown();
    createTransactionTable();
  });
</script>

</body>
</html>
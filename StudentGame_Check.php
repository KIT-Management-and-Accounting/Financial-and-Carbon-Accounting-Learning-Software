<?php

function getStudentGameReferenceData(): array
{
return [

  // Opening Balance
  ["Opening balance",
    "100.000","198.500","20.000","0","10.000","6.000","","220.000","0","3.050","111.450",
    "","","","","","","","19,0","3,0","0,0","10,0","32,0","4,0","0,0","-4,0","","","","",""
  ],

  // 1
  ["The company issued a sales invoice (#437) for goods (PCF 2.3t CO2 cost €3,000) sold to customer BTM AG totaling €15,000.",
    "","","","","-3.000","15.000","","","","","12.000","15.000","","3.000",
    "","","","","","","","-2,3","","","","-2,3","","","2,3","",""
  ],

  // 2
  ["The company received office supplies (PCF 0.6t CO2) and the invoice (#QWE) amounting to €750.",
    "","","","","","","","","","750","-750","","","","750",
    "","","","","","","","0,6","","","-0,6","","","","0,6",""
  ],

  // 3
  ["The company places an purchase order for €3,000, for with Supplier Metal Ltd (order #ABC)",
    "","","","","","","","","","","","","","","","","","","","","","","","","","","","","","","",""
  ],

  // 4
  ["A payment of €750 was made to a supplier for an outstanding purchase invoice (#QWE).",
    "-750","","","","","","","","","-750","","","","","","","","","","","","","","","","","","","","",""
  ],

  // 5
  ["A customer paid €4,500 to settle an outstanding account.",
    "4.500","","","","","-4.500","","","","","","","","","","","","","","","","","","","","","","","","",""
  ],

  // 6
  ["The company paid monthly employee salaries totaling €8,000.",
    "-8.000","","","","","","","","","","-8.000","","","","","8.000",
    "","","","","","","","","","","","","","","",""
  ],

  // 7
  ["A recurring monthly rent payment of €2,000 was made for the office premises (PCF 1.3t CO2).",
    "-2.000","","","","","","","","","","-2.000","","","","2.000",
    "","","","","","","","1,3","","","-1,3","","","","1,3",""
  ],

  // 8
  ["A supplier delivers the material (PCF 3.2t CO2) (order #ABC) and sends the purchase invoice over €3,300 payable in 2 weeks.",
    "","","3.300","","","","","","","3.300","","","","","","",
    "","","","","3,2","","","3,2","","","","","","","",""
  ],

  // 9
  ["The company places an order (#KLM) and makes a prepayment of 10,000 EUR",
    "-10.000","","","","","","10.000","","","","","","","","","","","","","","","","","","","","","","","","",""
  ],

  // 10
  ["Customer GMT places an order (#843) for €9,000 EUR and makes a prepayment for the full amount",
    "9.000","","","","","","","","9.000","","","","","","","","","","","","","","","","","","","","","","",""
  ],

  // 11
  ["The outstanding electricity (PCF 0.8t CO2) bill amounting to €350 was paid by the company.",
    "-350","","","","","","","","","","-350","","","","","","","","","","","","","","","","","","","","",""
  ],

  // 12
  ["Metal to be used in the production (PCF 7.2t CO2) is delivered and paid in cash €12,500.",
    "-12.500","","12.500","","","","","","","","","","","","","","","","","7,2","","","7,2","","","","","","","",""
  ],

  // 13
  ["Customer ASD places an order for €8,500 EUR of 65 units of the company's product (ordernumber #890)",
    "","","","","","","","","","","","","","","","","","","","","","","","","","","","","","","",""
  ],

  // 14
  ["Natural gas for the production (PCF 1.3t CO2) is delivered for €6,000, paid in cash",
    "-6.000","","6.000","","","","","","","","","","","","","","","","","1,3","","","1,3","","","","","","","",""
  ],

  // 15
  ["Started production using metal and the gas worth 18,500 EUR in the production, burning the gas and emitting 16.1t of CO2.",
    "","","-18.500","18.500","","","","","","","","","","","","","","","","","-8,5","24,6","","","16,1","","","","","","",""
  ],

  // 16
  ["The company pays the purchase invoice for order #ABC.",
    "-3.300","","","","","","","","","-3.300","","","","","","","","","","","","","","","","","","","","",""
  ],

  // 17
  ["The company delivers order #843 (PCF 6.3t CO2 cost €3,000) and sends the sales invoice to the customer.",
    "","","","","-3.000","","","","-9.000","","6.000","9.000","","3.000",
    "","","","","","","","-6,3","","","","-6,3","","","6,3","",""
  ],

  // 18
  ["Work-in-progress is moved to finished goods completely.",
    "","","","-18.500","18.500","","","","","","","","","","","","","","","","","-24,6","24,6","","","","","","","","",""
  ],

  // 19
  ["The company made a loan repayment installment of €3,000 to the bank.",
    "3.000","","","","","","","3.000","","","","","","","","","","","","","","","","","","","","","","","",""
  ],

  // 20
  ["Interest income of €120 was received from the bank.",
    "120","","","","","","","","","","120","","120","","","","","","","","","","","","","","","","","","",""
  ],

  // 21
  ["The company delivers order #890  (PCF 1.4t CO2 cost €4,500) and sends the sales invoice of €8,500 to the customer.",
    "","","","","-4.500","8.500","","","","","4.000","8.500","","4.500",
    "","","","","","","","-1,4","","","","-1,4","","","1,4","",""
  ],

  // 22
  ["The customer pays the invoice for order #890.",
    "8.500","","","","","-8.500","","","","","","","","","","","","","","","","","","","","","","","","",""
  ],

  // 23
  ["Waste from production (containing wood and other burnable material; 0.7t CO2) is burned by the company to heat the office building",
    "","","","","","","","","","","","","","","","","","","","","","","","0,7","","-0,7","","","","0,7",""
  ],

  // 24
  ["The company receives an invoice (#ING) for interest on loan of  €180.",
    "","","","","","","","","","","180","-180","","","","","","180","","","","","","","","","","","","","","",""
  ],

  // 25
  ["The company paid loan interest expenses totaling €180 (invoice #ING)",
    "-180","","","","","","","","","","-180","","","","","","","","","","","","","","","","","","","","",""
  ],

  // 26
  ["The company delivers the order #843 to customer ASD",
    "","","","","","","","","","","","","","","","","","","","","","","","","","","","","","","",""
  ],

  // 27
  ["The company purchases a large drilling michine (PCF 55t CO2) for €50.000 (it will be depreciated in 5 years, linearly)",
    "","50.000","","","","","","","","50.000","","","","","","","","","55,0","","","","55,0","","","","","","","",""
  ],

  // 28
  ["The drilling machine depreciation for the month was recorded at €10,000. The same ratio is depreciated for CO2.",
    "","-10.000","","","","","","","","","-10.000","","","","","","10.000","","-11,0","","","","","","","-11,0","","","","","11,0"
  ],

  // 29
  ["An outstanding invoice for an insurance premium for premises totaling €900 was made.",
    "-900","","","","","","","","","","-900","","","","","","","","","","","","","","","","","","","","",""
  ],

  // 30
  ["The company purchases a carbon offset certificate (5.0t CO2) from a carbon capture and storage facility and receives an invoice (#COZ) for €700",
    "","","","","","","","","","","700","-700","","","","700","","","","","","","","","-5,0","","","5,0","","5,0","","",""
  ],

  // 31
  ["The company distributed dividends of €5,000 to shareholders.",
    "-5.000","","","","","","","","","","-5.000","","","","","","","","","","","","","","","","","","","","",""
  ],

  // 32
  ["An outanding invoice for advertising (PCF 0.2 CO2) of €1,800 was paid to a marketing agency.",
    "-1.800","","","","","","","","","","-1.800","","","","","","","","","","","","","","","","","","","","",""
  ],

  // 33
  ["Employee travel expenses (0.4t CO2) were reimbursed by the company in the amount of €650.",
    "-650","","","","","","","","","","-650","","","","650","","","","","","","","","0,4","","","-0,4","","","","0,4",""
  ],

  // Closing Balance
  ["Closing Balance",
    "73.690,00","238.500,00","23.300,00","0,00","18.000,00","16.500,00","10.000,00","223.000,00","0,00","50.700,00","106.290,00",
    "32.500,00","120,00","10.500,00","4.100,00","8.000,00","10.000,00","180,00",
    "63,0","6,2","0,0","24,6","96,0","20,8","0,0","-23,0","0,0","5,0","10,0","3,0","11,0"
  ],

  // Sum Row
  ["","","","","",""," Sum ","379.990,00","",""," Sum ","379.990,00"," Sum ","32.620,00","","",""," Sum ","32.780,00",
    "",""," Sum ","93,8","",""," Sum ","93,8"," Sum ","5",""," Sum ","24"
  ],

  // Profit Row
  ["","","","","","","","","","","","-5.160,00","","","","","","Profit","-160,00",
    "","","","","","","","","","","","Profit","-19,00"
  ]
];
}

$referenceData = getStudentGameReferenceData();

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
  header('Content-Type: application/javascript');
  echo "window.referenceData = " . json_encode($referenceData, JSON_UNESCAPED_UNICODE) . ";";
}

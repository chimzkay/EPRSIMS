<?php

return [
    'modules' => [
        'non_payment_administrative' => [
            'name' => 'Non-Payment Administrative Workflow',
            'purpose' => 'Administrative approvals that do not directly involve procurement.',
            'memo_types' => [
                'Public Notice',
                'Proposal',
                'Letter Seeking Approval',
                'Board Paper',
                'Council Submission',
            ],
            'workflow' => [
                'Requesting Officer',
                'HOD',
                'Council Secretary',
            ],
            'completion_label' => 'Completed',
            'artifact' => 'memo',
        ],

        'fuel_drawing' => [
            'name' => 'Fuel Drawing Request',
            'purpose' => 'Authorization to draw fuel already purchased and held by Stores or a fueling station.',
            'memo_types' => [
                'Fuel Drawing',
            ],
            'workflow' => [
                'Requesting Officer',
                'Council Secretary',
            ],
            'completion_label' => 'Approved for Fuel Drawing',
            'artifact' => 'fuel_drawing',
        ],

        'administrative_payments' => [
            'name' => 'Administrative Payments Workflow',
            'memo_types' => [
                'Allowances',
                'Imprest',
                'Salary',
                'Statutory Obligations',
                'CDF Related Payments',
                'Community Projects',
                'Skills Training',
                'Secondary School Bursaries',
                'Primary School Bursaries (Disabled Learners)',
                'Loans',
                'Grants to Cooperatives',
                'Grants to Clubs',
            ],
            'input_methods' => [
                'system_calculated' => [
                    'Allowances',
                    'Lunch',
                    'Transport based on distance',
                ],
                'manual_entry' => [
                    'Out of Pocket Claims',
                ],
                'upload_schedule' => [
                    'Salaries',
                    'Statutory Obligations',
                    'Bursaries',
                    'Loans',
                    'Grants',
                ],
            ],
            'claim_schedule_types' => [
                'Allowances',
                'Imprest',
            ],
            'workflow' => [
                'Requesting Officer',
                'HOD',
                'Council Secretary',
                'Internal Auditor',
                'Director Finance',
                'Accounts Officer',
                'Director Finance',
            ],
            'completion_label' => 'Closed',
            'artifact' => 'payment_schedule',
        ],

        'procurement' => [
            'name' => 'Procurement Workflow',
            'memo_types' => [
                'Procurement Request',
            ],
            'categories' => [
                'Goods',
                'Services',
                'Works',
                'Meals and Refreshments',
                'Stationery',
                'Fuel Requisition',
                'Venue Hire',
                'Equipment Hire',
            ],
            'type_details' => [
                'Goods' => [
                    'examples' => 'Computers, stationery, vehicles, fuel',
                    'documents' => 'Specifications, GRN, BIN Cards',
                ],
                'Services' => [
                    'examples' => 'Internet, repairs, consultancy, cleaning',
                    'documents' => 'Terms of Reference (TOR), Service Completion Report',
                ],
                'Works' => [
                    'examples' => 'Construction, road maintenance, building renovations',
                    'documents' => 'Bill of Quantities (BOQ), drawings/specifications, Works Completion Certificate',
                ],
                'Meals and Refreshments' => [
                    'examples' => 'Meals, refreshments and catering',
                    'documents' => 'Menu or specifications, quotation, delivery confirmation',
                ],
                'Stationery' => [
                    'examples' => 'Office stationery and consumables',
                    'documents' => 'Specifications, quotation, GRN, BIN Cards',
                ],
                'Fuel Requisition' => [
                    'examples' => 'Petrol, diesel and lubricants',
                    'documents' => 'Fuel requisition, quotation, fuel register or BIN Card',
                ],
                'Venue Hire' => [
                    'examples' => 'Conference, meeting and training venues',
                    'documents' => 'Venue requirements, quotation, service completion report',
                ],
                'Equipment Hire' => [
                    'examples' => 'Plant, machinery, vehicles and event equipment',
                    'documents' => 'Hire specifications, quotation, contract, completion report',
                ],
            ],
            'workflow' => [
                'Requesting Officer',
                'HOD',
                'Director Finance',
                'Council Secretary',
                'Chief Procurement Officer',
                'Internal Auditor',
                'Council Secretary',
                'Director Finance',
                'Accounts Officer',
                'Director Finance',
            ],
            'outputs' => [
                'Purchase Requisition',
                'RFQ',
                'Evaluation Report',
                'Purchase Order',
                'LPO',
                'Contract Documents',
            ],
            'completion_label' => 'Closed',
            'artifact' => 'purchase_requisition',
        ],

        'stores_inventory' => [
            'name' => 'Stores & Inventory Management',
            'functions' => [
                'Goods Received Note (GRN)',
                'Bin Cards',
                'Goods Issue Note',
                'Fuel Bin Card',
                'Fuel Ledger',
                'Stock Adjustments',
                'Fuel Requests',
                'Asset Register',
            ],
            'workflow' => [
                'Chief Procurement Officer',
                'Head of Stores',
            ],
            'outputs' => [
                'GRN Generated',
                'Stock Updated',
                'Asset Register Updated',
            ],
            'completion_label' => 'Completed',
            'artifact' => 'stores_record',
        ],

        'finance_payments' => [
            'name' => 'Finance & Payment Processing',
            'functions' => [
                'Payment Voucher',
                'Payment Schedule',
                'Supplier Payments',
                'Payroll Related Payments',
                'Statutory Remittances',
                'Imprest Retirement',
            ],
            'workflow' => [
                'Accounts Officer',
                'Director Finance',
            ],
            'outputs' => [
                'Payment Voucher',
                'Payment',
                'Audit Trail',
            ],
            'completion_label' => 'Paid',
            'artifact' => 'payment_schedule',
        ],
    ],

    'cross_cutting' => [
        'indo_zambia_corporate_banking_url' => env(
            'INDO_ZAMBIA_CORPORATE_BANKING_URL',
            'https://www.izb.co.zm/'
        ),
        'notifications' => [
            'Approval Requests',
            'Returns',
            'Resubmissions',
            'Approvals',
            'Reminders',
        ],
        'dashboard' => [
            'Pending Approvals',
            'Notifications',
            'Workflow Inbox',
            'Statistics',
            'Reports',
        ],
        'acting_officers' => true,
        'permanent_audit_trail' => true,
    ],
];

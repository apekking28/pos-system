<?php

namespace Database\Seeders;

use App\Models\{DocumentType, MatchingRule};
use Illuminate\Database\Seeder;

class CrossMatchingSeeder extends Seeder
{
    public function run(): void
    {
        $this->createDocumentTypes();
        $this->createMatchingRules();
    }

    protected function createDocumentTypes(): void
    {
        $documentTypes = [
            [
                'name' => 'Sales Invoice',
                'code' => 'SALES_INV',
                'description' => 'Customer sales invoices',
                'category' => 'transaction',
                'requires_validation' => true,
                'is_active' => true,
                'validation_rules' => [
                    'required_fields' => ['customer_name', 'amount', 'date'],
                    'amount_validation' => 'must_be_positive',
                ],
            ],
            [
                'name' => 'Purchase Invoice',
                'code' => 'PURCH_INV',
                'description' => 'Supplier purchase invoices',
                'category' => 'purchase',
                'requires_validation' => true,
                'is_active' => true,
                'validation_rules' => [
                    'required_fields' => ['supplier_name', 'amount', 'date'],
                    'amount_validation' => 'must_be_positive',
                ],
            ],
            [
                'name' => 'Receipt',
                'code' => 'RECEIPT',
                'description' => 'Transaction receipts',
                'category' => 'transaction',
                'requires_validation' => false,
                'is_active' => true,
                'validation_rules' => [
                    'required_fields' => ['transaction_number', 'amount'],
                ],
            ],
            [
                'name' => 'Delivery Note',
                'code' => 'DELIVERY',
                'description' => 'Goods delivery documents',
                'category' => 'stock',
                'requires_validation' => true,
                'is_active' => true,
                'validation_rules' => [
                    'required_fields' => ['product_list', 'quantity'],
                ],
            ],
            [
                'name' => 'Bank Statement',
                'code' => 'BANK_STMT',
                'description' => 'Bank statement entries',
                'category' => 'financial',
                'requires_validation' => true,
                'is_active' => true,
                'validation_rules' => [
                    'required_fields' => ['amount', 'date', 'reference'],
                ],
            ],
            [
                'name' => 'Tax Invoice',
                'code' => 'TAX_INV',
                'description' => 'Tax invoices for compliance',
                'category' => 'financial',
                'requires_validation' => true,
                'is_active' => true,
                'validation_rules' => [
                    'required_fields' => ['tax_number', 'amount', 'date'],
                ],
            ],
        ];

        foreach ($documentTypes as $type) {
            DocumentType::updateOrCreate(
                ['code' => $type['code']],
                $type
            );
        }

        $this->command->info('Document types created successfully');
    }

    protected function createMatchingRules(): void
    {
        $salesInvType = DocumentType::where('code', 'SALES_INV')->first();
        $purchInvType = DocumentType::where('code', 'PURCH_INV')->first();
        $receiptType = DocumentType::where('code', 'RECEIPT')->first();
        $deliveryType = DocumentType::where('code', 'DELIVERY')->first();

        $matchingRules = [
            // Sales Invoice Matching Rules
            [
                'name' => 'Sales Invoice to Transaction - Exact Match',
                'code' => 'SALES_INV_TXN_EXACT',
                'document_type_id' => $salesInvType->id,
                'target_entity' => 'transaction',
                'match_conditions' => [
                    'date_range' => 3,
                    'amount_match' => true,
                    'reference_match' => true,
                ],
                'tolerance_percentage' => 0.00,
                'priority' => 'critical',
                'require_approval' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Sales Invoice to Transaction - Fuzzy Match',
                'code' => 'SALES_INV_TXN_FUZZY',
                'document_type_id' => $salesInvType->id,
                'target_entity' => 'transaction',
                'match_conditions' => [
                    'date_range' => 7,
                    'amount_match' => true,
                    'reference_match' => false,
                ],
                'tolerance_percentage' => 5.00,
                'priority' => 'high',
                'require_approval' => true,
                'is_active' => true,
            ],

            // Purchase Invoice Matching Rules
            [
                'name' => 'Purchase Invoice to Purchase Order - Exact Match',
                'code' => 'PURCH_INV_PO_EXACT',
                'document_type_id' => $purchInvType->id,
                'target_entity' => 'purchase',
                'match_conditions' => [
                    'date_range' => 7,
                    'amount_match' => true,
                    'reference_match' => true,
                ],
                'tolerance_percentage' => 0.00,
                'priority' => 'critical',
                'require_approval' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Purchase Invoice to Purchase Order - Tolerant Match',
                'code' => 'PURCH_INV_PO_TOLERANT',
                'document_type_id' => $purchInvType->id,
                'target_entity' => 'purchase',
                'match_conditions' => [
                    'date_range' => 14,
                    'amount_match' => true,
                    'reference_match' => false,
                ],
                'tolerance_percentage' => 10.00,
                'priority' => 'medium',
                'require_approval' => true,
                'is_active' => true,
            ],

            // Receipt Matching Rules
            [
                'name' => 'Receipt to Transaction - Number Match',
                'code' => 'RECEIPT_TXN_NUMBER',
                'document_type_id' => $receiptType->id,
                'target_entity' => 'transaction',
                'match_conditions' => [
                    'date_range' => 1,
                    'amount_match' => false,
                    'reference_match' => true,
                ],
                'tolerance_percentage' => 0.00,
                'priority' => 'critical',
                'require_approval' => false,
                'is_active' => true,
            ],

            // Delivery Note Matching Rules
            [
                'name' => 'Delivery Note to Stock Movement - Date Match',
                'code' => 'DELIVERY_STOCK_DATE',
                'document_type_id' => $deliveryType->id,
                'target_entity' => 'stock_movement',
                'match_conditions' => [
                    'date_range' => 5,
                    'amount_match' => false,
                    'reference_match' => false,
                ],
                'tolerance_percentage' => 0.00,
                'priority' => 'medium',
                'require_approval' => true,
                'is_active' => true,
            ],
        ];

        foreach ($matchingRules as $rule) {
            MatchingRule::updateOrCreate(
                ['code' => $rule['code']],
                $rule
            );
        }

        $this->command->info('Matching rules created successfully');
    }
}

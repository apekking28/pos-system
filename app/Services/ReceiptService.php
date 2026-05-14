<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\Storage;
use Mike42\Escpos\Printer;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;
use Mike42\Escpos\PrintConnectors\FilePrintConnector;
use Exception;
use Illuminate\Support\Facades\Log;

class ReceiptService
{
    protected string $printerName;
    protected int $paperWidth = 32; // 80mm thermal printer

    public function __construct()
    {
        $this->printerName = config('pos.receipt_printer', 'TM-T82');
    }

    public function printReceipt(Transaction $transaction): bool
    {
        try {
            $connector = $this->getConnector();
            $printer = new Printer($connector);

            // Header
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->setEmphasis(true);
            $printer->text(config('app.name') . "\n");
            $printer->setEmphasis(false);
            $printer->text(config('pos.address', 'Jl. Example No. 123') . "\n");
            $printer->text("Tel: " . config('pos.phone', '081234567890') . "\n");
            $printer->text("\n");

            // Transaction Info
            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text(str_repeat("=", $this->paperWidth) . "\n");
            $printer->text("No: {$transaction->transaction_number}\n");
            $printer->text("Date: {$transaction->transaction_date->format('Y-m-d H:i')}\n");
            $printer->text("Cashier: {$transaction->user->name}\n");
            
            if ($transaction->customer) {
                $printer->text("Customer: {$transaction->customer->name}\n");
            }
            
            $printer->text(str_repeat("-", $this->paperWidth) . "\n");

            // Items
            $printer->setEmphasis(true);
            $printer->text("ITEMS\n");
            $printer->setEmphasis(false);

            foreach ($transaction->transactionItems as $item) {
                $productName = $item->product->name;
                $quantity = $item->quantity;
                $price = $item->price;
                $subtotal = $item->subtotal;

                $printer->text("{$productName}\n");
                $printer->text("  {$quantity} x " . number_format($price, 0, ',', '.') . " = " . number_format($subtotal, 0, ',', '.') . "\n");
            }

            $printer->text(str_repeat("-", $this->paperWidth) . "\n");

            // Totals
            $printer->text("Subtotal: " . number_format($transaction->subtotal, 0, ',', '.') . "\n");
            
            if ($transaction->discount_amount > 0) {
                $printer->text("Discount: " . number_format($transaction->discount_amount, 0, ',', '.') . "\n");
            }
            
            if ($transaction->tax_amount > 0) {
                $printer->text("Tax: " . number_format($transaction->tax_amount, 0, ',', '.') . "\n");
            }

            $printer->setEmphasis(true);
            $printer->text("TOTAL: " . number_format($transaction->total_price, 0, ',', '.') . "\n");
            $printer->setEmphasis(false);

            $printer->text("Payment: {$transaction->payment_method}\n");
            $printer->text("Paid: " . number_format($transaction->paid_amount, 0, ',', '.') . "\n");
            $printer->text("Change: " . number_format($transaction->change_amount, 0, ',', '.') . "\n");

            $printer->text("\n");

            // Points info
            if ($transaction->customer && $transaction->customer->is_member) {
                $points = (int) ($transaction->total_price / 1000);
                $printer->text("Points earned: {$points}\n");
                $printer->text("Total points: {$transaction->customer->points}\n");
                $printer->text("\n");
            }

            // Footer
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->text("Thank you for shopping!\n");
            $printer->text("This is not a fiscal receipt\n");
            $printer->text("\n");
            $printer->text("\n");

            // Cut paper
            $printer->cut();

            // Close connection
            $printer->close();

            Log::info("Receipt printed successfully", [
                'transaction_number' => $transaction->transaction_number
            ]);

            return true;
        } catch (Exception $e) {
            Log::error("Failed to print receipt", [
                'error' => $e->getMessage(),
                'transaction_id' => $transaction->id
            ]);
            return false;
        }
    }

    public function generateTextReceipt(Transaction $transaction): string
    {
        $receipt = [];
        
        $receipt[] = str_repeat("=", $this->paperWidth);
        $receipt[] = str_pad(config('app.name'), $this->paperWidth, ' ', STR_PAD_BOTH);
        $receipt[] = str_pad(config('pos.address', 'Jl. Example No. 123'), $this->paperWidth, ' ', STR_PAD_BOTH);
        $receipt[] = str_repeat("=", $this->paperWidth);
        $receipt[] = "";
        $receipt[] = "No: {$transaction->transaction_number}";
        $receipt[] = "Date: {$transaction->transaction_date->format('Y-m-d H:i')}";
        $receipt[] = "Cashier: {$transaction->user->name}";
        
        if ($transaction->customer) {
            $receipt[] = "Customer: {$transaction->customer->name}";
        }
        
        $receipt[] = str_repeat("-", $this->paperWidth);
        $receipt[] = "ITEMS";
        $receipt[] = str_repeat("-", $this->paperWidth);

        foreach ($transaction->transactionItems as $item) {
            $receipt[] = $item->product->name;
            $receipt[] = "  {$item->quantity} x " . number_format($item->price, 0, ',', '.') . " = " . number_format($item->subtotal, 0, ',', '.');
        }

        $receipt[] = str_repeat("-", $this->paperWidth);
        $receipt[] = "Subtotal: " . number_format($transaction->subtotal, 0, ',', '.');
        
        if ($transaction->discount_amount > 0) {
            $receipt[] = "Discount: " . number_format($transaction->discount_amount, 0, ',', '.');
        }
        
        if ($transaction->tax_amount > 0) {
            $receipt[] = "Tax: " . number_format($transaction->tax_amount, 0, ',', '.');
        }

        $receipt[] = "TOTAL: " . number_format($transaction->total_price, 0, ',', '.');
        $receipt[] = "Payment: {$transaction->payment_method}";
        $receipt[] = "Paid: " . number_format($transaction->paid_amount, 0, ',', '.');
        $receipt[] = "Change: " . number_format($transaction->change_amount, 0, ',', '.');

        if ($transaction->customer && $transaction->customer->is_member) {
            $points = (int) ($transaction->total_price / 1000);
            $receipt[] = "";
            $receipt[] = "Points earned: {$points}";
            $receipt[] = "Total points: {$transaction->customer->points}";
        }

        $receipt[] = "";
        $receipt[] = str_repeat("=", $this->paperWidth);
        $receipt[] = "Thank you for shopping!";
        $receipt[] = str_repeat("=", $this->paperWidth);

        return implode("\n", $receipt);
    }

    protected function getConnector()
    {
        $printerType = config('pos.printer_type', 'windows');
        
        switch ($printerType) {
            case 'windows':
                return new WindowsPrintConnector($this->printerName);
            case 'network':
                $printerIp = config('pos.printer_ip', '192.168.1.100');
                $printerPort = config('pos.printer_port', 9100);
                return new NetworkPrintConnector($printerIp, $printerPort);
            case 'file':
                return new FilePrintConnector("php://stdout");
            default:
                throw new Exception("Unsupported printer type: {$printerType}");
        }
    }

    public function testPrinter(): bool
    {
        try {
            $connector = $this->getConnector();
            $printer = new Printer($connector);

            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->text("PRINTER TEST\n");
            $printer->text("Success!\n");
            $printer->cut();
            $printer->close();

            return true;
        } catch (Exception $e) {
            Log::error("Printer test failed", [
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}

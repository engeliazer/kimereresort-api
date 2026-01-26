<?php

namespace App\Http\Controllers\report;

use App\Http\Controllers\common\BaseController;
use App\Models\reports\Report;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Mpdf\Mpdf;

class ReportsController extends BaseController
{
    public function purchaseRequest($id, $userId, $storeId): string
    {
        $request_id = $id;
        $requested_by = $userId;
        $store_id = $storeId;

        $report = DB::table('vw_purchase_requests')
            ->select(
                'id',
                'total_amount',
                'purchase_amount',
                'additional_amount',
                'description',
                'status',
                'requested_by',
                'created_by',
                'request_date'
            )
            ->where('id', $request_id)->first();

        $printed_by = DB::table('users')->where('id', $requested_by)
            ->select(DB::raw('CONCAT(first_name, " ", middle_name," ", last_name) as printed_by'))
            ->first();

        $store_name = DB::table('service_centers')->where('id', $storeId)
            ->select('name')
            ->value('name');

        $reportTitle = 'Purchase Request Form';

        //        get subscription name using store id
        $subscriber = DB::table('service_centers as stores')
            ->join('subscribers', 'stores.subscriber_id', '=', 'subscribers.id')
            ->where('stores.id', $storeId)
            ->select('subscribers.name as subscriber_name')
            ->first();

        $details = DB::table('vw_purchase_requests_details')
            ->select(
                DB::raw('ROW_NUMBER() OVER () as sn'),
                'product_name',
                'category_name',
                'description',
                'quantity',
                'rate',
                'amount'
            )
            ->where('request_id', $id);

        // Get the first row from the result set
        $firstRow = clone $details;
        $firstRow = $firstRow->first();

        // Get the column names as an array
        $columnNames = $firstRow ? array_keys(get_object_vars($firstRow)) : [];
        $reportDetails = $details->get();
        $numericColumnTotals = Report::calculateNumericColumnTotals($reportDetails);

        $approvals = DB::table('vw_approvals')
            ->where('process_id', '=', $request_id)
            ->where('process_name', '=', 'PURCHASE REQUEST')
            ->get();


        // Get logo image as base64 data URI for PDF (more reliable than file paths)
        // Prioritize actual storage path over symlinked public path
        // For mPDF, we need the actual file path, not the symlink
        $possiblePaths = [
            // Actual storage paths (preferred for file operations)
            storage_path('app/public/images/kimere.png'),
            storage_path('app/public/images/logo.png'),
            storage_path('app/public/images/logo-bwm.png'),
            // Symlinked public paths (fallback)
            public_path('storage/images/kimere.png'),
            public_path('storage/images/logo.png'),
            public_path('storage/images/logo-bwm.png'),
        ];
        
        $logoDataUri = '';
        $foundPath = null;
        
        foreach ($possiblePaths as $logoPath) {
            // Resolve symlinks to get actual file path
            $realPath = realpath($logoPath);
            if ($realPath === false) {
                $realPath = $logoPath; // Use original if realpath fails
            }
            
            if (file_exists($realPath) && is_file($realPath) && is_readable($realPath)) {
                try {
                    $imageData = file_get_contents($realPath);
                    if ($imageData === false || empty($imageData)) {
                        continue;
                    }
                    
                    $imageInfo = @getimagesize($realPath);
                    if ($imageInfo !== false && isset($imageInfo['mime'])) {
                        $mimeType = $imageInfo['mime'];
                        $logoDataUri = 'data:' . $mimeType . ';base64,' . base64_encode($imageData);
                        $foundPath = $realPath;
                        break; // Found and encoded successfully
                    }
                } catch (\Exception $e) {
                    // Continue to next path if this one fails
                    continue;
                }
            }
        }
        
        // Log if no image was found (for debugging)
        if (empty($logoDataUri)) {
            \Log::warning('Logo image not found for purchase request PDF. Tried paths: ' . implode(', ', $possiblePaths));
        } else {
            \Log::info('Logo image found at: ' . $foundPath);
        }
        
        // Also pass the found path as fallback (use real path, not symlink)
        $logoPathForFallback = $foundPath ?: '';
        
        $data = [
            'requestSummary' => $report,
            'reportTitle' => $reportTitle,
            'subscriber_name' => $subscriber->subscriber_name,
            'printed_by' => $printed_by->printed_by,
            'store_name' => $store_name,
            'reportCategory' => 'Purchase Request',
            'headerDetails' => $columnNames,
            'reportDetails' => $reportDetails,
            'numericColumnTotals' => $numericColumnTotals,
            'approvals' => $approvals,
            'logo_data_uri' => $logoDataUri,
            'logo_path' => $logoPathForFallback
        ];

        // Load the view and pass data to it
        $html = View::make('purchaseRequest', $data)->render();

        // Create temp directory if it doesn't exist
        $tempDir = storage_path('app/mpdf/tmp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        
        // Create an instance of mPDF (v8.2+ uses array configuration)
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L', // A4 landscape
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 20,
            'margin_bottom' => 10,
            'margin_header' => 9,
            'margin_footer' => 9,
            'tempDir' => $tempDir
        ]);

        // Get the absolute path of the watermark image
        $watermarkImagePath = public_path('storage/images/logo-bwm.png');

// Set watermark image
        $mpdf->SetWatermarkImage(
            $watermarkImagePath,
            0.1,
            'D',
        );
        $mpdf->showWatermarkImage = true; // Enable watermark image

        $mpdf->SetWatermarkText('Bwami Dubai Hotel',0.05);
        $mpdf->showWatermarkText = false;

        // Write the rendered HTML to mPDF
        $mpdf->WriteHTML($html);

        // Get the raw PDF content
//        $pdfContent = $mpdf->output();
        $pdfContent = $mpdf->Output();

        // Convert to base64
        $pdfBase64 = base64_encode($pdfContent);

        return $this->downloadPdf($pdfBase64);

    }

    public function downloadPdf($base64Pdf)
    {

        // Convert the base64 string to binary data
        $pdfData = base64_decode($base64Pdf);

        // Set the appropriate headers for the download response
        $headers = [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="purchase_request.pdf"',
        ];

        // Return the PDF as a download response
        return new Response($pdfData, 200, $headers);
    }

    public function leaseInvoice($id, $userId, $storeId): string
    {
        $booking_id = $id;
        $requested_by = $userId;
        $store_id = $storeId;

        $order = DB::table('orders')
            ->where('orders.lease_id', '=', $booking_id)
            ->first();

        $sale = DB::table('vw_lease_sale_summary')
            ->where('booking_id', '=', $booking_id)
            ->first();

//        $report = DB::table('vw_sale_details')
//            ->where('order_id', '=', $order->id)
//            ->first();

        $printed_by = DB::table('users')->where('id', $requested_by)
            ->select(DB::raw('CONCAT(first_name, " ", middle_name," ", last_name) as printed_by'))
            ->first();

        $store_name = DB::table('service_centers')->where('id', $storeId)
            ->select('name')
            ->value('name');

        $reportTitle = 'Commercial Invoice';

        //        get subscription name using store id
        $subscriber = DB::table('service_centers as stores')
            ->join('subscribers', 'stores.subscriber_id', '=', 'subscribers.id')
            ->where('stores.id', $storeId)
            ->select('subscribers.name as subscriber_name')
            ->first();

        $details = DB::table('vw_sale_item_details')
            ->where('sale_id', '=', $sale->id)
            ->where('product_id', '=', 3)
            ->select(
                'sale_date',
                DB::raw("concat(category_name,'-',product_name) as product"),
                'quantity',
                'unit_price',
                'subtotal as amount',
            )
            ->orderBy('id', 'desc'); // Get the first record, which will have the maximum id

        // Get the first row from the result set
        $firstRow = clone $details;
        $firstRow = $firstRow->first();

        // Get the column names as an array
        $columnNames = $firstRow ? array_keys(get_object_vars($firstRow)) : [];
        $reportDetails = $details->get();
        $numericColumnTotals = Report::calculateNumericColumnTotals($reportDetails);

        $receipts = DB::table('vw_receipt_details')
            ->where('sale_id', '=', $sale->id)
            ->orderBy('id', 'desc') // Order by id in descending order
            ->get(); // Get the first record, which will have the maximum id

        $total_payments = DB::table('vw_receipt_details')
            ->where('sale_id', '=', $sale->id)
            ->sum('amount');

        // Get logo image as base64 data URI for PDF (more reliable than file paths)
        // Prioritize actual storage path over symlinked public path
        // For mPDF, we need the actual file path, not the symlink
        $possiblePaths = [
            // Actual storage paths (preferred for file operations)
            storage_path('app/public/images/kimere.png'),
            storage_path('app/public/images/logo.png'),
            storage_path('app/public/images/logo-bwm.png'),
            // Symlinked public paths (fallback)
            public_path('storage/images/kimere.png'),
            public_path('storage/images/logo.png'),
            public_path('storage/images/logo-bwm.png'),
        ];
        
        $logoDataUri = '';
        $foundPath = null;
        
        foreach ($possiblePaths as $logoPath) {
            // Resolve symlinks to get actual file path
            $realPath = realpath($logoPath);
            if ($realPath === false) {
                $realPath = $logoPath; // Use original if realpath fails
            }
            
            if (file_exists($realPath) && is_file($realPath) && is_readable($realPath)) {
                try {
                    $imageData = file_get_contents($realPath);
                    if ($imageData === false || empty($imageData)) {
                        continue;
                    }
                    
                    $imageInfo = @getimagesize($realPath);
                    if ($imageInfo !== false && isset($imageInfo['mime'])) {
                        $mimeType = $imageInfo['mime'];
                        $logoDataUri = 'data:' . $mimeType . ';base64,' . base64_encode($imageData);
                        $foundPath = $realPath;
                        break; // Found and encoded successfully
                    }
                } catch (\Exception $e) {
                    // Continue to next path if this one fails
                    continue;
                }
            }
        }
        
        // Log if no image was found (for debugging)
        if (empty($logoDataUri)) {
            \Log::warning('Logo image not found for lease invoice PDF. Tried paths: ' . implode(', ', $possiblePaths));
        } else {
            \Log::info('Logo image found at: ' . $foundPath);
        }
        
        // Also pass the found path as fallback (use real path, not symlink)
        $logoPathForFallback = $foundPath ?: '';

        $data = [
            'invoiceSummary' => $sale,
            'reportTitle' => $reportTitle,
            'subscriber_name' => $subscriber->subscriber_name,
            'printed_by' => $printed_by->printed_by,
            'store_name' => $store_name,
            'reportCategory' => 'Purchase Request',
            'headerDetails' => $columnNames,
            'invoiceDetails' => $reportDetails,
            'numericColumnTotals' => $numericColumnTotals,
            'receipts' => $receipts,
            'total_payments' => $total_payments,
            'logo_data_uri' => $logoDataUri,
            'logo_path' => $logoPathForFallback,
            'account' => [
                'nmb_account_name' => 'Bwami Dubai Hotel',
                'nmb_account_number' => '51410054887',
                'nmb_bank_name' => 'NMB Bank PLC',
                'nmb_branch' => 'Kasulu',
                'crdb_account_name' => 'Bwami Dubai Hotel',
                'crdb_account_number' => '0150718463100',
                'crdb_bank_name' => 'CRDB Bank PLC',
                'crdb_branch' => 'Kasulu',
            ],
        ];

        // Load the view and pass data to it
        $html = View::make('leaseInvoice', $data)->render();

        // Create temp directory if it doesn't exist
        $tempDir = storage_path('app/mpdf/tmp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        
        // Create an instance of mPDF (v8.2+ uses array configuration)
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L', // A4 landscape
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 16,
            'margin_bottom' => 16,
            'margin_header' => 9,
            'margin_footer' => 9,
            'tempDir' => $tempDir
        ]);

        // Write the rendered HTML to mPDF
        $mpdf->WriteHTML($html);

        // Get the raw PDF content
//        $pdfContent = $mpdf->output();
        $pdfContent = $mpdf->Output();

        // Convert to base64
        $pdfBase64 = base64_encode($pdfContent);

        return $this->downloadPdf($pdfBase64);

    }

    public function otherBills($id, $userId, $storeId): string
    {
        $booking_id = $id;
        $requested_by = $userId;
        $store_id = $storeId;

        $order = DB::table('orders')
            ->where('orders.lease_id', '=', $booking_id)
            ->first();

        $sale = DB::table('vw_other_bill_details')
            ->select(
                DB::raw('SUM(sales_amount) as total_amount'),
                'subscriber_id',
                'customer_name',
                'customer_phone',
                'customer_email',
                'company',
                'reference as invoice_number',
                'space_name',
                'category_name',
                'reference',
                'status',
                'booking_id',
                DB::raw('SUM(total_amount) as total_amount'),
                DB::raw('max(sale_date) as sale_date')
            )
            ->where('booking_id', '=',$booking_id)
            ->groupBy(
                'subscriber_id',
                'customer_name',
                'customer_phone',
                'customer_email',
                'company',
                'space_name',
                'category_name',
                'reference',
                'status',
                'booking_id'
            )
            ->first();


//        $report = DB::table('vw_sale_details')
//            ->where('order_id', '=', $order->id)
//            ->first();

        $printed_by = DB::table('users')->where('id', $requested_by)
            ->select(DB::raw('CONCAT(first_name, " ", middle_name," ", last_name) as printed_by'))
            ->first();

        $store_name = DB::table('service_centers')->where('id', $storeId)
            ->select('name')
            ->value('name');

        $reportTitle = 'In-House Bills Invoice';

        //        get subscription name using store id
        $subscriber = DB::table('service_centers as stores')
            ->join('subscribers', 'stores.subscriber_id', '=', 'subscribers.id')
            ->where('stores.id', $storeId)
            ->select('subscribers.name as subscriber_name')
            ->first();

        $details = DB::table('vw_sale_item_details')
            ->where('lease_id', '=', $booking_id)
            ->whereNot('product_id', '=', 3)
            ->select(
                'sale_date',
                DB::raw("concat(category_name,'-',product_name) as product"),
                'quantity',
                'unit_price',
                'subtotal as amount',
            )
            ->orderBy('id', 'desc'); // Get the first record, which will have the maximum id

        // Get the first row from the result set
        $firstRow = clone $details;
        $firstRow = $firstRow->first();

        // Get the column names as an array
        $columnNames = $firstRow ? array_keys(get_object_vars($firstRow)) : [];
        $reportDetails = $details->get();
        $numericColumnTotals = Report::calculateNumericColumnTotals($reportDetails);

        $receipts = DB::table('vw_receipt_details')
            ->where('lease_id', '=', $booking_id)
            ->orderBy('id', 'desc') // Order by id in descending order
            ->get(); // Get the first record, which will have the maximum id

        $total_payments = DB::table('vw_receipt_details')
            ->where('lease_id', '=', $booking_id)
            ->sum('amount');

        // Get logo image as base64 data URI for PDF (more reliable than file paths)
        // Prioritize actual storage path over symlinked public path
        // For mPDF, we need the actual file path, not the symlink
        $possiblePaths = [
            // Actual storage paths (preferred for file operations)
            storage_path('app/public/images/kimere.png'),
            storage_path('app/public/images/logo.png'),
            storage_path('app/public/images/logo-bwm.png'),
            // Symlinked public paths (fallback)
            public_path('storage/images/kimere.png'),
            public_path('storage/images/logo.png'),
            public_path('storage/images/logo-bwm.png'),
        ];
        
        $logoDataUri = '';
        $foundPath = null;
        
        foreach ($possiblePaths as $logoPath) {
            // Resolve symlinks to get actual file path
            $realPath = realpath($logoPath);
            if ($realPath === false) {
                $realPath = $logoPath; // Use original if realpath fails
            }
            
            if (file_exists($realPath) && is_file($realPath) && is_readable($realPath)) {
                try {
                    $imageData = file_get_contents($realPath);
                    if ($imageData === false || empty($imageData)) {
                        continue;
                    }
                    
                    $imageInfo = @getimagesize($realPath);
                    if ($imageInfo !== false && isset($imageInfo['mime'])) {
                        $mimeType = $imageInfo['mime'];
                        $logoDataUri = 'data:' . $mimeType . ';base64,' . base64_encode($imageData);
                        $foundPath = $realPath;
                        break; // Found and encoded successfully
                    }
                } catch (\Exception $e) {
                    // Continue to next path if this one fails
                    continue;
                }
            }
        }
        
        // Log if no image was found (for debugging)
        if (empty($logoDataUri)) {
            \Log::warning('Logo image not found for in-house bills invoice PDF. Tried paths: ' . implode(', ', $possiblePaths));
        } else {
            \Log::info('Logo image found at: ' . $foundPath);
        }
        
        // Also pass the found path as fallback (use real path, not symlink)
        $logoPathForFallback = $foundPath ?: '';

        $data = [
            'invoiceSummary' => $sale,
            'reportTitle' => $reportTitle,
            'subscriber_name' => $subscriber->subscriber_name,
            'printed_by' => $printed_by->printed_by,
            'store_name' => $store_name,
            'reportCategory' => 'Purchase Request',
            'headerDetails' => $columnNames,
            'invoiceDetails' => $reportDetails,
            'numericColumnTotals' => $numericColumnTotals,
            'receipts' => $receipts,
            'total_payments' => $total_payments,
            'logo_data_uri' => $logoDataUri,
            'logo_path' => $logoPathForFallback,
            'account' => [
                'nmb_account_name' => 'Bwami Dubai Hotel',
                'nmb_account_number' => '51410054887',
                'nmb_bank_name' => 'NMB Bank PLC',
                'nmb_branch' => 'Kasulu',
                'crdb_account_name' => 'Bwami Dubai Hotel',
                'crdb_account_number' => '0150718463100',
                'crdb_bank_name' => 'CRDB Bank PLC',
                'crdb_branch' => 'Kasulu',
            ],
        ];

        // Load the view and pass data to it
        $html = View::make('inHouseBillsInvoice', $data)->render();

        // Create temp directory if it doesn't exist
        $tempDir = storage_path('app/mpdf/tmp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        
        // Create an instance of mPDF (v8.2+ uses array configuration)
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L', // A4 landscape
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 16,
            'margin_bottom' => 16,
            'margin_header' => 9,
            'margin_footer' => 9,
            'tempDir' => $tempDir
        ]);

        // Write the rendered HTML to mPDF
        $mpdf->WriteHTML($html);

        // Get the raw PDF content
//        $pdfContent = $mpdf->output();
        $pdfContent = $mpdf->Output();

        // Convert to base64
        $pdfBase64 = base64_encode($pdfContent);

        return $this->downloadPdf($pdfBase64);

    }

}

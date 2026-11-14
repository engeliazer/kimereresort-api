<?php

namespace App\Http\Controllers\report;

use App\Http\Controllers\common\BaseController;
use App\Models\reports\Report;
use App\Support\TaxDisplayFormat;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
            ->select(
                'subscribers.name as subscriber_name',
                'subscribers.tin as subscriber_tin',
                'subscribers.vrn as subscriber_vrn',
            )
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
            'subscriber_tin' => $subscriber->subscriber_tin ?? null,
            'subscriber_vrn' => $subscriber->subscriber_vrn ?? null,
            'printed_by' => $printed_by->printed_by,
            'store_name' => $store_name,
            'reportCategory' => 'Purchase Request',
            'headerDetails' => $columnNames,
            'reportDetails' => $reportDetails,
            'numericColumnTotals' => $numericColumnTotals,
            'approvals' => $approvals,
            'logo_data_uri' => $logoDataUri,
            'logo_path' => $logoPathForFallback,
            'logo_absolute_path' => $logoPathForFallback !== '' ? $logoPathForFallback : null,
            'pdf_mode' => true,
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
            'format' => 'A4-P', // A4 landscape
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

        // 'D' keeps natural image size, which can appear too large.
        // Calculate mPDF's fit-to-printable size and use half of it.
        $watermarkSize = 'F';
        $imgInfo = @getimagesize($watermarkImagePath);
        if ($imgInfo !== false && $imgInfo[0] > 0 && $imgInfo[1] > 0) {
            $maxW = $mpdf->pgwidth;
            $maxH = $mpdf->h - $mpdf->tMargin - $mpdf->bMargin;
            $w = $maxW;
            $h = $w * ($imgInfo[1] / $imgInfo[0]);
            if ($h > $maxH) {
                $h = $maxH;
                $w = $h * ($imgInfo[0] / $imgInfo[1]);
            }
            $watermarkSize = [$w * 0.5, $h * 0.5];
        }

        $mpdf->SetWatermarkImage(
            $watermarkImagePath,
            0.1,
            $watermarkSize,
            'F',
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

        $company_tin = null;
        $company_vrn = null;
        if ($order) {
            $companyRow = DB::table('orders')
                ->join('customers', 'customers.id', '=', 'orders.customer_id')
                ->leftJoin('companies', 'companies.id', '=', 'customers.company_id')
                ->where('orders.id', $order->id)
                ->select('companies.tin', 'companies.vrn')
                ->first();
            if ($companyRow) {
                $company_tin = $companyRow->tin;
                $company_vrn = $companyRow->vrn;
            }
        }

        $sale = DB::table('vw_lease_sale_summary')
            ->where('booking_id', '=', $booking_id)
            ->first();

        $bookingDetails = DB::table('lease_bookings')
            ->where('id', '=', $booking_id)
            ->first();

        $booking_stay_display = '';
        if ($bookingDetails) {
            $inRaw = data_get($bookingDetails, 'check_in_date');
            $outRaw = data_get($bookingDetails, 'check_out_date');
            $start = data_get($bookingDetails, 'start_date');
            $end = data_get($bookingDetails, 'end_date');

            if (! filled($inRaw) && ! filled($outRaw)) {
                if ($start) {
                    $booking_stay_display = Carbon::parse($start)->format('d/m/Y');
                }
            } else {
                $checkIn = filled($inRaw) ? Carbon::parse($inRaw) : ($start ? Carbon::parse($start) : null);
                $checkOut = filled($outRaw) ? Carbon::parse($outRaw) : ($end ? Carbon::parse($end) : null);
                if ($checkIn && $checkOut) {
                    $booking_stay_display = $checkIn->format('d/m/Y').' - '.$checkOut->format('d/m/Y');
                } elseif ($checkIn) {
                    $booking_stay_display = $checkIn->format('d/m/Y');
                } elseif ($checkOut) {
                    $booking_stay_display = $checkOut->format('d/m/Y');
                }
            }
        }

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
            ->select(
                'subscribers.name as subscriber_name',
                'subscribers.tin as subscriber_tin',
                'subscribers.vrn as subscriber_vrn'
            )
            ->first();

        $details = DB::table('vw_sale_item_details')
            ->where('sale_id', '=', $sale->id)
            ->where('product_id', '=', 3)
            ->select(
                DB::raw('ROW_NUMBER() OVER (ORDER BY id DESC) AS sn'),
                'sale_date',
                DB::raw(
                    'CONCAT(
                        product_name,
                        IF(
                            LENGTH('.self::leaseInvoiceLineDescriptionSql().') > 0,
                            CONCAT(\' - \', '.self::leaseInvoiceLineDescriptionSql().'),
                            \'\'
                        )
                    ) as product'
                ),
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
        $subscriber_tin = $subscriber?->subscriber_tin ?? null;
        $subscriber_vrn = $subscriber?->subscriber_vrn ?? null;
        $numericColumnTotals = Report::calculateNumericColumnTotals($reportDetails);

        $receipts = DB::table('vw_receipt_details')
            ->where('sale_id', '=', $sale->id)
            ->orderBy('id', 'desc') // Order by id in descending order
            ->get(); // Get the first record, which will have the maximum id

        $total_payments = DB::table('vw_receipt_details')
            ->where('sale_id', '=', $sale->id)
            ->sum('amount');

        $data = [
            'invoiceSummary' => $sale,
            'booking_stay_display' => $booking_stay_display,
            'company_tin' => TaxDisplayFormat::tin($company_tin),
            'company_vrn' => TaxDisplayFormat::vrn($company_vrn),
            'subscriber_tin' => TaxDisplayFormat::tin($subscriber_tin),
            'subscriber_vrn' => TaxDisplayFormat::vrn($subscriber_vrn),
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
            'account' => [
                'nmb_account_name' => '',
                'nmb_account_number' => '',
                'nmb_bank_name' => '',
                'nmb_branch' => '',
                'crdb_account_name' => 'KIMERE RESORT',
                'crdb_account_number' => '0150413772200',
                'crdb_bank_name' => 'CRDB Bank PLC',
                'crdb_branch' => '',
            ],
        ];

        $data = array_merge($data, $this->resolveReportLogo());
        $data['pdf_mode'] = true;
        $data = $this->embedReportLogoDataUri($data);

        // Load the view and pass data to it
        $html = View::make('leaseInvoice', $data)->render();

        $tempDir = storage_path('app/mpdf/tmp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        // Create an instance of mPDF
        //        $mpdf = new Mpdf();
        // Create an instance of mPDF (v8.2+ uses array configuration)
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-P', // A4 portrait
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
        $pdfContent = $mpdf->Output($reportTitle.' '.$sale->reference.'.pdf', 'I');


        // Convert to base64
        $pdfBase64 = base64_encode($pdfContent);

        return $this->downloadPdf($pdfBase64);

    }
    public function guestRegistrationFormPdf($leaseBookingId, $userId, $storeId): Response|JsonResponse
    {
        $data = $this->buildGuestRegistrationFormData((int) $leaseBookingId, (int) $userId, (int) $storeId);
        if ($data === null) {
            return $this->sendResponse([
                'status' => 404,
                'message' => 'Lease booking not found',
            ], 'Lease booking not found', 404);
        }

        $data['pdf_mode'] = true;
        $data = $this->embedReportLogoDataUri($data);
        $html = View::make('guestRegistrationForm', $data)->render();

        $tempDir = storage_path('app/mpdf/tmp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        // Create an instance of mPDF
        //        $mpdf = new Mpdf();
        // Create an instance of mPDF (v8.2+ uses array configuration)
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-P', // A4 portrait
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 16,
            'margin_bottom' => 16,
            'margin_header' => 9,
            'margin_footer' => 9,
            'tempDir' => $tempDir
        ]);
        $mpdf->WriteHTML($html);
        $pdfContent = $mpdf->Output('', 'S');
        $pdfBase64 = base64_encode($pdfContent);

        $ref = $data['guest']->reference ?? 'booking';
        $filename = 'guest_registration_'.$ref.'.pdf';

        return $this->downloadPdf($pdfBase64, $filename);
    }

    /**
     * Same form as HTML for browser preview (optional).
     */
    public function guestRegistrationFormHtml($leaseBookingId, $userId, $storeId)
    {
        $data = $this->buildGuestRegistrationFormData((int) $leaseBookingId, (int) $userId, (int) $storeId);
        if ($data === null) {
            return $this->sendResponse([
                'status' => 404,
                'message' => 'Lease booking not found',
            ], 'Lease booking not found', 404);
        }

        $data['pdf_mode'] = false;

        return response()->view('guestRegistrationForm', $data);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildGuestRegistrationFormData(int $leaseBookingId, int $userId, int $storeId): ?array
    {
        $guest = DB::table('lease_bookings as lb')
            ->join('customers as c', 'lb.customer_id', '=', 'c.id')
            ->join('lease_spaces as ls', 'lb.lease_space_id', '=', 'ls.id')
            ->join('lease_service_types as lst', 'ls.lease_service_type_id', '=', 'lst.id')
            ->where('lb.id', $leaseBookingId)
            ->select([
                'lb.id',
                'lb.reference',
                'lb.start_date',
                'lb.end_date',
                'lb.quantity',
                'lb.notes',
                'c.name as customer_name',
                'c.company as company_name',
                'c.phone',
                'c.email',
                'c.address',
                'ls.name as space_name',
                'lst.name as lease_type_name',
                'lst.category as lease_category',
            ])
            ->first();

        if (! $guest) {
            return null;
        }

        $printed_by = DB::table('users')->where('id', $userId)
            ->select(DB::raw('CONCAT(COALESCE(first_name, ""), " ", COALESCE(middle_name, ""), " ", COALESCE(last_name, "")) as printed_by'))
            ->first();

        $store_name = DB::table('service_centers')->where('id', $storeId)
            ->value('name');

        $subscriber = DB::table('service_centers as stores')
            ->join('subscribers', 'stores.subscriber_id', '=', 'subscribers.id')
            ->where('stores.id', $storeId)
            ->select('subscribers.name as subscriber_name')
            ->first();

        return array_merge(
            [
                'guest' => $guest,
                'printed_by' => $printed_by->printed_by ?? '',
                'store_name' => $store_name ?? '',
                'subscriber_name' => $subscriber->subscriber_name ?? 'KIMERE',
                'reportTitle' => 'Guest Registration Form',
            ],
            $this->resolveReportLogo()
        );
    }
    private static function leaseInvoiceLineDescriptionSql(): string
    {
        $beforeAt = "TRIM(SUBSTRING_INDEX(IFNULL(description, ''), '@', 1))";

        return "TRIM(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE({$beforeAt}, 'Accommodation', ''), 'accommodation', ''), 'ACCOMMODATION', ''), 'Accomodation', ''), 'accomodation', ''))";
    }
    private function resolveReportLogo(): array
    {
        $relativeCandidates = [
            'storage/images/logo.png',
            'storage/images/logo-bwm.png',
            'images/logo.png',
        ];

        foreach ($relativeCandidates as $rel) {
            $path = public_path($rel);
            if (! is_file($path) || ! is_readable($path)) {
                continue;
            }
            $real = realpath($path);
            if ($real === false) {
                continue;
            }
            $normalized = str_replace('\\', '/', $real);

            return [
                'logo_absolute_path' => $normalized,
                'logo_url' => asset($rel),
            ];
        }

        // Direct path under storage/app/public (works even if public/storage symlink is missing)
        $diskCandidates = [
            ['path' => storage_path('app/public/images/logo.png'), 'url' => asset('storage/images/logo.png')],
            ['path' => storage_path('app/public/images/logo-bwm.png'), 'url' => asset('storage/images/logo-bwm.png')],
        ];

        foreach ($diskCandidates as $c) {
            $path = $c['path'];
            if (! is_file($path) || ! is_readable($path)) {
                continue;
            }
            $real = realpath($path);
            if ($real === false) {
                continue;
            }
            $normalized = str_replace('\\', '/', $real);

            return [
                'logo_absolute_path' => $normalized,
                'logo_url' => $c['url'],
            ];
        }

        return [
            'logo_absolute_path' => null,
            'logo_url' => null,
        ];
    }
    private function embedReportLogoDataUri(array $data): array
    {
        $path = $data['logo_absolute_path'] ?? null;
        if (! is_string($path) || $path === '' || ! is_readable($path)) {
            return $data;
        }

        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return $data;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'image/png',
        };

        $data['logo_data_uri'] = 'data:'.$mime.';base64,'.base64_encode($raw);

        return $data;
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
                'nmb_account_name' => '',
                'nmb_account_number' => '',
                'nmb_bank_name' => '',
                'nmb_branch' => '',
                'crdb_account_name' => 'KIMERE RESORT',
                'crdb_account_number' => '0150413772200',
                'crdb_bank_name' => 'CRDB Bank PLC',
                'crdb_branch' => '',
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

    /**
     * List pending / partial accommodation invoices (vw_pending_accommodation_invoices).
     *
     * Query params (all optional): customer_id, company_id, date_from, date_to (filters order_date, inclusive).
     */
    public function pendingAccommodationInvoices(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'company_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'date_from' => ['sometimes', 'nullable', 'date'],
            'date_to' => ['sometimes', 'nullable', 'date'],
        ]);

        if (! empty($validated['date_from']) && ! empty($validated['date_to'])) {
            if (Carbon::parse($validated['date_from'])->gt(Carbon::parse($validated['date_to']))) {
                return $this->sendError('date_from must be on or before date_to.', [], 422);
            }
        }

        $query = DB::table('vw_pending_accommodation_invoices');

        if (! empty($validated['customer_id'])) {
            $query->where('customer_id', $validated['customer_id']);
        }
        if (! empty($validated['company_id'])) {
            $query->where('company_id', $validated['company_id']);
        }
        if (! empty($validated['date_from'])) {
            $query->whereDate('order_date', '>=', $validated['date_from']);
        }
        if (! empty($validated['date_to'])) {
            $query->whereDate('order_date', '<=', $validated['date_to']);
        }

        $rows = $query
            ->orderByDesc('order_date')
            ->orderByDesc('order_id')
            ->get();

        return $this->sendResponse($rows, 'Pending accommodation invoices retrieved.');
    }

    /**
     * Room occupancy report PDF.
     *
     * Query params:
     * - date=YYYY-MM-DD (single date), or
     * - from_date=YYYY-MM-DD&to_date=YYYY-MM-DD (range).
     */
    public function roomOccupancyPdf(Request $request): Response|JsonResponse
    {
        $validated = $request->validate([
            'date' => ['sometimes', 'nullable', 'date'],
            'from_date' => ['sometimes', 'nullable', 'date'],
            'to_date' => ['sometimes', 'nullable', 'date'],
            'booking_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'lease_space_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'store_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);

        $fromDate = $validated['date'] ?? ($validated['from_date'] ?? null);
        $toDate = $validated['date'] ?? ($validated['to_date'] ?? null);

        if ($fromDate && $toDate && Carbon::parse($fromDate)->gt(Carbon::parse($toDate))) {
            return $this->sendError('from_date must be on or before to_date.', [], 422);
        }

        // Keep report consistent with occupancy endpoint by auto-seeding defaults from room_status_updates.
        $this->syncRoomOccupancyFromStatusUpdates(
            $validated['booking_id'] ?? null,
            $validated['lease_space_id'] ?? null,
            $fromDate,
            $toDate
        );

        $query = DB::table('room_occupancies as ro')
            ->join('lease_spaces as ls', 'ro.lease_space_id', '=', 'ls.id')
            ->join('lease_bookings as lb', 'ro.booking_id', '=', 'lb.id')
            ->leftJoin('customers as c', 'lb.customer_id', '=', 'c.id')
            ->select(
                'ro.id',
                'ro.occupancy_date',
                'ls.name as room',
                DB::raw('COALESCE(c.name, "-") as customer'),
                'lb.reference as booking_reference',
                'lb.store_id',
                'ro.occupied_individuals'
            )
            ->orderBy('ro.occupancy_date', 'asc')
            ->orderBy('ls.name', 'asc');

        if (! empty($validated['booking_id'])) {
            $query->where('ro.booking_id', $validated['booking_id']);
        }

        if (! empty($validated['lease_space_id'])) {
            $query->where('ro.lease_space_id', $validated['lease_space_id']);
        }

        if (! empty($validated['store_id'])) {
            $query->where('lb.store_id', $validated['store_id']);
        }

        if ($fromDate) {
            $query->whereDate('ro.occupancy_date', '>=', $fromDate);
        }

        if ($toDate) {
            $query->whereDate('ro.occupancy_date', '<=', $toDate);
        }

        $rows = $query->get()->values()->map(function ($row, $index) {
            $row->sn = $index + 1;
            $row->display_date = Carbon::parse($row->occupancy_date)->format('d/m/Y');

            return $row;
        });

        $storeId = $validated['store_id'] ?? data_get($rows->first(), 'store_id');
        $storeName = null;
        $subscriberName = 'BWAMI DUBAI HOTEL';
        $subscriberTin = null;
        $subscriberVrn = null;

        if ($storeId) {
            $store = DB::table('service_centers as stores')
                ->join('subscribers', 'stores.subscriber_id', '=', 'subscribers.id')
                ->where('stores.id', $storeId)
                ->select([
                    'stores.name as store_name',
                    'subscribers.name as subscriber_name',
                    'subscribers.tin as subscriber_tin',
                    'subscribers.vrn as subscriber_vrn',
                ])
                ->first();

            if ($store) {
                $storeName = $store->store_name;
                $subscriberName = $store->subscriber_name ?: $subscriberName;
                $subscriberTin = TaxDisplayFormat::tin($store->subscriber_tin ?? null);
                $subscriberVrn = TaxDisplayFormat::vrn($store->subscriber_vrn ?? null);
            }
        }

        $dateLabel = $fromDate && $toDate
            ? ($fromDate === $toDate
                ? Carbon::parse($fromDate)->format('d/m/Y')
                : Carbon::parse($fromDate)->format('d/m/Y').' - '.Carbon::parse($toDate)->format('d/m/Y'))
            : 'All Dates';

        $data = [
            'reportTitle' => 'Room Occupancy Report',
            'subscriber_name' => $subscriberName,
            'store_name' => $storeName,
            'subscriber_tin' => $subscriberTin,
            'subscriber_vrn' => $subscriberVrn,
            'reportDateLabel' => $dateLabel,
            'generatedAt' => now()->format('d/m/Y H:i:s'),
            'rows' => $rows,
        ];
        $data = array_merge($data, $this->resolveReportLogo());
        $data['pdf_mode'] = true;
        $data = $this->embedReportLogoDataUri($data);

        $html = View::make('roomOccupancyReport', $data)->render();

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
        $mpdf->WriteHTML($html);

        $pdfContent = $mpdf->Output('', 'S');
        $pdfBase64 = base64_encode($pdfContent);

        $filenameSuffix = $fromDate && $toDate
            ? ($fromDate === $toDate
                ? Carbon::parse($fromDate)->format('Ymd')
                : Carbon::parse($fromDate)->format('Ymd').'_to_'.Carbon::parse($toDate)->format('Ymd'))
            : 'all_dates';

        return $this->downloadPdf($pdfBase64, 'room_occupancy_'.$filenameSuffix.'.pdf');
    }

    private function syncRoomOccupancyFromStatusUpdates(
        ?int $bookingId = null,
        ?int $leaseSpaceId = null,
        ?string $fromDate = null,
        ?string $toDate = null
    ): int {
        $source = DB::table('room_status_updates as rsu')
            ->selectRaw(
                'DISTINCT rsu.lease_booking_id as booking_id,
                rsu.lease_space_id,
                DATE(rsu.status_date) as occupancy_date,
                1 as occupied_individuals,
                NULL as created_by,
                NULL as updated_by,
                NOW() as created_at,
                NOW() as updated_at'
            )
            ->where('rsu.status', 'occupied')
            ->whereNotNull('rsu.lease_booking_id')
            ->whereNotNull('rsu.lease_space_id');

        if ($bookingId) {
            $source->where('rsu.lease_booking_id', $bookingId);
        }

        if ($leaseSpaceId) {
            $source->where('rsu.lease_space_id', $leaseSpaceId);
        }

        if ($fromDate) {
            $source->whereDate('rsu.status_date', '>=', $fromDate);
        }

        if ($toDate) {
            $source->whereDate('rsu.status_date', '<=', $toDate);
        }

        $source->whereNotExists(function ($query) {
            $query->select(DB::raw(1))
                ->from('room_occupancies as ro')
                ->whereColumn('ro.booking_id', 'rsu.lease_booking_id')
                ->whereColumn('ro.lease_space_id', 'rsu.lease_space_id')
                ->whereRaw('ro.occupancy_date = DATE(rsu.status_date)');
        });

        return DB::table('room_occupancies')->insertUsing([
            'booking_id',
            'lease_space_id',
            'occupancy_date',
            'occupied_individuals',
            'created_by',
            'updated_by',
            'created_at',
            'updated_at',
        ], $source);
    }
}

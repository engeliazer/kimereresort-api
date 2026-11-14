<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $reportTitle }}</title>
    <style>
        body {
            font-family: DejaVu Serif, Georgia, serif;
            font-size: 10pt;
            color: #1a4a6e;
            margin: 0;
            padding: 0;
        }
        .accent { color: #365e7d; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .header-table td { vertical-align: top; }
        /* mPDF often ignores this for <img>; keep in sync with width/height on the tag */
        .logo {
            width: 156px;
            height: 108px;
            border-radius: 50%;
            object-fit: contain;
        }
        .hotel-name {
            font-size: 18pt;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .contact-block {
            font-size: 8.5pt;
            line-height: 1.35;
            margin-top: 4px;
        }
        .form-title {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 10px 0 12px;
            letter-spacing: 1.5px;
        }
        .line-field {
            border-bottom: 1px solid #365e7d;
            min-height: 16px;
            padding: 2px 4px 0;
            font-size: 9.5pt;
            color: #222;
        }
        .label { font-size: 9pt; font-weight: bold; padding-top: 4px; }
        .grid { width: 100%; border-collapse: collapse; }
        .grid td { padding: 2px 6px 2px 0; vertical-align: bottom; }
        .serial-row { font-size: 9pt; text-align: right; margin-bottom: 6px; }
        .box {
            display: inline-block;
            width: 28px;
            height: 18px;
            border: 1px solid #365e7d;
            vertical-align: middle;
            margin-left: 6px;
        }
        /* Wider box for handwritten values (mPDF ignores tiny .box width for empty cells) */
        .box-handwrite {
            display: inline-block;
            min-width: 52pt;
            min-height: 14pt;
            line-height: 14pt;
            border: 1px solid #365e7d;
            vertical-align: middle;
            margin-left: 6px;
            padding: 2pt 12pt;
            text-align: center;
        }
        .check-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 4pt;
            font-size: 8.5pt;
            margin-top: 8px;
        }
        .check-table th { text-align: left; padding: 4px 0; border-bottom: 1px solid #ccc; }
        .check-table td { vertical-align: middle; }
        /* Nested fixed-size box: mPDF stretches single cells to row height; inner table stays square */
        .check-wrap { width: 10pt; padding: 0 5pt 0 0; vertical-align: middle; }
        .check-inner { border-collapse: collapse; margin: 0; padding: 0; }
        .check-inner td {
            width: 7pt;
            height: 7pt;
            line-height: 7pt;
            font-size: 1pt;
            border: 0.5pt solid #365e7d;
            padding: 0;
            vertical-align: middle;
        }
        .check-label-cell { padding: 0 6pt 0 0; vertical-align: middle; font-size: 8.5pt; }
        .notice { font-size: 8.5pt; font-weight: bold; margin: 10px 0 6px; }
        .legal { font-size: 7.5pt; line-height: 1.4; text-align: justify; color: #333; }
        .sig-table { width: 100%; border-collapse: collapse; margin-top: 14px; font-size: 9pt; }
        .sig-table td { padding: 8px 4px 2px 0; vertical-align: bottom; }
        .sig-line { border-bottom: 1px solid #365e7d; min-height: 20px; }
        hr { border: none; border-top: 1px solid #ddd; margin: 8px 0; }
        @if(!empty($pdf_mode))
        @php
            $wmCss = null;
            if (! empty($logo_data_uri) && ! str_starts_with($logo_data_uri, 'data:image/webp')) {
                $wmCss = $logo_data_uri;
            } elseif (! empty($logo_absolute_path) && is_string($logo_absolute_path) && is_readable($logo_absolute_path)) {
                $r = realpath($logo_absolute_path);
                $wmCss = $r !== false ? str_replace('\\', '/', $r) : null;
            }
        @endphp
        @if(!empty($wmCss))
        /* Same as lease invoice: mPDF <style> rewrites data PNG/JPEG/GIF URIs to a temp file; WebP uses disk path */
        body {
            background-image: url({!! str_starts_with($wmCss, 'data:') ? $wmCss : json_encode($wmCss) !!});
            background-repeat: no-repeat;
            background-position: center center;
            background-image-opacity: 0.22;
            background-image-resize: 3;
        }
        @endif
        @endif
    </style>
</head>
<body>

<table class="header-table">
    <tr>
        <td style="width: 172px;">
            @if(!empty($pdf_mode) && !empty($logo_data_uri))
                {{-- mPDF scales images from WIDTH/HEIGHT attrs / inline style, not only CSS class --}}
                <img class="logo" src="{{ $logo_data_uri }}" width="156px" height="108px" style="width:156px;height:108px;" alt="Logo">
            @elseif(!empty($pdf_mode) && !empty($logo_absolute_path))
                <img class="logo" src="{{ $logo_absolute_path }}" width="156px" height="108px" style="width:156px;height:108px;" alt="Logo">
            @elseif(empty($pdf_mode) && !empty($logo_url))
                <img class="logo" src="{{ $logo_url }}" width="110px" height="110px" style="width:110px;height:110px;" alt="Logo">
            @else
                <img class="logo" src="{{ asset('storage/images/kimere.png') }}" width="150px" height="150px" style="width:110px;height:110px;" alt="Logo">
            @endif
        </td>
        <td>
            <div class="hotel-name accent">{{ $subscriber_name }}</div>
            <div class="contact-block accent">
                MINGOI - BAGAMOYO, TANZANIA<br>
                Mob: +225 678 128 896<br>
                Email: kimereresort2@gmail.com &nbsp;|&nbsp; Website: www.kimereresort.co.tz
            </div>
        </td>
    </tr>
</table>

<hr>

<div class="serial-row">
    FORM SERIAL NO. <span class="line-field" style="display:inline-block; min-width:140px; text-align:left;">{{ $guest->reference }}</span>
</div>

<div class="form-title accent">{{ $reportTitle }}</div>

<table class="grid">
    <tr>
        <td class="label" style="width: 28%;">Client Names</td>
        <td colspan="3" class="line-field">{{ $guest->customer_name }}</td>
    </tr>
    <tr>
        <td class="label">Company Name</td>
        <td colspan="3" class="line-field">{{ $guest->company_name }}</td>
    </tr>
    <tr>
        <td class="label">Accompanied by</td>
        <td class="line-field" colspan="2"></td>
        <td style="width: 35%; text-align: right;">
            <span class="label">Number of pax</span>
            <span class="box-handwrite">_____</span>
        </td>
    </tr>
    <tr>
        <td class="label">Nationality</td>
        <td colspan="2" class="line-field"></td>
        <td style="text-align: right;">
            <span class="label">ROOM NO.</span>
            <span class="box" style="min-width: 80px; width: auto; padding: 0 6px;">{{ $guest->space_name }}</span>
        </td>
    </tr>
    <tr>
        <td class="label">Arrival Date</td>
        <td class="line-field">{{ $guest->start_date ? \Carbon\Carbon::parse($guest->start_date)->format('d M Y') : '' }}</td>
        <td class="label" style="width: 12%;">Departure Date</td>
        <td class="line-field">{{ $guest->end_date ? \Carbon\Carbon::parse($guest->end_date)->format('d M Y') : '' }}</td>
    </tr>
    <tr>
        <td class="label">Passport No</td>
        <td class="line-field"></td>
        <td class="label">Occupation</td>
        <td class="line-field"></td>
    </tr>
    <tr>
        <td class="label">National ID No</td>
        <td class="line-field"></td>
        <td class="label">Room Type</td>
        <td class="line-field">{{ $guest->lease_type_name }} @if($guest->lease_category) ({{ $guest->lease_category }}) @endif</td>
    </tr>
    <tr>
        <td class="label">Driving License</td>
        <td class="line-field"></td>
        <td class="label">Mobile No</td>
        <td class="line-field">{{ $guest->phone }}</td>
    </tr>
    <tr>
        <td class="label">Place of Birth</td>
        <td class="line-field"></td>
        <td class="label">Email Address</td>
        <td class="line-field">{{ $guest->email }}</td>
    </tr>
</table>

<table class="check-table" style="margin-top: 10px;">
    <tr><th colspan="4" class="accent">Model of payments</th></tr>
    <tr>
        <td class="check-wrap"><table class="check-inner" cellpadding="0" cellspacing="0"><tr><td>&nbsp;</td></tr></table></td>
        <td class="check-label-cell">Cash</td>
        <td class="check-wrap"><table class="check-inner" cellpadding="0" cellspacing="0"><tr><td>&nbsp;</td></tr></table></td>
        <td class="check-label-cell">Card</td>
    </tr>
    <tr>
        <td class="check-wrap"><table class="check-inner" cellpadding="0" cellspacing="0"><tr><td>&nbsp;</td></tr></table></td>
        <td class="check-label-cell">Check</td>
        <td class="check-wrap"><table class="check-inner" cellpadding="0" cellspacing="0"><tr><td>&nbsp;</td></tr></table></td>
        <td class="check-label-cell">Company</td>
    </tr>
    <tr>
        <td class="check-wrap"><table class="check-inner" cellpadding="0" cellspacing="0"><tr><td>&nbsp;</td></tr></table></td>
        <td class="check-label-cell" colspan="3">Lipa kwa Simu</td>
    </tr>
</table>

<table class="check-table" style="margin-top: 12px;">
    <tr><th colspan="4" class="accent">How did you know us (BDH)</th></tr>
    <tr>
        <td class="check-wrap"><table class="check-inner" cellpadding="0" cellspacing="0"><tr><td>&nbsp;</td></tr></table></td>
        <td class="check-label-cell">1. Social media</td>
        <td class="check-wrap"><table class="check-inner" cellpadding="0" cellspacing="0"><tr><td>&nbsp;</td></tr></table></td>
        <td class="check-label-cell">2. Referral</td>
    </tr>
    <tr>
        <td class="check-wrap"><table class="check-inner" cellpadding="0" cellspacing="0"><tr><td>&nbsp;</td></tr></table></td>
        <td class="check-label-cell">3. Work in</td>
        <td class="check-wrap"><table class="check-inner" cellpadding="0" cellspacing="0"><tr><td>&nbsp;</td></tr></table></td>
        <td class="check-label-cell">4. Online travel agents</td>
    </tr>
    <tr>
        <td class="check-wrap"><table class="check-inner" cellpadding="0" cellspacing="0"><tr><td>&nbsp;</td></tr></table></td>
        <td class="check-label-cell">5. Company</td>
        <td class="check-wrap"><table class="check-inner" cellpadding="0" cellspacing="0"><tr><td>&nbsp;</td></tr></table></td>
        <td class="check-label-cell">6. Others</td>
    </tr>
</table>

<div class="label" style="margin-top: 10px;">GUEST PROPERTIES</div>
<table class="grid" style="margin-top: 4px;">
    <tr>
        <td style="width: 4%;">1.</td>
        <td class="line-field" style="width: 56%;"></td>
        <td class="label" style="width: 8%; text-align:right;">Sign</td>
        <td class="line-field"></td>
    </tr>
    <tr>
        <td>2.</td>
        <td class="line-field"></td>
        <td class="label" style="text-align:right;">Sign</td>
        <td class="line-field"></td>
    </tr>
</table>

<div class="label" style="margin-top: 8px;">Comments</div>
<div class="line-field" style="margin-top: 2px;">{{ $guest->notes }}</div>
<div class="line-field" style="margin-top: 6px;">&nbsp;</div>
<div class="line-field" style="margin-top: 6px;">&nbsp;</div>

<p class="notice">N/B <strong>(LATE CHECKOUT WILL BE CHARGED EXTRA)</strong></p>

<p class="legal">
    I undersigned do by signing confirm that I have read and understood the conditions of residence on the reverse hereof and I personally
    (and irrespective of the capacity in which I so sign) agree to be bound by such conditions. I personally hold myself responsible for the
    payment of all costs relating to my accommodation at the hotel including (though not restricted to) room charges, telephone charges, the
    cost of all goods supplied to me or ordered by me should they not be paid when they fall due.
</p>

<table class="sig-table">
    <tr>
        <td style="width: 33%;"><div class="label">Guest signature</div><div class="sig-line"></div></td>
        <td style="width: 33%;"><div class="label">Receptionist name</div><div class="sig-line">{{ $printed_by }}</div></td>
        <td style="width: 33%;"><div class="label">Signature</div><div class="sig-line"></div></td>
    </tr>
</table>

</body>
</html>

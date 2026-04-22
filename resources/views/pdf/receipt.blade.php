<!DOCTYPE html>
<html>
<head>
    <title>Fee Receipt - {{ $receipt->receipt_no }}</title>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; color: #1a202c; line-height: 1.5; margin: 0; padding: 0; }
        .container { padding: 40px; }
        .header { display: table; width: 100%; border-bottom: 2px solid #e2e8f0; padding-bottom: 20px; margin-bottom: 30px; }
        .header-left { display: table-cell; vertical-align: middle; }
        .header-right { display: table-cell; text-align: right; vertical-align: middle; }
        .brand { font-size: 24px; font-weight: 800; text-transform: uppercase; letter-spacing: -1px; }
        .receipt-label { font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 2px; color: #4a5568; margin-top: 10px; }
        
        .info-grid { display: table; width: 100%; margin-bottom: 40px; }
        .info-col { display: table-cell; width: 50%; vertical-align: top; }
        .label { font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #a0aec0; margin-bottom: 4px; }
        .value { font-size: 14px; font-weight: bold; color: #2d3748; }
        
        .details-table { width: 100%; border-collapse: collapse; margin-bottom: 40px; }
        .details-table th { background: #f7fafc; padding: 12px 15px; text-align: left; font-size: 10px; font-weight: bold; text-transform: uppercase; color: #4a5568; border-bottom: 1px solid #edf2f7; }
        .details-table td { padding: 15px; border-bottom: 1px solid #edf2f7; vertical-align: middle; }
        
        .amount-summary { text-align: right; padding: 20px; background: #ebf8ff; border-radius: 8px; border: 1px solid #bee3f8; }
        .total-label { font-size: 12px; font-weight: bold; color: #2b6cb0; margin-bottom: 5px; }
        .total-value { font-size: 28px; font-weight: 900; color: #2c5282; font-family: monospace; }
        
        .footer { position: fixed; bottom: 40px; left: 40px; right: 40px; font-size: 10px; color: #a0aec0; text-align: center; border-top: 1px solid #edf2f7; padding-top: 20px; }
        .barcode { font-family: 'Libre Barcode 128', cursive; font-size: 32px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-left">
                <div class="brand">Exam Management System</div>
                <div class="receipt-label">OFFICIAL FEE RECEIPT</div>
            </div>
            <div class="header-right">
                <div class="label">Date of Payment</div>
                <div class="value">{{ \Carbon\Carbon::parse($receipt->payment_date)->format('d F, Y (h:i A)') }}</div>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-col">
                <div class="label">Student Details</div>
                <div class="value">{{ $student->first_name }} {{ $student->last_name }}</div>
                <div class="value" style="font-weight: normal; font-size: 12px;">Email: {{ $student->email }}</div>
            </div>
            <div class="info-col" style="text-align: right;">
                <div class="label">Receipt Number</div>
                <div class="value">#{{ $receipt->receipt_no }}</div>
                <div class="label" style="margin-top: 10px;">Transaction ID</div>
                <div class="value" style="font-family: monospace; font-size: 12px;">{{ $receipt->transaction_reference }}</div>
            </div>
        </div>

        <table class="details-table">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Course / Semester Description</th>
                    <th style="text-align: right;">Financial Year</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="value" style="font-size: 12px; color: #3182ce;">{{ $type }}</td>
                    <td>
                        <div class="value" style="font-size: 12px;">{{ $course->name }}</div>
                        <div class="label" style="margin-top: 4px;">{{ $detail }}</div>
                    </td>
                    <td style="text-align: right;">
                        <div class="value" style="font-size: 12px;">{{ $receipt->financial_year }}</div>
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="amount-summary">
            <div class="total-label">SUCCESSFULLY PAID (INR)</div>
            <div class="total-value">₹ {{ number_format($receipt->amount_paid, 2) }}</div>
            <div class="label" style="margin-top: 10px; color: #2c5282;">Mode: {{ $receipt->payment_mode }}</div>
        </div>

        <div style="margin-top: 60px;">
            <div style="display: table; width: 100%;">
                <div style="display: table-cell;">
                    <div style="width: 150px; height: 150px; background: #f7fafc; border: 1px solid #edf2f7; display: flex; items-center; justify-center; text-align: center; line-height: 150px; color: #a0aec0;">
                        [QR-VERIFIED]
                    </div>
                </div>
                <div style="display: table-cell; text-align: right; vertical-align: bottom;">
                    <div style="width: 200px; border-bottom: 1px solid #1a202c; display: inline-block;"></div>
                    <div class="label" style="margin-top: 10px;">Electronic Signature</div>
                    <div class="label" style="font-size: 8px;">EMS-SERVER-SIGN: {{ md5($receipt->id) }}</div>
                </div>
            </div>
        </div>

        <div class="footer">
            This is a computer-generated fee receipt and does not require a physical signature. Any alteration in this document makes it invalid. For verification, please scan the QR code or contact the administration desk.
        </div>
    </div>
</body>
</html>

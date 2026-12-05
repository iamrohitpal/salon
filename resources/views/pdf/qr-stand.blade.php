<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>QR Stand - {{ $salon->name_en }}</title>
    <style>
        @page { margin: 0; }
        body { font-family: 'DejaVu Sans', sans-serif; background: #FCF9F4; color: #1C1C19; margin: 0; padding: {{ $paper === 'a4' ? '48px' : '28px' }}; text-align: center; }
        .frame { border: 2px solid #B8924A; border-radius: 20px; background: #FFFFFF; padding: {{ $paper === 'a4' ? '44px 36px' : '28px 20px' }}; }
        .brand { font-size: 12px; letter-spacing: 3px; text-transform: uppercase; color: #795916; font-weight: bold; margin-bottom: 10px; }
        .salon-name { font-size: {{ $paper === 'a4' ? '30px' : '22px' }}; font-weight: bold; color: #000000; margin: 4px 0; }
        .salon-area { font-size: 13px; color: #4D4540; margin-bottom: 20px; }
        .qr-box { display: inline-block; padding: 16px; border: 1px solid #D0C4BE; border-radius: 16px; background: #FCF9F4; margin-bottom: 20px; }
        .qr-box img { width: {{ $paper === 'a4' ? '260px' : '190px' }}; height: {{ $paper === 'a4' ? '260px' : '190px' }}; }
        .cta-en { font-size: {{ $paper === 'a4' ? '18px' : '15px' }}; font-weight: bold; color: #000; margin-bottom: 6px; }
        .cta-hi { font-size: {{ $paper === 'a4' ? '16px' : '14px' }}; color: #795916; margin-bottom: 16px; }
        .code-pill { display: inline-block; padding: 6px 16px; background: #1E1B19; color: #FCF9F4; border-radius: 999px; font-size: 11px; letter-spacing: 1px; }
        .footer { margin-top: 18px; font-size: 11px; color: #7E7570; }
    </style>
</head>
<body>
    <div class="frame">
        <div class="brand">SALONHUB · VERIFIED STUDIO</div>
        <div class="salon-name">{{ $salon->name_en }}</div>
        <div class="salon-area">{{ $salon->area }}, {{ $salon->city }}</div>

        <div class="qr-box">
            <img src="{{ $qrSvgDataUri }}" alt="Salon QR Code">
        </div>

        <div class="cta-en">Scan to Book Your Appointment</div>
        <div class="cta-hi">अपॉइंटमेंट बुक करने के लिए स्कैन करें</div>

        <div class="code-pill">{{ $qr->qr_code_code }}</div>

        <div class="footer">
            Instant Services · Live Stylist Slots · Zero App Download
        </div>
    </div>
</body>
</html>

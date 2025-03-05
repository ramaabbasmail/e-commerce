<!DOCTYPE html>
<html>

<head>
    <title>OTP Code</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }

        .email-container {
            max-width: 600px;
            margin: 20px auto;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .header {
            background-color: #007bff;
            color: #ffffff;
            text-align: center;
            padding: 20px;
            font-size: 24px;
        }

        .content {
            padding: 20px;
            color: #333333;
            line-height: 1.6;
        }

        .otp-code {
            font-size: 32px;
            color: #007bff;
            text-align: center;
            margin: 20px 0;
            font-weight: bold;
        }

        .footer {
            background-color: #f4f4f4;
            text-align: center;
            padding: 10px;
            font-size: 14px;
            color: #888888;
        }

        .footer a {
            color: #007bff;
            text-decoration: none;
        }
    </style>
</head>

<body>
    <div class="email-container">
        <!-- Header -->
        <div class="header">
            Secure Your Account
        </div>

        <!-- Content -->
        <div class="content">
            <p>Dear {{ $userName }},</p>
            <p>We have received a request to verify your identity or log into your account. To proceed, please use the
                One-Time Password (OTP) provided below:</p>
            <div class="otp-code">
                {{ $otp }}
            </div>
            <p>Please note that this OTP is valid for the next <strong>1 hour</strong>. Do not share this code with
                anyone for security reasons.</p>
            <p>If you did not request this OTP, you can safely ignore this email or contact our support team for
                assistance.</p>
            <p>Thank you for trusting us to keep your account secure.</p>
        </div>

        <!-- Footer -->
        <div class="footer">
            Need help? Visit our <a href="{{ $supportUrl ?? '#' }}">Support Center</a> or contact us at <a
                href="mailto:{{ $supportEmail ?? 'info@innovacraft.nl' }}">{{ $supportEmail ?? 'info@innovacraft.nl' }}</a>.
        </div>
    </div>
</body>

</html>

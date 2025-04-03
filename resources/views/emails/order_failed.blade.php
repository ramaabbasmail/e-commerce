<div
    style="font-family: Arial, sans-serif; background-color: #fff3f3; padding: 30px; border-radius: 10px; max-width: 600px; margin: auto;">
    <h2 style="color: #dc3545; text-align: center;">
        {{ $type === 'refunded' ? '💸 Order Refunded' : '⚠️ Payment Failed' }}
    </h2>

    <p style="font-size: 16px;">Dear {{ $order->user->name ?? 'Customer' }},</p>

    <p style="font-size: 16px;">
        We regret to inform you that your order <strong>#{{ $order->id }}</strong>
        {{ $type === 'refunded' ? 'has been refunded successfully' : 'could not be completed due to a payment failure' }}.
    </p>

    <p style="font-size: 16px;">
        If you think this is a mistake, please contact our support team.
    </p>

    <div style="margin-top: 30px; text-align: center;">
        <a href="{{ url('/') }}"
            style="padding: 12px 24px; background-color: #dc3545; color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold;">Contact
            Support</a>
    </div>

    <p style="font-size: 14px; color: #666; margin-top: 40px; text-align: center;">
        We're here to help you anytime.<br>
        <em>The Amigous Home Team</em>
    </p>
</div>

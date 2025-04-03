<div
    style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #f9f9f9; padding: 30px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
    <h2 style="color: #333; text-align: center; margin-bottom: 20px;">🎉 Order Status Update</h2>

    <p style="font-size: 16px; color: #555; line-height: 1.6;">
        Hello <strong>{{ $order->user->name ?? 'Customer' }}</strong>,
    </p>

    <p style="font-size: 16px; color: #555; line-height: 1.6;">
        Your order <strong>#{{ $order->id }}</strong> status has been updated to:
        <span style="color: #007BFF; font-weight: bold;">{{ ucfirst($status) }}</span>.
    </p>

    @if ($status === 'shipped' && $shippedAtSlot)
        <p style="font-size: 16px; color: #555; line-height: 1.6;">
            Your order is scheduled for shipping between:
            <span style="font-weight: bold; color: #28a745;">{{ $shippedAtSlot }}</span>.
        </p>
    @endif

    <div style="margin: 30px 0; text-align: center;">
        <a href="{{ url('/') }}"
            style="padding: 12px 24px; background-color: #007BFF; color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold;">Visit
            Our Store</a>
    </div>

    <p style="font-size: 14px; color: #888; text-align: center;">
        Thank you for shopping with us!<br>
        <em>The Amigous Home Team</em>
    </p>
</div>

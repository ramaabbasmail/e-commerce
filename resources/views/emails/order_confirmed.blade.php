<div
    style="font-family: Arial, sans-serif; background-color: #f9f9f9; padding: 30px; border-radius: 10px; max-width: 600px; margin: auto;">
    <h2 style="color: #28a745; text-align: center;">🎉 Order Confirmed</h2>

    <p style="font-size: 16px;">Dear {{ $order->user->name ?? 'Customer' }},</p>

    <p style="font-size: 16px;">
        Your order <strong>#{{ $order->id }}</strong> has been successfully placed and is now being processed.
    </p>

    <p style="font-size: 16px;">
        We’ll notify you once it’s shipped.
    </p>

    {{-- <div style="margin-top: 30px; text-align: center;">
        <a href="{{ url('/') }}"
            style="padding: 12px 24px; background-color: #007BFF; color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold;">View
            Your Orders</a>
    </div> --}}

    <p style="font-size: 14px; color: #666; margin-top: 40px; text-align: center;">
        Thank you for shopping with us!<br>
        <em>The Amigous Home Team</em>
    </p>
</div>

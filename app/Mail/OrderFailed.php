<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderFailed extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $type;

    public function __construct($order, $type)
    {
        $this->order = $order;
        $this->type = $type;
    }

    public function build()
    {
        $subject = $this->type === 'refunded'
            ? '💸 Your Order has been Refunded'
            : '⚠️ Your Order Payment Failed';

        return $this->subject($subject)
            ->view('emails.order_failed')
            ->with([
                'order' => $this->order,
                'type' => $this->type,
            ]);
    }
}

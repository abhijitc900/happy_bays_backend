<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WorkOrder extends Mailable
{
    use Queueable, SerializesModels;
    public $customerName;
    public $serviceName;
    public $workOrderDate;
    public $workOrderNumber;
    public $workOrderLink;

    public function __construct($customerName,
        $serviceName,
        $workOrderDate,
        $workOrderNumber,
        $workOrderLink) {
            $this->customerName = $customerName;
            $this->serviceName = $serviceName;
            $this->workOrderDate = $workOrderDate;
            $this->workOrderNumber = $workOrderNumber;
            $this->workOrderLink = $workOrderLink;
        }

    public function build()
    {
        return $this
            ->subject('Work Order Review and Signature Required - '.config('app.name'))
            ->replyTo(config('mail.from.address'), config('mail.from.name'))
            ->view('emails.work_order');
    }
}

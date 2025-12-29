<?php
// Notification: php artisan make:notification CsvConversionFailed

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use App\Models\ConversionHistory;

class CsvConversionFailed extends Notification
{
    use Queueable;

    public $conversion;

    public function __construct(ConversionHistory $conversion)
    {
        $this->conversion = $conversion;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toArray($notifiable)
    {
        return [
            'title' => 'CSV Conversion Failed',
            'message' => "Your CSV conversion (ID: {$this->conversion->id}) failed. Error: {$this->conversion->error_message}",
            'type' => 'error',
        ];
    }
}

<?php
// Notification: php artisan make:notification CsvConversionCompleted

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use App\Models\ConversionHistory;

class CsvConversionCompleted extends Notification
{
    use Queueable;

    public $conversion;

    public function __construct(ConversionHistory $conversion)
    {
        $this->conversion = $conversion;
    }

    public function via($notifiable)
    {
        return ['database']; // Or add 'mail' if needed
    }

    public function toArray($notifiable)
    {
        return [
            'title' => 'CSV Conversion Completed',
            'message' => "Your CSV conversion (ID: {$this->conversion->id}) with {$this->conversion->valid_rows} valid rows is ready for download.",
            'action' => route('admin.csv-converter.download', $this->conversion->id),
            'type' => 'success',
        ];
    }
}

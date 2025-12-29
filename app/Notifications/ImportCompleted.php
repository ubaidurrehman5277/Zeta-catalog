<?php
// New File: app/Notifications/ImportCompleted.php
// Generated via: php artisan make:notification ImportCompleted
// This notification handles both success and error cases via data.
namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\DatabaseMessage;

class ImportCompleted extends Notification implements ShouldQueue
{
    use Queueable;

    private $data;

    /**
     * Create a new notification instance.
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database']; // Use database for unread count in header
    }

    /**
     * Get the database representation of the notification.
     */
    public function toDatabase(object $notifiable): DatabaseMessage
    {
        $title = $this->data['success'] ? 'Import Completed Successfully' : 'Import Completed with Errors';
        $message = $this->data['success']
            ? "Your CSV import ({$this->data['filename']}) for region ID {$this->data['region_id']} has finished."
            : "Your CSV import ({$this->data['filename']}) for region ID {$this->data['region_id']} completed but encountered issues.";

        $body = $message . "\n\nStats:\n- Created: {$this->data['created']}\n- Updated: {$this->data['updated']}\n- Skipped: {$this->data['skipped']}";

        if (!$this->data['success'] && !empty($this->data['errors'])) {
            $body .= "\n\nErrors:\n" . implode("\n", array_map(fn($e) => "- $e", $this->data['errors']));
        }

        $body .= "\n\nView details: " . route('admin.import-export.history.show', $this->data['history_id']);

        return new DatabaseMessage([
            'title' => $title,
            'body' => $body,
            'data' => $this->data, // For custom actions, e.g., link to history
            'url' => route('admin.import-export.history.show', $this->data['history_id']),
            'icon' => $this->data['success'] ? 'success' : 'error',
        ]);
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->line('Thank you for using our application!')
                    ->line('Notification Message Description.')
                    ->action('Notification Action', url('/'))
                    ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}

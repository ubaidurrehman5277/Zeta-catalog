<?php

namespace App\Services\Import;

use App\Models\ImportHistory;
use App\Models\User;
use App\Models\Region;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Mail;
use App\Notifications\ImportCompleted;
use App\Mail\ImportCompletionAlert;
use Illuminate\Support\Facades\Log;

/**
 * Manages import history records and notifications
 */
class ImportHistoryService
{
    /**
     * Create new import history record
     */
    public function createHistory(array $data): ImportHistory
    {
        return ImportHistory::create($data);
    }

    /**
     * Update history status
     */
    public function updateStatus(int $historyId, int $status, array $stats = [], array $errors = []): void
    {
        $history = ImportHistory::findOrFail($historyId);

        $history->update([
            'status' => $status,
            'success_log' => !empty($stats) ? $stats : null,
            'error_log' => !empty($errors) ? array_slice($errors, 0, 50) : null
        ]);
    }

    /**
     * Mark history as in progress
     */
    public function markInProgress(int $historyId): void
    {
        ImportHistory::where('id', $historyId)->update(['status' => 3]);
    }

    /**
     * Mark history as completed
     */
    public function markCompleted(int $historyId, array $stats, array $errors = []): void
    {
        $status = empty($errors) ? 1 : 2; // 1 = Success, 2 = Error
        $this->updateStatus($historyId, $status, $stats, $errors);
    }

    /**
     * Mark history as failed
     */
    public function markFailed(int $historyId, string $error): void
    {
        $this->updateStatus($historyId, 2, [], [$error]);
    }

    /**
     * Send completion notification to user
     */
    public function sendUserNotification(int $historyId, bool $success, array $stats, array $errors = []): void
    {
        try {
            $history = ImportHistory::find($historyId);
            if (!$history) {
                return;
            }

            $user = User::find($history->user_id);
            if (!$user) {
                return;
            }

            $notificationData = [
                'history_id' => $history->id,
                'filename' => $history->filename,
                'region_id' => $history->region_id,
                'created' => $stats['created'] ?? 0,
                'updated' => $stats['updated'] ?? 0,
                'skipped' => $stats['skipped'] ?? 0,
                'success' => $success,
                'errors' => array_slice($errors, 0, 10),
            ];

            Notification::send($user, new ImportCompleted($notificationData));

        } catch (\Exception $e) {
            Log::error('Failed to send user notification', [
                'history_id' => $historyId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send email alert to region contacts
     */
    public function sendRegionEmail(int $historyId, bool $success, array $stats, array $errors = []): void
    {
        try {
            $history = ImportHistory::find($historyId);
            if (!$history) {
                return;
            }

            $region = Region::find($history->region_id);
            if (!$region || !$region->status) {
                return;
            }

            $emailTo = $region->email_to;
            $ccEmails = array_filter(array_map('trim', explode(',', $region->cc ?? '')));

            if (empty($emailTo) && empty($ccEmails)) {
                return;
            }

            $emailData = [
                'history_id' => $history->id,
                'filename' => $history->filename,
                'region_id' => $history->region_id,
                'region_name' => $region->name,
                'created' => $stats['created'] ?? 0,
                'updated' => $stats['updated'] ?? 0,
                'skipped' => $stats['skipped'] ?? 0,
                'success' => $success,
                'errors' => array_slice($errors, 0, 10),
                'history_url' => route('admin.import-export.history.show', $history->id),
            ];

            Mail::to($emailTo)
                ->cc($ccEmails)
                ->queue(new ImportCompletionAlert($emailData));

        } catch (\Exception $e) {
            Log::error('Failed to send region email', [
                'history_id' => $historyId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send all notifications (user + region)
     */
    public function sendAllNotifications(int $historyId, bool $success, array $stats, array $errors = []): void
    {
        $this->sendUserNotification($historyId, $success, $stats, $errors);
        $this->sendRegionEmail($historyId, $success, $stats, $errors);
    }
}

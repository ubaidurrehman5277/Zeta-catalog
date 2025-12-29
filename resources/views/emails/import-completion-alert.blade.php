{{-- New File: resources/views/emails/import-completion-alert.blade.php --}}
<!DOCTYPE html>
<html>
<head>
    <title>Import Completion Alert</title>
</head>
<body>
    <h2>{{ $data['success'] ? 'Import Completed Successfully' : 'Import Completed with Errors' }} for {{ $data['region_name'] }}</h2>
    <p>Dear Recipient,</p>
    <p>A product import has been completed for the <strong>{{ $data['region_name'] }}</strong> region.</p>
    <p><strong>Details:</strong></p>
    <ul>
        <li><strong>File:</strong> {{ $data['filename'] }}</li>
        <li><strong>Status:</strong> {{ $data['success'] ? 'Success' : 'With Errors' }}</li>
        <li><strong>Created:</strong> {{ $data['created'] }}</li>
        <li><strong>Updated:</strong> {{ $data['updated'] }}</li>
        <li><strong>Skipped:</strong> {{ $data['skipped'] }}</li>
    </ul>
    @if (!$data['success'] && !empty($data['errors']))
        <p><strong>Errors Encountered:</strong></p>
        <ul>
            @foreach ($data['errors'] as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
    <p>View full details in the admin panel: <a href="{{ $data['history_url'] }}">Import History</a></p>
    <p>Best regards,<br>Zeta Product Bank Team</p>
</body>
</html>

<?php

use App\Actions\Registration\RegisterToEvent;
use App\Exceptions\RegistrationException;
use App\Models\Event;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$userId = (int) ($argv[1] ?? 0);
$eventId = (int) ($argv[2] ?? 0);
$delayMs = (int) ($argv[3] ?? 0);
$proofPath = $argv[4] ?? null;

if ($delayMs > 0) {
    usleep($delayMs * 1000);
}

try {
    $user = User::findOrFail($userId);
    $event = Event::findOrFail($eventId);

    $proof = null;
    if ($proofPath && file_exists($proofPath)) {
        $proof = new UploadedFile(
            $proofPath,
            basename($proofPath),
            'image/jpeg',
            null,
            true // test mode
        );
    }

    $registration = app(RegisterToEvent::class)->handle(
        user: $user,
        event: $event,
        proof: $proof,
    );

    echo json_encode([
        'status' => 'success',
        'registration_id' => $registration->id,
        'ticket_code' => $registration->ticket_code,
        'registration_status' => $registration->status->value,
        'unique_code' => $registration->unique_code,
    ]);
    exit(0);
} catch (RegistrationException $e) {
    echo json_encode([
        'status' => 'registration_exception',
        'message' => $e->getMessage(),
    ]);
    exit(2);
} catch (Throwable $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ]);
    exit(1);
}

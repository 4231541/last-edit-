<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\core\Patient;
use App\Models\User;

$user = User::where('email', 'sera@gmail.com')->first();
$patient = Patient::find(11);

if ($user && $patient) {
    // Update the patient to match the user's email/phone so it links
    $patient->update([
        'email' => $user->email,
        'user_id' => $user->id
    ]);
    echo "Successfully linked Patient 11 to user sera@gmail.com\n";
} else {
    echo "User or Patient not found.\n";
}

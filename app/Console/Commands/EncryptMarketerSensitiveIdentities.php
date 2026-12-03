<?php

namespace App\Console\Commands;

use App\Casts\CompatibleEncrypted;
use Packages\Marketing\Models\MarketerPayoutRequest;
use Packages\Marketing\Models\MarketerProfile;
use App\Models\User;
use App\Services\Security\SensitiveIdentity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EncryptMarketerSensitiveIdentities extends Command
{
    protected $signature = 'marketer:encrypt-sensitive-identities {--dry-run : Report only, do not write}';

    protected $description = 'Encrypt plaintext national_id/iban for marketers (idempotent; skips already-encrypted values)';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $profilesUpdated = 0;
        $usersUpdated = 0;
        $payoutsUpdated = 0;

        MarketerProfile::query()->orderBy('id')->chunkById(100, function ($profiles) use ($dry, &$profilesUpdated, &$usersUpdated) {
            foreach ($profiles as $profile) {
                $rawNational = $profile->getAttributes()['national_id'] ?? null;
                $rawIban = $profile->getAttributes()['iban'] ?? null;
                $updates = [];

                if ($rawNational && ! CompatibleEncrypted::isEncryptedPayload($rawNational)) {
                    $plain = CompatibleEncrypted::decryptCompatible($rawNational);
                    $updates['national_id'] = CompatibleEncrypted::encryptIfPlain($plain);
                    $updates['national_id_hash'] = SensitiveIdentity::hash($plain);
                }

                if ($rawIban && ! CompatibleEncrypted::isEncryptedPayload($rawIban)) {
                    $plainIban = CompatibleEncrypted::decryptCompatible($rawIban);
                    $updates['iban'] = CompatibleEncrypted::encryptIfPlain($plainIban);
                }

                if ($updates !== []) {
                    $profilesUpdated++;
                    if (! $dry) {
                        DB::table('marketer_profiles')->where('id', $profile->id)->update($updates);
                    }
                }

                $user = User::query()->find($profile->user_id);
                if ($user) {
                    $rawUserNational = $user->getAttributes()['national_id'] ?? null;
                    if ($rawUserNational && ! CompatibleEncrypted::isEncryptedPayload($rawUserNational)) {
                        $usersUpdated++;
                        if (! $dry) {
                            DB::table('users')->where('id', $user->id)->update([
                                'national_id' => CompatibleEncrypted::encryptIfPlain(
                                    CompatibleEncrypted::decryptCompatible($rawUserNational)
                                ),
                            ]);
                        }
                    }
                }
            }
        });

        MarketerPayoutRequest::query()->orderBy('id')->chunkById(100, function ($rows) use ($dry, &$payoutsUpdated) {
            foreach ($rows as $row) {
                $rawIban = $row->getAttributes()['iban'] ?? null;
                if ($rawIban && ! CompatibleEncrypted::isEncryptedPayload($rawIban)) {
                    $payoutsUpdated++;
                    if (! $dry) {
                        DB::table('marketer_payout_requests')->where('id', $row->id)->update([
                            'iban' => CompatibleEncrypted::encryptIfPlain(
                                CompatibleEncrypted::decryptCompatible($rawIban)
                            ),
                        ]);
                    }
                }
            }
        });

        $this->info(($dry ? '[dry-run] ' : '')."profiles={$profilesUpdated} users={$usersUpdated} payouts={$payoutsUpdated}");

        return self::SUCCESS;
    }
}

<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class Submission
{
    // Call only after authorizing and locking the camp inside the write transaction.
    // The receipt and the domain record are committed or rolled back together.
    public static function record(Request $request, int $camp, string $action, string $type, array $data, callable $create): int
    {
        if (! DB::transactionLevel()) {
            throw new \LogicException('A locked transaction is required.');
        }
        $key = $request->validate(['submission_key' => 'sometimes|required|uuid'])['submission_key'] ?? null;
        $metadata = [];
        if ($key !== null) {
            $scope = [$action, auth()->id(), auth()->user()->association_id, $camp, strtolower($key)];
            $token = hash('sha256', json_encode($scope, JSON_THROW_ON_ERROR));
            ksort($data);
            $digest = hash_hmac('sha256', json_encode([$token, $data], JSON_THROW_ON_ERROR), config('app.key'));
            $receipt = AuditLog::where('actor_user_id', auth()->id())->where('action', $action)
                ->where('metadata_redacted->submission', $token)->first();
            if ($receipt) {
                if (! hash_equals($receipt->metadata_redacted['digest'], $digest)) {
                    throw ValidationException::withMessages(['submission_key' => app()->isLocale('ar')
                        ? 'سبق حفظ هذه العملية ببيانات أخرى. راجع السجل قبل بدء عملية جديدة.'
                        : 'This submission was saved with different details. Check the record before starting again.']);
                }

                return (int) $receipt->target_id;
            }
            $metadata = ['submission' => $token, 'digest' => $digest];
        }
        $id = $create();
        Access::audit($action, $type, $id, $metadata);

        return $id;
    }
}

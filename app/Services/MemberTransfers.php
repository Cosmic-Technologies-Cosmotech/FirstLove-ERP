<?php

namespace App\Services;

use App\Models\Bacenta;
use App\Models\Member;
use App\Models\MemberTransfer;
use App\Models\Ministry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MemberTransfers
{
    public function transfer(Member $member, array $data, string $guard, ?int $actorId, bool $allowNoop = false): bool
    {
        return DB::transaction(function () use ($member, $data, $guard, $actorId, $allowNoop) {
            $locked = Member::whereKey($member->id)->lockForUpdate()->firstOrFail();
            $fromBacenta = (int) $locked->bacenta_id;
            if ($guard === 'bacenta' && (int) $actorId !== $fromBacenta) {
                abort(403, 'Only this member’s current Bacenta leader can transfer them.');
            }
            $fromMinistry = $locked->ministry ? (int) $locked->ministry : null;
            $toBacenta = isset($data['bacenta_id']) ? (int) $data['bacenta_id'] : $fromBacenta;
            $toMinistry = array_key_exists('ministry', $data) ? ($data['ministry'] ? (int) $data['ministry'] : null) : $fromMinistry;
            if ($toBacenta === $fromBacenta && $toMinistry === $fromMinistry) {
                if ($allowNoop) return false;
                throw ValidationException::withMessages(['transfer' => 'Choose a different Bacenta or Sonta to record a transfer.']);
            }
            if ($toBacenta !== $fromBacenta && !Bacenta::whereKey($toBacenta)->where('is_active', true)->exists()) {
                throw ValidationException::withMessages(['bacenta_id' => 'Choose an active destination Bacenta.']);
            }
            if ($toMinistry && !Ministry::whereKey($toMinistry)->exists()) {
                throw ValidationException::withMessages(['ministry' => 'Choose an available Sonta.']);
            }
            $types = [];
            if ($toBacenta !== $fromBacenta) $types[] = 'bacenta';
            if ($toMinistry !== $fromMinistry) $types[] = 'sonta';
            if ($toBacenta !== $fromBacenta) {
                $source = Bacenta::whereKey($fromBacenta)->lockForUpdate()->first();
                if ((int) $source?->bacenta_leader_id === (int) $locked->id) {
                    $source->forceFill(['bacenta_leader_id' => null])->save();
                }
            }
            if ($toMinistry !== $fromMinistry && $fromMinistry) {
                Ministry::whereKey($fromMinistry)->where('leader_id', $locked->id)->update(['leader_id' => null]);
            }
            $locked->forceFill(['bacenta_id' => $toBacenta, 'ministry' => $toMinistry])->save();
            MemberTransfer::create([
                'member_id' => $locked->id,
                'transfer_type' => count($types) > 1 ? 'combined' : $types[0],
                'from_bacenta_id' => $fromBacenta,
                'to_bacenta_id' => $toBacenta,
                'from_ministry_id' => $fromMinistry,
                'to_ministry_id' => $toMinistry,
                'actor_guard' => $guard,
                'actor_id' => $actorId,
                'note' => $data['note'] ?? null,
                'transferred_at' => now(),
            ]);
            return $toBacenta !== $fromBacenta;
        });
    }
}

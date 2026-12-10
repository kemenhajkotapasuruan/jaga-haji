<?php

namespace App\Services\Family;

use App\Models\FamilyGroup;
use App\Models\MahramMerger;
use App\Models\Pilgrim;

class FamilyGroupingService
{
    /**
     * Deteksi otomatis kelompok keluarga/pasangan berdasarkan:
     * 1. Penggabungan Mahram / Pendamping Lansia
     * 2. Nomor HP valid yang sama
     * 3. Alamat + Tanggal Daftar yang sama
     */
    public function autoDetectGroups(): int
    {
        $createdOrUpdated = 0;

        // 1. Dari Mahram Mergers
        foreach (MahramMerger::whereNotNull('primary_pilgrim_id')->whereNotNull('merged_pilgrim_id')->get() as $merger) {
            $p1 = Pilgrim::find($merger->primary_pilgrim_id);
            $p2 = Pilgrim::find($merger->merged_pilgrim_id);
            if ($p1 && $p2) {
                $this->linkPilgrims([$p1, $p2], "Keluarga {$p1->full_name} (Mahram)");
                $createdOrUpdated++;
            }
        }

        // 2. Dari Nomor HP valid yang sama (dipakai >= 2 jamaah)
        $phoneGroups = Pilgrim::where('phone_is_valid', true)
            ->whereNotNull('phone_mobile')
            ->get()
            ->groupBy('phone_mobile')
            ->filter(fn ($g) => $g->count() >= 2);

        foreach ($phoneGroups as $phone => $members) {
            $first = $members->first();
            $this->linkPilgrims($members->all(), "Keluarga {$first->full_name}", $phone, $first->address);
            $createdOrUpdated++;
        }

        // 3. Dari Alamat + Tanggal Daftar yang sama (dipakai >= 2 jamaah)
        $addrGroups = Pilgrim::whereNotNull('address')
            ->whereNotNull('registered_at')
            ->get()
            ->filter(fn ($p) => strlen(trim($p->address)) >= 12)
            ->groupBy(fn ($p) => strtoupper(preg_replace('/[^A-Z0-9]/', '', $p->address)) . '|' . $p->registered_at->format('Y-m-d'))
            ->filter(fn ($g) => $g->count() >= 2);

        foreach ($addrGroups as $members) {
            $first = $members->first();
            $this->linkPilgrims($members->all(), "Keluarga {$first->full_name}", $first->phone_mobile, $first->address);
            $createdOrUpdated++;
        }

        return $createdOrUpdated;
    }

    /**
     * @param array<int, Pilgrim> $members
     */
    protected function linkPilgrims(array $members, string $defaultName, ?string $phone = null, ?string $address = null): FamilyGroup
    {
        $existingGroupId = collect($members)->pluck('family_group_id')->filter()->first();

        if ($existingGroupId) {
            $group = FamilyGroup::find($existingGroupId);
        } else {
            $code = 'KEL-' . str_pad((string) (FamilyGroup::max('id') + 1), 4, '0', STR_PAD_LEFT);
            $group = FamilyGroup::create([
                'group_code' => $code,
                'name' => $defaultName,
                'phone_reference' => $phone,
                'address_reference' => $address,
            ]);
        }

        foreach ($members as $idx => $member) {
            if (! $member->family_group_id) {
                $member->update([
                    'family_group_id' => $group->id,
                    'family_role' => $member->family_role ?? ($idx === 0 ? 'KEPALA_KELUARGA' : 'PASANGAN'),
                ]);
            }
        }

        return $group;
    }
}

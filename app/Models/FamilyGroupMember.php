<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FamilyGroupMember extends Model
{
    use SoftDeletes;

    protected $table = 'family_group_members';

    protected $fillable = [
        'family_group_id',
        'member_name',
        'relation',
        'contact',
        'dob',
        'anniversary',
        'created_by',
        'modified_by',
        'deleted_by',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $member) {
            $group = $member->group()->with('holder')->firstOrFail();
            $head = $group->holder;
            if (!$member->customer_id && $head &&
                mb_strtolower(trim($member->member_name)) === mb_strtolower(trim($head->name)) &&
                in_array(strtolower(trim((string) $member->relation)), ['self', 'proposer', 'policy holder', 'policyholder'], true)) {
                $member->customer_id = $head->id;
            }
            if ($head && $member->customer_id == $head->id) {
                return;
            }

            $customer = $member->customer()->first() ?? new Customer([
                'created_by' => $group->created_by,
                'user_id' => $group->created_by,
                'type' => 'Individual',
            ]);
            $customer->fill([
                'name' => $member->member_name,
                'dob' => $member->dob,
                'anniversary_date' => $member->anniversary,
                'phone' => $head?->phone ?: $member->contact,
                'country_code' => $head?->country_code ?? '+91',
            ])->save();
            $member->customer_id = $customer->id;
        });
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    // Member belongs to a group
    public function group()
    {
        return $this->belongsTo(FamilyGroup::class, 'family_group_id');
    }

    // User tracking relations
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function modifier()
    {
        return $this->belongsTo(User::class, 'modified_by');
    }

    public function deleter()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
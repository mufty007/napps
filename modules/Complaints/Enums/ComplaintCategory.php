<?php

namespace Modules\Complaints\Enums;

/**
 * What a school is complaining about or asking help with.
 */
enum ComplaintCategory: string
{
    case Government = 'government';
    case Parent = 'parent';
    case Staff = 'staff';
    case OtherSchool = 'other_school';
    case Property = 'property';
    case Security = 'security';
    case Association = 'association';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Government => __('Government or regulator'),
            self::Parent => __('Parent or fees'),
            self::Staff => __('Staff or employment'),
            self::OtherSchool => __('Another school'),
            self::Property => __('Landlord, land or building'),
            self::Security => __('Safety or security'),
            self::Association => __('NAPPS service or dues'),
            self::Other => __('Something else'),
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Government => __('Multiple taxation, harassment, sealing, approvals or inspections.'),
            self::Parent => __('Unpaid fees, threats, false reports or a disagreement with a family.'),
            self::Staff => __('Contracts, misconduct, poaching or a former employee.'),
            self::OtherSchool => __('Pupils moving with unpaid fees, unfair practice or a boundary issue.'),
            self::Property => __('Rent, eviction, a land claim or building approval.'),
            self::Security => __('Threats, kidnapping risk, theft or an unsafe area.'),
            self::Association => __('Dues, certificates, levies or how the chapter or state handled something.'),
            self::Other => __('Anything that does not fit above.'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Government => 'landmark',
            self::Parent => 'users',
            self::Staff => 'briefcase',
            self::OtherSchool => 'school',
            self::Property => 'building-2',
            self::Security => 'shield-alert',
            self::Association => 'badge-alert',
            self::Other => 'circle-help',
        };
    }
}

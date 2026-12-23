<?php

declare(strict_types=1);

namespace App\Membership;

use App\Admin\MembershipAdmin;
use SilverStripe\Security\Permission;

/** Member data is for the operators of the directory only; members reach their own data through the portal. */
trait OperatorOnly
{
    public function canView($member = null)
    {
        return (bool) Permission::checkMember($member, 'CMS_ACCESS_' . MembershipAdmin::class);
    }

    public function canEdit($member = null)
    {
        return $this->canView($member);
    }

    public function canCreate($member = null, $context = [])
    {
        return $this->canView($member);
    }

    public function canDelete($member = null)
    {
        return $this->canView($member);
    }
}

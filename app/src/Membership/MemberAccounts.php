<?php

declare(strict_types=1);

namespace App\Membership;

use LogicException;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Security\Member;

/** Login accounts of directory entries. An account never belongs to two entries and never to a CMS user. */
class MemberAccounts
{
    use Injectable;

    public function ensure(Host $host): Member
    {
        $member = $host->MemberID ? Member::get()->byID($host->MemberID) : null;
        if ($member !== null) {
            return $member;
        }
        $email = (string) ($host->EmailPrivate ?: $host->EmailPublic);
        if ($email === '') {
            throw new LogicException('Ohne E-Mail-Adresse gibt es kein Konto.');
        }
        $this->assertFree($email, $host);
        $member = Member::create();
        $member->Email = $email;
        $member->FirstName = $host->FirstName;
        $member->Surname = $host->Surname;
        $member->write();
        $host->EmailPrivate = $email;
        $host->MemberID = $member->ID;
        $host->write();

        return $member;
    }

    /** @throws LogicException if someone else logs in with this address */
    public function assertFree(string $email, Host $host): void
    {
        $member = Member::get()->filter('Email', $email)->first();
        if ($member !== null && (int) $member->ID !== (int) $host->MemberID) {
            throw new LogicException(sprintf('Die E-Mail-Adresse %s gehört schon zu einem anderen Konto.', $email));
        }
    }

    public function sync(Host $host): void
    {
        $member = $host->MemberID ? Member::get()->byID($host->MemberID) : null;
        if ($member === null || $host->EmailPrivate === '') {
            return;
        }
        $this->assertFree((string) $host->EmailPrivate, $host);
        $member->Email = $host->EmailPrivate;
        $member->FirstName = $host->FirstName;
        $member->Surname = $host->Surname;
        $member->write();
    }

    public static function hostOf(?Member $member): ?Host
    {
        return $member === null ? null : Host::get()->filter('MemberID', $member->ID)->first();
    }
}

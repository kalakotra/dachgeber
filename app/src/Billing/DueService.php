<?php

declare(strict_types=1);

namespace App\Billing;

use App\Membership\Host;
use App\Membership\HostStatus;
use LogicException;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\ORM\DB;

class DueService
{
    use Injectable;

    /** @param list<array{kind:string,year:int,cents:int}> $lines */
    public function charge(Host $host, array $lines): void
    {
        foreach ($lines as $line) {
            $key = ['HostID' => $host->ID, 'Year' => $line['year'], 'Kind' => $line['kind']];
            if ($line['cents'] > 0 && !Due::get()->filter($key)->exists()) {
                Due::create($key + ['AmountCents' => $line['cents'], 'Status' => Due::OPEN])->write();
            }
        }
    }

    /**
     * Annual fee for every paying member that has none for that year yet.
     *
     * @return int number of new dues
     */
    public function chargeYear(int $year): int
    {
        if ($year < 2000 || $year > 2100) {
            throw new LogicException('Bitte ein Jahr mit vier Ziffern angeben.');
        }
        $fees = FeeSchedule::current();
        $count = 0;
        $charged = array_flip(Due::get()->filter(['Year' => $year, 'Kind' => Due::ANNUAL])->column('HostID'));
        DB::get_conn()->withTransaction(function () use ($year, $fees, $charged, &$count): void {
            $hosts = Host::get()->filter(['Status' => HostStatus::Active->value, 'HostOnly' => false])
                ->where(['"DG_Host"."LeavesOn" IS NULL OR "DG_Host"."LeavesOn" > ?' => $year . '-01-01']);
            foreach ($hosts as $host) {
                // Someone who joined for a later year does not owe this one.
                if (isset($charged[$host->ID]) || ($host->AccessFrom && $host->AccessFrom > $year . '-12-31')) {
                    continue;
                }
                $this->charge($host, [['kind' => Due::ANNUAL, 'year' => $year, 'cents' => $fees->annual((bool) $host->IsAdfc)]]);
                $count++;
            }
        });

        return $count;
    }

    public function markPaid(Due $due): void
    {
        if ($due->Status === Due::PAID) {
            throw new LogicException('Dieser Beitrag ist schon als bezahlt vermerkt.');
        }
        $due->Status = Due::PAID;
        $due->PaidOn = Host::today();
        $due->write();
    }

    public function markReturned(Due $due): void
    {
        if ((int) $due->SepaRunID === 0 || !in_array($due->Status, [Due::COLLECTING, Due::PAID], true)) {
            throw new LogicException('Eine Rücklastschrift gibt es nur bei eingezogenen Beiträgen.');
        }
        $due->Status = Due::RETURNED;
        $due->PaidOn = null;
        $due->write();
    }

    public function waive(Due $due): void
    {
        if (!$due->isUnpaid()) {
            throw new LogicException('Nur offene Beiträge lassen sich erlassen.');
        }
        $due->Status = Due::CANCELLED;
        $due->write();
    }
}

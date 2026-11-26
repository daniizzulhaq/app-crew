<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\CashAdvance;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Models\WageScale;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * ATURAN #4 - payroll hanya untuk crew Onboard pada periode, payroll Dibayar tidak bisa diedit.
 * ATURAN #5 - cash advance yang belum lunas otomatis jadi potongan payroll berikutnya.
 */
class PayrollService
{
    /** Generate (atau generate ulang) payroll periode. Hanya saat Draft. */
    public function generate(PayrollPeriod $period): int
    {
        $this->ensureDraft($period);
        $start = $period->start_date;
        $end = $period->end_date;
        $daysInMonth = $start->daysInMonth;

        return DB::transaction(function () use ($period, $start, $end, $daysInMonth) {
            // Simpan baris tambahan/potongan manual agar tidak hilang saat generate ulang
            $manualLines = $period->items()->with('lines')->get()
                ->mapWithKeys(fn ($i) => [$i->assignment_id => $i->lines->whereNull('cash_advance_id')->map->only(['type', 'description', 'amount'])->values()->all()]);

            $period->items()->delete();

            // Crew Onboard pada periode: sudah sign on <= akhir bulan, dan belum sign off atau sign off >= awal bulan
            $assignments = Assignment::query()
                ->with(['crew', 'contract', 'vessel'])
                ->whereIn('status', ['onboard', 'completed'])
                ->whereNotNull('sign_on_date')
                ->whereDate('sign_on_date', '<=', $end)
                ->where(fn ($q) => $q->whereNull('sign_off_date')->orWhereDate('sign_off_date', '>=', $start))
                ->get();

            $count = 0;
            foreach ($assignments as $a) {
                $from = $a->sign_on_date->gt($start) ? $a->sign_on_date->copy() : $start->copy();
                $to = $a->sign_off_date && $a->sign_off_date->lt($end) ? $a->sign_off_date->copy() : $end->copy();
                $days = (int) $from->diffInDays($to) + 1;
                if ($days <= 0) {
                    continue;
                }

                $wage = $a->contract ?? WageScale::findFor($a->rank_id, $a->vessel->principal_id, $a->vessel->vessel_type_id, $from);
                if (! $wage) {
                    continue;   // tidak ada kontrak & skala gaji -> lewati (tampil sebagai peringatan)
                }

                $ratio = min(1, $days / $daysInMonth);
                $item = PayrollItem::create([
                    'payroll_period_id' => $period->id,
                    'crew_id'           => $a->crew_id,
                    'assignment_id'     => $a->id,
                    'vessel_id'         => $a->vessel_id,
                    'rank_id'           => $a->rank_id,
                    'currency_id'       => $wage->currency_id,
                    'period_start'      => $from,
                    'period_end'        => $to,
                    'days_onboard'      => $days,
                    'days_in_month'     => $daysInMonth,
                    'basic_wage'        => round((float) $wage->basic_wage * $ratio, 2),
                    'fixed_overtime'    => round((float) $wage->fixed_overtime * $ratio, 2),
                    'leave_pay'         => round((float) $wage->leave_pay * $ratio, 2),
                    'other_allowance'   => round((float) $wage->other_allowance * $ratio, 2),
                ]);

                foreach ($manualLines[$a->id] ?? [] as $line) {
                    $item->lines()->create($line);
                }

                $this->applyCashAdvances($item, $period);
                $item->load('lines');
                $item->recalculate();
                $count++;
            }

            $period->update(['generated_by' => auth()->id(), 'generated_at' => now()]);

            return $count;
        });
    }

    /** Potong kasbon yang belum lunas (mata uang sama), maksimal sebesar gaji yang tersedia. */
    public function applyCashAdvances(PayrollItem $item, PayrollPeriod $period): void
    {
        $item->load('lines');
        $available = (float) $item->basic_wage + (float) $item->fixed_overtime + (float) $item->leave_pay + (float) $item->other_allowance
            + (float) $item->lines->where('type', 'addition')->sum('amount') - (float) $item->lines->where('type', 'deduction')->sum('amount');

        $advances = CashAdvance::outstanding()
            ->where('crew_id', $item->crew_id)
            ->where('currency_id', $item->currency_id)
            ->whereDate('advance_date', '<=', $period->end_date)
            ->orderBy('advance_date')
            ->get();

        foreach ($advances as $adv) {
            $remaining = $adv->remainingExcludingPeriod($period->id);
            $deduct = min($remaining, max(0, $available));
            if ($deduct <= 0) {
                continue;
            }
            $item->lines()->create([
                'type'            => 'deduction',
                'description'     => "Potongan kasbon {$adv->advance_no}",
                'amount'          => round($deduct, 2),
                'cash_advance_id' => $adv->id,
            ]);
            $available -= $deduct;
        }
    }

    public function addLine(PayrollItem $item, array $data): void
    {
        $this->ensureDraft($item->period);
        $item->lines()->create($data);
        $item->load('lines');
        $item->recalculate();
    }

    public function removeLine(PayrollItem $item, int $lineId): void
    {
        $this->ensureDraft($item->period);
        $item->lines()->whereKey($lineId)->delete();
        $item->load('lines');
        $item->recalculate();
    }

    public function approve(PayrollPeriod $period): void
    {
        $this->ensureDraft($period);
        if (! $period->items()->exists()) {
            throw ValidationException::withMessages(['status' => __('Payroll belum memiliki data. Generate terlebih dahulu.')]);
        }
        $period->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);
    }

    /** Kembalikan ke Draft (hanya dari status Disetujui). */
    public function reopen(PayrollPeriod $period): void
    {
        if ($period->status !== 'approved') {
            throw ValidationException::withMessages(['status' => __('Hanya payroll berstatus Disetujui yang dapat dikembalikan ke Draft.')]);
        }
        $period->update(['status' => 'draft', 'approved_by' => null, 'approved_at' => null]);
    }

    /** Tandai dibayar: kunci payroll & lunasi potongan kasbon. */
    public function markPaid(PayrollPeriod $period): void
    {
        if ($period->status !== 'approved') {
            throw ValidationException::withMessages(['status' => __('Payroll harus disetujui sebelum ditandai dibayar.')]);
        }

        DB::transaction(function () use ($period) {
            $lines = \App\Models\PayrollItemLine::whereNotNull('cash_advance_id')
                ->whereHas('item', fn ($q) => $q->where('payroll_period_id', $period->id))
                ->get();
            foreach ($lines->groupBy('cash_advance_id') as $advId => $group) {
                CashAdvance::find($advId)?->applyPayment((float) $group->sum('amount'));
            }
            $period->update(['status' => 'paid', 'paid_by' => auth()->id(), 'paid_at' => now()]);
        });
    }

    public function ensureDraft(PayrollPeriod $period): void
    {
        if (! $period->isEditable()) {
            throw ValidationException::withMessages([
                'status' => $period->status === 'paid'
                    ? __('Payroll yang sudah Dibayar tidak dapat diubah.')
                    : __('Payroll sudah Disetujui. Kembalikan ke Draft untuk mengubah.'),
            ]);
        }
    }

    /** Assignment onboard pada periode yang tidak punya kontrak maupun wage scale. */
    public function missingWage(PayrollPeriod $period)
    {
        return Assignment::with(['crew', 'rank', 'vessel'])
            ->whereIn('status', ['onboard', 'completed'])
            ->whereDate('sign_on_date', '<=', $period->end_date)
            ->where(fn ($q) => $q->whereNull('sign_off_date')->orWhereDate('sign_off_date', '>=', $period->start_date))
            ->whereDoesntHave('contract')
            ->get()
            ->filter(fn ($a) => ! WageScale::findFor($a->rank_id, $a->vessel->principal_id, $a->vessel->vessel_type_id, $period->start_date));
    }
}

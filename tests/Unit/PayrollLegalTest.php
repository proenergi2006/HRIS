<?php

namespace Tests\Unit;

use App\Services\Payroll\BpjsCalculator;
use App\Services\Payroll\OvertimeCalculator;
use App\Services\Payroll\Pph21Annual;
use App\Services\Payroll\SeveranceCalculator;
use PHPUnit\Framework\TestCase;

class PayrollLegalTest extends TestCase
{
    // ── PPh21 tahunan ──
    public function test_ptkp_values(): void
    {
        $c = new Pph21Annual();
        $this->assertSame(54_000_000, $c->ptkp('TK/0'));
        $this->assertSame(58_500_000, $c->ptkp('TK/1'));
        $this->assertSame(58_500_000, $c->ptkp('K/0'));
        $this->assertSame(63_000_000, $c->ptkp('K/1'));
        $this->assertSame(72_000_000, $c->ptkp('K/3'));
        $this->assertSame(72_000_000, $c->ptkp('K/9'), 'tanggungan dibatasi 3');
    }

    public function test_progressive_brackets(): void
    {
        $c = new Pph21Annual();
        $this->assertSame(0, $c->progressiveTax(0));
        $this->assertSame(3_000_000, $c->progressiveTax(60_000_000));
        $this->assertSame(31_500_000, $c->progressiveTax(250_000_000));
        $this->assertSame(94_000_000, $c->progressiveTax(500_000_000));
        $this->assertSame(94_000_000 + 135_000_000, $c->progressiveTax(950_000_000), '30% di atas 500 jt');
    }

    public function test_annual_tax_biaya_jabatan_capped_and_pkp_rounded_down(): void
    {
        $r = (new Pph21Annual())->annualTax(120_000_000, 0, 'TK/0', 12, true);
        $this->assertSame(6_000_000, $r['biaya_jabatan']);
        $this->assertSame(114_000_000, $r['neto']);
        $this->assertSame(60_000_000, $r['pkp']);
        $this->assertSame(3_000_000, $r['tax']);

        $r2 = (new Pph21Annual())->annualTax(100_000_000, 0, 'TK/0', 12, true); // 5% = 5 jt < batas 6 jt
        $this->assertSame(5_000_000, $r2['biaya_jabatan']);
        $this->assertSame(95_000_000, $r2['neto']);
    }

    public function test_no_npwp_surcharge_20_percent(): void
    {
        $with = (new Pph21Annual())->annualTax(120_000_000, 0, 'TK/0', 12, true)['tax'];
        $without = (new Pph21Annual())->annualTax(120_000_000, 0, 'TK/0', 12, false)['tax'];
        $this->assertSame((int) round($with * 1.2), $without);
    }

    public function test_december_reconciliation(): void
    {
        $r = (new Pph21Annual())->reconcile([
            'ptkp_status' => 'TK/0', 'has_npwp' => true, 'months' => 12,
            'gross_ytd' => 110_000_000, 'gross_dec' => 10_000_000,
            'pension_ytd' => 0, 'pension_dec' => 0, 'withheld_ytd' => 2_500_000,
        ]);
        $this->assertSame(3_000_000, $r['tax']);
        $this->assertSame(500_000, $r['december_tax']);
        $this->assertSame(0, $r['overpaid']);
    }

    public function test_december_overpaid_is_negative(): void
    {
        $r = (new Pph21Annual())->reconcile([
            'ptkp_status' => 'TK/0', 'has_npwp' => true, 'months' => 12,
            'gross_ytd' => 110_000_000, 'gross_dec' => 10_000_000,
            'pension_ytd' => 0, 'pension_dec' => 0, 'withheld_ytd' => 4_000_000,
        ]);
        $this->assertSame(-1_000_000, $r['december_tax']);
        $this->assertSame(1_000_000, $r['overpaid']);
    }

    public function test_december_gross_up_converges(): void
    {
        $in = ['ptkp_status' => 'TK/0', 'has_npwp' => true, 'months' => 12, 'gross_ytd' => 110_000_000, 'gross_dec' => 10_000_000,
            'pension_ytd' => 0, 'pension_dec' => 0, 'withheld_ytd' => 2_500_000];
        $plain = (new Pph21Annual())->reconcile($in)['december_tax'];
        $up = (new Pph21Annual())->reconcile($in + ['gross_up' => true]);
        $this->assertGreaterThan($plain, $up['december_tax'], 'tunjangan PPh21 menambah penghasilan → pajak lebih besar');
        // titik tetap: pajak tahunan atas (bruto + tunjangan Desember) − sudah dipotong = tunjangan Desember
        $check = (new Pph21Annual())->annualTax(120_000_000 + $up['december_tax'], 0, 'TK/0', 12, true)['tax'] - 2_500_000;
        $this->assertEqualsWithDelta($up['december_tax'], $check, 1);
    }

    // ── Lembur ──
    public function test_overtime_multipliers_weekday(): void
    {
        $c = new OvertimeCalculator();
        $this->assertEqualsWithDelta(1.5, $c->multipliedHours(1, false), 0.001);
        $this->assertEqualsWithDelta(3.5, $c->multipliedHours(2, false), 0.001);
        $this->assertEqualsWithDelta(7.5, $c->multipliedHours(4, false), 0.001);
    }

    public function test_overtime_multipliers_rest_day(): void
    {
        $c = new OvertimeCalculator();
        $this->assertEqualsWithDelta(16, $c->multipliedHours(8, true, 5), 0.001);
        $this->assertEqualsWithDelta(19, $c->multipliedHours(9, true, 5), 0.001);
        $this->assertEqualsWithDelta(23, $c->multipliedHours(10, true, 5), 0.001);
        $this->assertEqualsWithDelta(14, $c->multipliedHours(7, true, 6), 0.001);
        $this->assertEqualsWithDelta(17, $c->multipliedHours(8, true, 6), 0.001);
        $this->assertEqualsWithDelta(21, $c->multipliedHours(9, true, 6), 0.001);
    }

    public function test_overtime_amount_and_limits(): void
    {
        $c = new OvertimeCalculator();
        // upah sebulan 17.300.000 → upah sejam 100.000; 2 jam hari kerja = 3,5 × 100.000
        $r = $c->calculate([['date' => '2026-12-01', 'minutes' => 120]], 17_300_000, fn ($d) => false);
        $this->assertSame(350_000, $r['amount']);
        $this->assertSame(100_000, $r['hourly_wage']);
        $this->assertSame([], $r['warnings']);

        $r = $c->calculate([['date' => '2026-12-01', 'minutes' => 300]], 17_300_000, fn ($d) => false);
        $this->assertNotEmpty($r['warnings'], '5 jam > batas 4 jam/hari');

        $days = [];
        foreach (['2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04'] as $d) {
            $days[] = ['date' => $d, 'minutes' => 240]; // 4 jam/hari
        }
        $r = $c->calculate($days, 17_300_000, fn ($d) => false);
        $this->assertNotEmpty(array_filter($r['warnings'], fn ($w) => str_contains($w, 'jam/minggu')), '5 hari × 4 jam = 20 jam dalam satu minggu > batas 18');
    }

    public function test_overtime_on_holiday_uses_rest_day_multiplier(): void
    {
        $c = new OvertimeCalculator();
        $r = $c->calculate([['date' => '2026-12-25', 'minutes' => 480]], 17_300_000, fn ($d) => $d === '2026-12-25');
        $this->assertSame(1_600_000, $r['amount']); // 8 jam × 2 × 100.000
    }

    // ── BPJS ──
    public function test_bpjs_with_wage_caps(): void
    {
        $rate = ['jht_employee' => 2, 'jht_company' => 3.7, 'jp_employee' => 1, 'jp_company' => 2, 'jp_wage_cap' => 10_547_400,
            'jkk_company' => 0.24, 'jkm_company' => 0.3, 'kes_employee' => 1, 'kes_company' => 4, 'kes_wage_cap' => 12_000_000];
        $r = (new BpjsCalculator())->calculate(15_000_000, $rate);
        $this->assertSame(300_000, $r['jht_employee']);
        $this->assertSame(555_000, $r['jht_company']);
        $this->assertSame(105_474, $r['jp_employee']);
        $this->assertSame(210_948, $r['jp_company']);
        $this->assertSame(120_000, $r['kes_employee']);
        $this->assertSame(480_000, $r['kes_company']);
        $this->assertSame(36_000, $r['jkk_company']);
        $this->assertSame(45_000, $r['jkm_company']);
        $this->assertSame(300_000 + 105_474 + 120_000, $r['employee_total']);
    }

    public function test_bpjs_below_cap_uses_actual_wage(): void
    {
        $rate = ['jht_employee' => 2, 'jht_company' => 3.7, 'jp_employee' => 1, 'jp_company' => 2, 'jp_wage_cap' => 10_547_400,
            'jkk_company' => 0.24, 'jkm_company' => 0.3, 'kes_employee' => 1, 'kes_company' => 4, 'kes_wage_cap' => 12_000_000];
        $r = (new BpjsCalculator())->calculate(5_000_000, $rate);
        $this->assertSame(50_000, $r['jp_employee']);
        $this->assertSame(50_000, $r['kes_employee']);
    }

    // ── Pesangon ──
    public function test_severance_tables(): void
    {
        $c = new SeveranceCalculator();
        $this->assertSame(1, $c->pesangonMonths(0));
        $this->assertSame(6, $c->pesangonMonths(5));
        $this->assertSame(9, $c->pesangonMonths(8));
        $this->assertSame(9, $c->pesangonMonths(20));
        $this->assertSame(0, $c->upmkMonths(2));
        $this->assertSame(2, $c->upmkMonths(3));
        $this->assertSame(3, $c->upmkMonths(6));
        $this->assertSame(5, $c->upmkMonths(12));
        $this->assertSame(8, $c->upmkMonths(21));
        $this->assertSame(10, $c->upmkMonths(24));
    }

    public function test_severance_efficiency_prevent_loss(): void
    {
        $r = (new SeveranceCalculator())->calculate('efficiency_prevent', '2021-01-01', '2026-06-30', 10_000_000, 10);
        $this->assertSame(5, $r['tenure']['years']);
        $this->assertSame(60_000_000, $r['pesangon']);   // 6 bulan × 1
        $this->assertSame(20_000_000, $r['upmk']);       // 2 bulan
        $this->assertSame(4_000_000, $r['uph']);         // 10 hari × 10 jt / 25
        $this->assertSame(84_000_000, $r['total']);
    }

    public function test_severance_resign_only_uph(): void
    {
        $r = (new SeveranceCalculator())->calculate('resign', '2018-01-01', '2026-12-31', 10_000_000, 5);
        $this->assertSame(0, $r['pesangon']);
        $this->assertSame(0, $r['upmk']);
        $this->assertSame(2_000_000, $r['uph']);
    }

    public function test_severance_retirement_and_death_multipliers(): void
    {
        $c = new SeveranceCalculator();
        $ret = $c->calculate('retirement', '2000-01-01', '2026-12-31', 10_000_000);
        $this->assertSame((int) round(9 * 1.75 * 10_000_000), $ret['pesangon']);
        $this->assertSame(10 * 10_000_000, $ret['upmk']);
        $death = $c->calculate('death', '2000-01-01', '2026-12-31', 10_000_000);
        $this->assertSame(9 * 2 * 10_000_000, $death['pesangon']);
    }

    public function test_pkwt_compensation(): void
    {
        $c = new SeveranceCalculator();
        $this->assertSame(10_000_000, $c->pkwtCompensation(12, 10_000_000));
        $this->assertSame(5_000_000, $c->pkwtCompensation(6, 10_000_000));
        $this->assertSame(15_000_000, $c->pkwtCompensation(18, 10_000_000));
    }

    public function test_leave_type_maps_to_attendance_status(): void
    {
        $f = fn ($n) => \App\Services\AttendanceAutoFill::statusForLeaveType($n);
        $this->assertSame('cuti', $f('Cuti Tahunan'));
        $this->assertSame('cuti', $f('Cuti Melahirkan'));
        $this->assertSame('sakit', $f('Cuti Sakit'));
        $this->assertSame('izin', $f('Izin Tidak Masuk'));
        $this->assertSame('cuti', $f(null));
    }
}

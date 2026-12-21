<?php

namespace App\Support;

use RuntimeException;

final class CoverageCsv
{
    public static function write($file, CoverageReport $report): void
    {
        if (fwrite($file, "\xEF\xBB\xBF") !== 3) {
            throw new RuntimeException('Cannot write CSV header');
        }
        self::line($file, [__('رمز المخيم'), __('الأسر التقديرية'), __('الأفراد التقديريون'), __('الأسر المسجلة'), __('الأفراد المسجلون'), __('المؤهلة'), __('المستلمة'), __('التغطية %'), __('لم تستلم')]);
        foreach ($report->rows()->cursor() as $camp) {
            $code = preg_match('/^[\s\x{FEFF}]*[=+@-]|^[\t\r\n]/u', $camp->camp_code) ? "'".$camp->camp_code : $camp->camp_code;
            self::line($file, [$code, $camp->estimated_households, $camp->estimated_residents,
                $camp->households_count, $camp->people_count, $camp->eligible, $camp->received,
                CoverageReport::percentage($camp->received, $camp->eligible), $camp->outstanding]);
        }
    }

    private static function line($file, array $fields): void
    {
        if (fputcsv($file, $fields, ',', '"', '') === false) {
            throw new RuntimeException('Cannot write CSV row');
        }
    }
}

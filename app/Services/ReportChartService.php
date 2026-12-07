<?php

namespace App\Services;

class ReportChartService
{
    /**
     * Render a vector SVG donut chart as a base64 data URI for DomPDF and browser previews.
     *
     * @param  array<int, array{label: string, value: int|float, color: string}>  $slices
     */
    public function donutChart(
        array $slices,
        string $centerTop = '0',
        string $centerSub = 'Total',
        int $width = 250,
        int $height = 128
    ): string {
        $cx = 60.0;
        $cy = $height / 2.0;
        $outerR = 46.0;
        $innerR = 29.0;

        $positiveSlices = array_values(array_filter(
            $slices,
            fn (array $s): bool => (float) ($s['value'] ?? 0) > 0
        ));
        $total = array_sum(array_map(fn (array $s): float => (float) $s['value'], $positiveSlices));

        $paths = [];
        if ($total <= 0) {
            $paths[] = sprintf(
                '<circle cx="%.2f" cy="%.2f" r="%.2f" fill="#e2e8f0" />',
                $cx,
                $cy,
                $outerR
            );
            $paths[] = sprintf(
                '<circle cx="%.2f" cy="%.2f" r="%.2f" fill="#ffffff" />',
                $cx,
                $cy,
                $innerR
            );
        } elseif (count($positiveSlices) === 1) {
            $color = $this->esc((string) ($positiveSlices[0]['color'] ?? '#3b0764'));
            $paths[] = sprintf(
                '<circle cx="%.2f" cy="%.2f" r="%.2f" fill="%s" />',
                $cx,
                $cy,
                $outerR,
                $color
            );
            $paths[] = sprintf(
                '<circle cx="%.2f" cy="%.2f" r="%.2f" fill="#ffffff" />',
                $cx,
                $cy,
                $innerR
            );
        } else {
            $startAngle = -90.0;
            foreach ($positiveSlices as $slice) {
                $val = (float) $slice['value'];
                $fraction = $val / $total;
                $sweep = $fraction * 360.0;

                if ($sweep >= 359.99) {
                    $sweep = 359.99;
                }

                $endAngle = $startAngle + $sweep;
                $paths[] = $this->donutArcPath($cx, $cy, $outerR, $innerR, $startAngle, $endAngle, (string) $slice['color']);
                $startAngle = $endAngle;
            }

            $paths[] = sprintf(
                '<circle cx="%.2f" cy="%.2f" r="%.2f" fill="#ffffff" />',
                $cx,
                $cy,
                $innerR
            );
        }

        // Center text
        $centerSvg = sprintf(
            '<text x="%.2f" y="%.2f" text-anchor="middle" font-family="Helvetica, Arial, sans-serif" font-size="14" font-weight="bold" fill="#0f172a">%s</text>'
            . '<text x="%.2f" y="%.2f" text-anchor="middle" font-family="Helvetica, Arial, sans-serif" font-size="7.5" font-weight="bold" fill="#64748b">%s</text>',
            $cx,
            $cy + 2,
            $this->esc($centerTop),
            $cx,
            $cy + 13,
            $this->esc($centerSub)
        );

        // Right-hand Legend
        $legendItems = [];
        $legendCount = max(1, count($slices));
        $rowHeight = min(24.0, ($height - 16.0) / $legendCount);
        $startY = max(16.0, ($height - ($legendCount * $rowHeight)) / 2.0 + ($rowHeight / 2.0));
        $legendX = 122.0;

        foreach (array_values($slices) as $idx => $slice) {
            $y = $startY + ($idx * $rowHeight);
            $val = (float) ($slice['value'] ?? 0);
            $pct = $total > 0 ? round(($val / $total) * 100) : 0;
            $label = $this->esc((string) ($slice['label'] ?? 'Item'));
            $color = $this->esc((string) ($slice['color'] ?? '#64748b'));
            $summary = $this->esc(((int) $val === (float) $val ? (string) (int) $val : number_format($val, 1)) . " ({$pct}%)");

            $legendItems[] = sprintf(
                '<rect x="%.2f" y="%.2f" width="8" height="8" rx="2" fill="%s" />'
                . '<text x="%.2f" y="%.2f" font-family="Helvetica, Arial, sans-serif" font-size="8.5" font-weight="bold" fill="#334155">%s</text>'
                . '<text x="%.2f" y="%.2f" text-anchor="end" font-family="Helvetica, Arial, sans-serif" font-size="8.5" font-weight="bold" fill="#0f172a">%s</text>',
                $legendX,
                $y - 6.5,
                $color,
                $legendX + 12,
                $y,
                $label,
                $width - 6.0,
                $y,
                $summary
            );
        }

        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d">'
            . '<rect width="%d" height="%d" fill="#ffffff" />'
            . '%s%s%s'
            . '</svg>',
            $width,
            $height,
            $width,
            $height,
            $width,
            $height,
            implode('', $paths),
            $centerSvg,
            implode('', $legendItems)
        );

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Render a crisp horizontal bar chart as a base64 SVG data URI.
     *
     * @param  array<int, array{label: string, value: int|float, max?: int|float, color?: string, display?: string}>  $bars
     */
    public function horizontalBarChart(
        array $bars,
        int $width = 300,
        float $defaultMax = 100.0
    ): string {
        $rowHeight = 25;
        $topPad = 6;
        $height = max(56, $topPad + (count($bars) * $rowHeight) + 6);
        $labelWidth = 96;
        $valueWidth = 44;
        $barX = $labelWidth + 6;
        $barMaxW = max(60, $width - $barX - $valueWidth - 6);

        $rows = [];
        foreach (array_values($bars) as $idx => $bar) {
            $y = $topPad + ($idx * $rowHeight);
            $val = (float) ($bar['value'] ?? 0);
            $max = max(0.01, (float) ($bar['max'] ?? $defaultMax));
            $pct = max(0.0, min(1.0, $val / $max));
            $fillW = $pct > 0 ? max(4.0, $barMaxW * $pct) : 0.0;

            $label = $this->esc((string) ($bar['label'] ?? 'Metric'));
            $color = $this->esc((string) ($bar['color'] ?? '#3b0764'));
            $display = $this->esc((string) ($bar['display'] ?? (round($val, 1) . '%')));

            $rows[] = sprintf(
                '<text x="0" y="%d" font-family="Helvetica, Arial, sans-serif" font-size="8" font-weight="bold" fill="#334155">%s</text>'
                . '<rect x="%d" y="%d" width="%.2f" height="10" rx="3" fill="#f1f5f9" />'
                . ($fillW > 0 ? '<rect x="' . $barX . '" y="' . ($y + 3) . '" width="' . number_format($fillW, 2, '.', '') . '" height="10" rx="3" fill="' . $color . '" />' : '')
                . '<text x="%d" y="%d" text-anchor="end" font-family="Helvetica, Arial, sans-serif" font-size="8" font-weight="bold" fill="#0f172a">%s</text>',
                $y + 11,
                $label,
                $barX,
                $y + 3,
                $barMaxW,
                $width - 2,
                $y + 11,
                $display
            );
        }

        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d">'
            . '<rect width="%d" height="%d" fill="#ffffff" />'
            . '%s'
            . '</svg>',
            $width,
            $height,
            $width,
            $height,
            $width,
            $height,
            implode('', $rows)
        );

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    protected function donutArcPath(
        float $cx,
        float $cy,
        float $outerR,
        float $innerR,
        float $startAngleDeg,
        float $endAngleDeg,
        string $color
    ): string {
        $startRad = deg2rad($startAngleDeg);
        $endRad = deg2rad($endAngleDeg);

        $x1 = $cx + ($outerR * cos($startRad));
        $y1 = $cy + ($outerR * sin($startRad));
        $x2 = $cx + ($outerR * cos($endRad));
        $y2 = $cy + ($outerR * sin($endRad));

        $ix2 = $cx + ($innerR * cos($endRad));
        $iy2 = $cy + ($innerR * sin($endRad));
        $ix1 = $cx + ($innerR * cos($startRad));
        $iy1 = $cy + ($innerR * sin($startRad));

        $largeArc = ($endAngleDeg - $startAngleDeg) > 180.0 ? 1 : 0;

        $d = sprintf(
            'M %.3f %.3f A %.3f %.3f 0 %d 1 %.3f %.3f L %.3f %.3f A %.3f %.3f 0 %d 0 %.3f %.3f Z',
            $x1,
            $y1,
            $outerR,
            $outerR,
            $largeArc,
            $x2,
            $y2,
            $ix2,
            $iy2,
            $innerR,
            $innerR,
            $largeArc,
            $ix1,
            $iy1
        );

        return '<path d="' . $d . '" fill="' . $this->esc($color) . '" />';
    }

    protected function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

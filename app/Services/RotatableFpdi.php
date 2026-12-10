<?php

namespace App\Services;

use setasign\Fpdi\Fpdi;

class RotatableFpdi extends Fpdi
{
    public function roundedRect(
        float $x,
        float $y,
        float $width,
        float $height,
        float $radius,
        string $style = 'D'
    ): void {
        $radius = min(
            max(0.0, $radius),
            $width / 2,
            $height / 2
        );

        if ($radius === 0.0) {
            $this->Rect($x, $y, $width, $height, $style);

            return;
        }

        $left = $x * $this->k;
        $right = ($x + $width) * $this->k;
        $top = ($this->h - $y) * $this->k;
        $bottom = $top - ($height * $this->k);
        $radius *= $this->k;
        $controlOffset = $radius * 0.5522847498;

        $paintOperator = match (strtoupper($style)) {
            'F' => 'f',
            'DF', 'FD' => 'B',
            default => 'S',
        };

        $this->_out(sprintf(
            '%.2F %.2F m',
            $left + $radius,
            $bottom
        ));
        $this->_out(sprintf(
            '%.2F %.2F l',
            $right - $radius,
            $bottom
        ));
        $this->_out(sprintf(
            '%.2F %.2F %.2F %.2F %.2F %.2F c',
            $right - $radius + $controlOffset,
            $bottom,
            $right,
            $bottom + $radius - $controlOffset,
            $right,
            $bottom + $radius
        ));
        $this->_out(sprintf(
            '%.2F %.2F l',
            $right,
            $top - $radius
        ));
        $this->_out(sprintf(
            '%.2F %.2F %.2F %.2F %.2F %.2F c',
            $right,
            $top - $radius + $controlOffset,
            $right - $radius + $controlOffset,
            $top,
            $right - $radius,
            $top
        ));
        $this->_out(sprintf(
            '%.2F %.2F l',
            $left + $radius,
            $top
        ));
        $this->_out(sprintf(
            '%.2F %.2F %.2F %.2F %.2F %.2F c',
            $left + $radius - $controlOffset,
            $top,
            $left,
            $top - $radius + $controlOffset,
            $left,
            $top - $radius
        ));
        $this->_out(sprintf(
            '%.2F %.2F l',
            $left,
            $bottom + $radius
        ));
        $this->_out(sprintf(
            '%.2F %.2F %.2F %.2F %.2F %.2F c',
            $left,
            $bottom + $radius - $controlOffset,
            $left + $radius - $controlOffset,
            $bottom,
            $left + $radius,
            $bottom
        ));
        $this->_out('h '.$paintOperator);
    }

    public function rotatedText(
        float $x,
        float $y,
        string $text,
        float $angle
    ): void {
        $angle = deg2rad($angle);
        $cosine = cos($angle);
        $sine = sin($angle);
        $originX = $x * $this->k;
        $originY = ($this->h - $y) * $this->k;

        $this->_out(sprintf(
            'q %.5F %.5F %.5F %.5F %.5F %.5F cm',
            $cosine,
            $sine,
            -$sine,
            $cosine,
            $originX - ($cosine * $originX) + ($sine * $originY),
            $originY - ($sine * $originX) - ($cosine * $originY)
        ));

        $this->Text($x, $y, $text);
        $this->_out('Q');
    }
}

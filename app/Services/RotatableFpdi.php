<?php

namespace App\Services;

use setasign\Fpdi\Fpdi;

class RotatableFpdi extends Fpdi
{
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

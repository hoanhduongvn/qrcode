<?php

namespace App\Libraries;

use chillerlan\QRCode\Data\QRMatrix;
use chillerlan\QRCode\Output\QRMarkupSVG;

class QRSvgRoundedFinder extends QRMarkupSVG
{
    protected function paths(): string
    {
        $this->options->connectPaths = true;
        $svg = parent::paths();
        $svg .= $this->getFinderPatterns();
        return $svg;
    }

    protected function moduleTransform(int $x, int $y, int $M_TYPE, int $M_TYPE_LAYER): ?string
    {
        if (
            !$this->matrix->isDark($M_TYPE)
            || $this->matrix->checkType($x, $y, QRMatrix::M_FINDER)
            || $this->matrix->checkType($x, $y, QRMatrix::M_FINDER_DOT)
        ) {
            return null;
        }
        return parent::moduleTransform($x, $y, $M_TYPE, $M_TYPE_LAYER);
    }

    protected function getFinderPatterns(): string
    {
        $qz  = $this->options->addQuietzone ? $this->options->quietzoneSize : 0;
        $pos = [
            [(0 + $qz), (0 + $qz)],
            [(0 + $qz), ($this->moduleCount - $qz - 7)],
            [($this->moduleCount - $qz - 7), (0 + $qz)],
        ];

        $path = 'M%1$s,%2$s m2,0 h3 q2,0 2,2 v3 q0,2 -2,2 h-3 q-2,0 -2,-2 v-3 q0,-2 2,-2z m0,1 q-1,0 -1,1 v3 '
              . 'q0,1 1,1 h3 q1,0 1,-1 v-3 q0,-1 -1,-1z m0,2.5 a1.5,1.5 0 1 0 3,0 a1.5,1.5 0 1 0 -3,0Z';

        $finder = [];
        foreach ($pos as [$ix, $iy]) {
            $finder[] = sprintf($path, $ix, $iy);
        }

        return sprintf(
            '%s<path class="%s" d="%s"/>',
            $this->options->eol,
            $this->getCssClass(QRMatrix::M_FINDER_DARK),
            implode(' ', $finder),
        );
    }
}

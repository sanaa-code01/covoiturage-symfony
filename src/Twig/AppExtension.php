<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class AppExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            // {{ 14700|mad }} → « 147,00 DH » (les prix sont stockés en centimes)
            new TwigFilter('mad', fn (?int $cents): string => null === $cents
                ? '—'
                : number_format($cents / 100, 2, ',', ' ').' DH'),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Cálculo simples de paginação.
 */
final class Paginator
{
    public readonly int $pages;
    public readonly int $page;

    public function __construct(public readonly int $total, public readonly int $perPage, int $requestedPage)
    {
        $this->pages = max(1, (int) ceil($total / max(1, $perPage)));
        $this->page = min(max(1, $requestedPage), $this->pages);
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function hasPages(): bool
    {
        return $this->pages > 1;
    }
}

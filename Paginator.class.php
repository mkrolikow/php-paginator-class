<?php
declare(strict_types=1);

final class Paginator
{
    public readonly int $totalItems;
    public readonly int $perPage;
    public readonly int $currentPage;
    public readonly int $totalPages;
    public readonly int $offset;

    private string $pageParam;

    public function __construct(
        int $totalItems,
        int $currentPage = 1,
        int $perPage = 20,
        string $pageParam = 'page'
    ) {
        $this->totalItems  = max(0, $totalItems);
        $this->perPage     = max(1, $perPage);
        $this->pageParam   = $pageParam;

        $this->totalPages  = max(1, (int)ceil($this->totalItems / $this->perPage));
        $this->currentPage = min(max(1, $currentPage), $this->totalPages);
        $this->offset      = ($this->currentPage - 1) * $this->perPage;
    }

    /** SQL: "LIMIT :limit OFFSET :offset" */
    public function limit(): int
    {
        return $this->perPage;
    }

    public function hasPrev(): bool
    {
        return $this->currentPage > 1;
    }

    public function hasNext(): bool
    {
        return $this->currentPage < $this->totalPages;
    }

    public function prevPage(): int
    {
        return max(1, $this->currentPage - 1);
    }

    public function nextPage(): int
    {
        return min($this->totalPages, $this->currentPage + 1);
    }

    /**
     * Zwraca tablicę elementów do wyświetlenia, np.:
     * [1, '…', 4, 5, 6, '…', 20]
     */
    public function window(int $radius = 2): array
    {
        $radius = max(0, $radius);

        if ($this->totalPages <= (2 * $radius + 5)) {
            return range(1, $this->totalPages);
        }

        $pages = [];

        $pages[] = 1;

        $start = max(2, $this->currentPage - $radius);
        $end   = min($this->totalPages - 1, $this->currentPage + $radius);

        if ($start > 2) {
            $pages[] = '…';
        }

        for ($i = $start; $i <= $end; $i++) {
            $pages[] = $i;
        }

        if ($end < $this->totalPages - 1) {
            $pages[] = '…';
        }

        $pages[] = $this->totalPages;

        return $pages;
    }

    /**
     * Buduje URL zachowując istniejące parametry GET.
     * $baseUrl np. "/users.php" albo aktualny skrypt.
     */
    public function urlForPage(int $page, string $baseUrl, array $query = []): string
    {
        $page = min(max(1, $page), $this->totalPages);

        // usuń page jeśli ktoś podał w query i ustaw poprawny
        unset($query[$this->pageParam]);
        $query[$this->pageParam] = $page;

        $qs = http_build_query($query);
        return $qs === '' ? $baseUrl : ($baseUrl . '?' . $qs);
    }

    /**
     * Prosty renderer HTML (Bootstrap-like bez zależności).
     * $query zwykle $_GET
     */
    public function render(string $baseUrl, array $query = [], int $radius = 2): string
    {
        if ($this->totalPages <= 1) {
            return '';
        }

        $items = $this->window($radius);

        $html = '<nav aria-label="Pagination"><ul class="pagination" style="display:flex;gap:6px;list-style:none;padding:0;">';

        // Prev
        if ($this->hasPrev()) {
            $href = htmlspecialchars($this->urlForPage($this->prevPage(), $baseUrl, $query), ENT_QUOTES);
            $html .= '<li><a href="'.$href.'" aria-label="Previous">«</a></li>';
        } else {
            $html .= '<li aria-disabled="true"><span>«</span></li>';
        }

        foreach ($items as $it) {
            if ($it === '…') {
                $html .= '<li aria-hidden="true"><span>…</span></li>';
                continue;
            }

            $page = (int)$it;
            if ($page === $this->currentPage) {
                $html .= '<li aria-current="page"><strong>'.$page.'</strong></li>';
            } else {
                $href = htmlspecialchars($this->urlForPage($page, $baseUrl, $query), ENT_QUOTES);
                $html .= '<li><a href="'.$href.'">'.$page.'</a></li>';
            }
        }

        // Next
        if ($this->hasNext()) {
            $href = htmlspecialchars($this->urlForPage($this->nextPage(), $baseUrl, $query), ENT_QUOTES);
            $html .= '<li><a href="'.$href.'" aria-label="Next">»</a></li>';
        } else {
            $html .= '<li aria-disabled="true"><span>»</span></li>';
        }

        $html .= '</ul></nav>';

        return $html;
    }
}

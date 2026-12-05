<?php
declare(strict_types=1);

function search_domain(mixed $domain): string
{
    return in_array($domain, ['software', 'hardware', 'video', 'audio'], true) ? $domain : '';
}

function collection_search(): void
{
    $q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
    $domain = search_domain($_GET['domain'] ?? null);
    $library = working_library();
    $groups = [];

    if ($q !== '') {
        $client = CoreEngineClient::forSession();
        $query = ['q' => $q, 'sort' => 'relevance', 'status' => 'all', 'per_page' => 8];
        if ($domain !== '') {
            $query['domain'] = $domain;
        }
        $scopes = $library === null ? ['other' => []] : [
            'current' => ['library_id' => (int) $library['id']],
            'other' => ['exclude_library_id' => (int) $library['id']],
        ];

        foreach ($scopes as $key => $scope) {
            $pageKey = $key . '_page';
            $page = max(1, (int) filter_var($_GET[$pageKey] ?? 1, FILTER_VALIDATE_INT,
                ['options' => ['max_range' => intdiv(PHP_INT_MAX, $query['per_page'])]]));
            [$body, $status] = $client->get('/items', $query + $scope + ['page' => $page]);
            $groups[$key] = [
                'heading' => $key === 'current' ? $library['name'] : 'Other libraries',
                'rows' => $status === 200 ? ($body['data'] ?? []) : [],
                'error' => $status !== 200,
                'previous' => $page > 1 ? $page - 1 : null,
                'next' => !empty($body['meta']['has_more']) ? $page + 1 : null,
            ];
        }

        if ($domain === '' || $domain === 'software') {
            [$body, $status] = $client->get('/titles', ['q' => $q]);
            $titles = $status === 200 ? ($body['data'] ?? []) : [];
            $groups['titles'] = [
                'heading' => 'Catalogue titles',
                'rows' => array_slice($titles, 0, 8),
                'error' => $status !== 200,
                'more' => count($titles) > 8,
            ];
        }
    }

    render('items/search', ['pageTitle' => 'Search', 'q' => $q, 'domain' => $domain, 'groups' => $groups]);
}

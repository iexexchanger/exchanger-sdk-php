<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Examples\Console;
use IEXExchanger\Sdk\Exchanger;
use IEXExchanger\Sdk\Input\OrderFilter;
use IEXExchanger\Sdk\Page;

require __DIR__.'/Console.php';

/**
 * Count orders using an opaque cursor and a three-page request budget.
 * When has_more remains true, persist the last cursor privately after processing
 * the page and resume with the same sort, filters and page size.
 */
Console::run(static function (Exchanger $client): array {
    $query = Page::cursor(
        perPage: 25,
        sort: '-id',
        filter: new OrderFilter(status: ['paid', 'completed']),
    );

    $pages = 0;
    $orders = 0;
    $more = false;
    foreach ($client->history->pages(3, $query) as $reply) {
        $pages++;
        $orders += count($reply->data);
        $more = $reply->meta->pagination->has_more ?? false;
        // Store the continuation cursor only after committing this page's rows.
    }

    return ['pages' => $pages, 'orders' => $orders, 'has_more' => $more];
});

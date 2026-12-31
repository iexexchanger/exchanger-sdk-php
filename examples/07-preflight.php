<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Examples\Console;
use IEXExchanger\Sdk\Exchanger;
use IEXExchanger\Sdk\Input\NewOrder;
use IEXExchanger\Sdk\Input\Quote;
use IEXExchanger\Sdk\Input\Route;

require __DIR__.'/Console.php';

/**
 * Request a fresh quote, attach its snapshot to the draft and check eligibility.
 * Inspect both flags and any missing field names or validation codes even on
 * HTTP success. This command never submits the draft or saves payment details.
 */
Console::run(static function (Exchanger $client): array {
    $pricing = new Quote(
        amount: Console::required('IEX_SDK_AMOUNT'),
        route: Route::id(Console::routeId()),
    );
    $preview = $client->exchange->quote($pricing);

    // Preserve the quote inputs and carry their snapshot into the draft.
    $draft = new NewOrder(
        quote: $pricing,
        incomeAccount: Console::optional('IEX_SDK_INCOME_ACCOUNT'),
        outcomeAccount: Console::optional('IEX_SDK_OUTCOME_ACCOUNT'),
        snapshot: $preview->data->snapshot,
    );
    $review = $client->exchange->preflight($draft)->data;

    $missing = [];
    foreach ($review->missingFields as $item) {
        $missing[] = $item->field;
    }
    $issues = [];
    foreach ($review->validationIssues as $issue) {
        $issues[] = ['field' => $issue->field, 'code' => $issue->code];
    }

    return [
        'allowed' => $review->allowed,
        'can_create_order' => $review->canCreateOrder,
        'missing_fields' => $missing,
        'validation_issues' => $issues,
    ];
});

<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Examples\Console;
use IEXExchanger\Sdk\Exchanger;
use IEXExchanger\Sdk\Input\Route;

require __DIR__.'/Console.php';

/**
 * Evaluate required fields using one optional answer from the same form group.
 * The input only changes the local preview. Refresh the definitions after
 * a route revision and recheck the draft before submitting an order.
 */
Console::run(static function (Exchanger $client): array {
    $key = Console::optional('IEX_SDK_FIELD_KEY');
    // An empty string can match a condition. Only an unset variable means no answer.
    $answer = getenv('IEX_SDK_FIELD_VALUE');
    if (($key === null) !== ($answer === false)) {
        Console::stop('Supply IEX_SDK_FIELD_KEY and IEX_SDK_FIELD_VALUE together.');
    }

    // Preserve option codes such as "007" and use this group's selections only.
    $selections = $key !== null && $answer !== false ? [$key => $answer] : [];
    $route = $client->catalog->capabilities(Route::id(Console::routeId()));
    $fields = [];
    foreach ($route->data->dynamicFields->directionFields ?? [] as $field) {
        $options = [];
        foreach ($field->options ?? [] as $option) {
            $options[] = ['value' => $option->value, 'label' => $option->label];
        }
        $fields[] = [
            'key' => $field->key,
            'required' => $field->isRequired($selections),
            'options' => $options,
        ];
    }

    return ['direction_fields' => $fields];
});

<?php

$defaultRanking = [
    'criteria' => ['grand', 'written', 'preliminary', 'age'],
    'fallback' => ['graduation', 'reg'],
];

return [
    'ranking' => [
        'general' => $defaultRanking,
        'technical' => $defaultRanking,
        'common' => [...$defaultRanking, 'gt_score' => 'higher_grand_total_general_on_tie'],
    ],
    'queue' => env('MERIT_QUEUE', 'imports'),
    'insert_chunk_size' => (int) env('MERIT_INSERT_CHUNK_SIZE', 1000),
    'page_size' => (int) env('MERIT_PAGE_SIZE', 100),
];

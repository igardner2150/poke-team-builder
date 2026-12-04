<?php
// GET  api/draft.php                      -> current draft state
// POST api/draft.php {"action":"pick","index":0..2}  -> adds that choice, returns the new state
require __DIR__ . '/../../src/bootstrap.php';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $body = read_json_body();
        if (($body['action'] ?? '') !== 'pick') {
            json_error('Unknown action.');
        }
        Draft::pick((int)($body['index'] ?? -1));
    }
    $view = Draft::view();
    if ($view === null) {
        json_error('No draft in progress. Pick a game to start one.', 404);
    }
    json_response(['ok' => true, 'draft' => $view]);
} catch (InvalidArgumentException | RuntimeException $e) {
    json_error($e->getMessage(), 409);
}

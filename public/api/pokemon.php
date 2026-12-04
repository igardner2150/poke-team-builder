<?php
// GET api/pokemon.php?id=6  -> card (types, abilities, base stats) + every move it can learn
require __DIR__ . '/../../src/bootstrap.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    json_error('Missing id.');
}
$card = Pokedex::card($id);
if ($card === null) {
    json_error('Pokémon not found.', 404);
}
header('Cache-Control: public, max-age=3600');
json_response(['ok' => true, 'pokemon' => $card, 'moves' => Pokedex::legalMoves($id)]);

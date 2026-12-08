<?php

use Illuminate\Support\Facades\DB;

it('has unaccent and pg_trgm extensions enabled in PostgreSQL', function () {
    $extensions = collect(DB::select("SELECT extname FROM pg_extension WHERE extname IN ('unaccent', 'pg_trgm')"))
        ->pluck('extname')
        ->all();

    expect($extensions)->toContain('unaccent', 'pg_trgm');
});

it('normalizes accented Spanish text via immutable_unaccent', function () {
    $result = DB::selectOne("SELECT immutable_unaccent('Nómina Pública y Contratación Ágil') AS normalized");

    expect($result->normalized)->toBe('Nomina Publica y Contratacion Agil');
});

it('supports pg_trgm word_similarity queries', function () {
    $result = DB::selectOne("SELECT word_similarity('gonzales', 'Contratos de González') AS score");

    expect((float) $result->score)->toBeGreaterThan(0.3);
});

it('provides doc_code_seq and loan_code_seq PostgreSQL sequences', function () {
    $doc1 = (int) DB::selectOne("SELECT nextval('doc_code_seq') AS val")->val;
    $doc2 = (int) DB::selectOne("SELECT nextval('doc_code_seq') AS val")->val;
    $loan1 = (int) DB::selectOne("SELECT nextval('loan_code_seq') AS val")->val;

    expect($doc2)->toBe($doc1 + 1);
    expect($loan1)->toBeGreaterThanOrEqual(1);
});

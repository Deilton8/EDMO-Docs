<?php

declare(strict_types=1);

/**
 * Testes unitários sem dependências:  php tests/run.php
 * (Não precisam de base de dados nem de servidor.)
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Exceptions\HttpException;
use App\Core\Exceptions\ValidationException;
use App\Core\Http\Router;
use App\Core\Validator;
use App\Modules\Documents\Services\DocumentTotals;
use App\Modules\Documents\Services\FormParser;
use App\Support\Format;
use App\Support\Money;
use App\Support\NumberToWords;
use App\Support\Paginator;

$passed = 0;
$failed = [];

function test(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
    } catch (Throwable $e) {
        $failed[] = $name . ' → ' . $e->getMessage();
    }
}

function same(mixed $expected, mixed $actual, string $note = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(sprintf('esperado %s, obtido %s %s', var_export($expected, true), var_export($actual, true), $note));
    }
}

function throws(string $class, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e instanceof $class) {
            return;
        }
        throw new RuntimeException("esperava {$class}, obteve " . $e::class);
    }
    throw new RuntimeException("esperava {$class}, nada foi lançado");
}

// ---------------------------------------------------------------- Money
foreach ([
    ['1.234,56', 123456], ['1234,56', 123456], ['1234.56', 123456], ['1.234', 123400], ['1.234.567', 123456700],
    ['12.5', 1250], ['0,005', 1], ['0,004', 0], ['10', 1000], [' 1 234,5 ', 123450], ['0', 0], ['99999999,99', 9999999999],
] as [$text, $cents]) {
    test("Money::parse({$text})", fn () => same($cents, Money::parse($text)));
}
foreach (['', 'abc', '1,2,3', '-5', '1e5', '12abc', '999999999999999', null, []] as $invalid) {
    test('Money::parse inválido ' . json_encode($invalid), fn () => same(null, Money::parse($invalid)));
}
test('Money::format', function (): void {
    same('0,00', Money::format(0));
    same('0,05', Money::format(5));
    same('1.234,56', Money::format(123456));
    same('1.000.000,00', Money::format(100000000));
    same('-1,50', Money::format(-150));
});
test('Money quantidade', function (): void {
    same(1500, Money::parseQuantity('1,5'));
    same('1,5', Money::formatQuantity(1500));
    same('2', Money::formatQuantity(2000));
    same('0,25', Money::formatQuantity(250));
    same('1.250', Money::formatQuantity(1_250_000));
});
test('Money ida e volta com a base de dados', function (): void {
    same('1234.50', Money::toDb(123450));
    same(123450, Money::fromDb('1234.50'));
    same(5, Money::fromDb('0.05'));
    same(0, Money::fromDb(null));
    same('12.500', Money::quantityToDb(12500));
    same(1500, Money::quantityFromDb('1.500'));
});
test('Money::lineTotal arredonda meio para cima, sem floats', function (): void {
    same(300000, Money::lineTotal(2000, 150000));   // 2 × 1.500,00
    same(15000, Money::lineTotal(1500, 10000));     // 1,5 × 100,00
    same(333, Money::lineTotal(1000, 333));
    same(1, Money::lineTotal(1, 500));              // 0,001 × 5,00 = 0,005 → 0,01
    same(0, Money::lineTotal(1, 499));
});
test('Money: limites máximos não estouram inteiros de 64 bits', function (): void {
    $line = Money::lineTotal(Money::MAX_QUANTITY_MILLI, Money::MAX_PRICE_CENTS);
    same(true, $line > 0 && $line < 10 ** 15);
});
test('Money::percentOf (IVA)', function (): void {
    same(52800, Money::percentOf(330000, 1600));
    same(16, Money::percentOf(100, 1600));
    same(0, Money::percentOf(100, 0));
    same(0, Money::percentOf(3, 1600));             // 0,48 centavo → 0
    same(1, Money::percentOf(5, 1600));             // 0,80 centavo → 1
});
test('Money::parseRate', function (): void {
    same(1600, Money::parseRate('16'));
    same(1650, Money::parseRate('16,5'));
    same(10000, Money::parseRate('100'));
    same(null, Money::parseRate('101'));
    same('16,00', Money::formatRate(1600));
    same('7,50', Money::formatRate(750));
});

// ---------------------------------------------------------------- Valor por extenso
foreach ([
    [0, 'Zero meticais'], [1, 'Um centavo'], [100, 'Um metical'], [101, 'Um metical e um centavo'],
    [200, 'Dois meticais'], [1500, 'Quinze meticais'], [2000, 'Vinte meticais'], [10000, 'Cem meticais'],
    [10100, 'Cento e um meticais'], [11600, 'Cento e dezasseis meticais'],
    [100000, 'Mil meticais'], [100100, 'Mil e um meticais'], [110000, 'Mil e cem meticais'], [111000, 'Mil cento e dez meticais'],
    [120000, 'Mil e duzentos meticais'], [116000, 'Mil cento e sessenta meticais'],
    [123456, 'Mil duzentos e trinta e quatro meticais e cinquenta e seis centavos'],
    [202000, 'Dois mil e vinte meticais'], [1234500, 'Doze mil trezentos e quarenta e cinco meticais'],
    [10000000, 'Cem mil meticais'], [100000000, 'Um milhão de meticais'], [200000000, 'Dois milhões de meticais'],
    [150000000, 'Um milhão e quinhentos mil meticais'], [100000100, 'Um milhão e um meticais'],
    [100100000, 'Um milhão e mil meticais'],
    [123456789, 'Um milhão, duzentos e trinta e quatro mil quinhentos e sessenta e sete meticais e oitenta e nove centavos'],
    [100000000000, 'Mil milhões de meticais'], [95, 'Noventa e cinco centavos'],
] as [$cents, $expected]) {
    test("Extenso de {$cents} centavos", fn () => same($expected, NumberToWords::currency($cents)));
}
test('Extenso acima do limite devolve vazio', fn () => same('', NumberToWords::currency((NumberToWords::MAX + 1) * 100)));

// ---------------------------------------------------------------- Totais
test('Totais da factura (regra original: base = subtotal − descontos)', function (): void {
    $t = DocumentTotals::compute([['line_total' => 300000], ['line_total' => 25050], ['line_total' => 15000]], 10050, 0, 1600);
    same(340050, $t['subtotal']);
    same(330000, $t['tax_base']);
    same(52800, $t['vat_amount']);
    same(382800, $t['total']);
});
test('Totais: descontos maiores que o subtotal nunca dão base negativa', function (): void {
    $t = DocumentTotals::compute([['line_total' => 1000]], 5000, 0, 1600);
    same(0, $t['tax_base']);
    same(0, $t['total']);
});
test('Totais do recibo (sem descontos): total = SUB + IVA', function (): void {
    $t = DocumentTotals::compute([['line_total' => 100000]], 0, 0, 1600);
    same(116000, $t['total']);
});

// ---------------------------------------------------------------- FormParser
test('FormParser: itens ignora linha em branco e calcula totais', function (): void {
    $form = new FormParser([
        'item_description' => ['Serviço', '', 'Peça'], 'item_quantity' => ['2', '1', '1,5'], 'item_unit' => ['', '', ''], 'item_price' => ['1.500,00', '', '100'],
    ]);
    $items = $form->items(true, false);
    same(2, count($items));
    same(300000, $items[0]['line_total']);
    same(15000, $items[1]['line_total']);
    same(false, $form->hasErrors());
});
test('FormParser: erros por linha', function (): void {
    $form = new FormParser(['item_description' => ['', 'A', 'B'], 'item_quantity' => ['1', '0', 'x'], 'item_price' => ['10', '10', '10']]);
    $form->items(true, false);
    throws(ValidationException::class, fn () => $form->throwIfFailed());
});
test('FormParser: datas, taxas e escolhas', function (): void {
    $form = new FormParser(['d' => '2026-02-30', 'ok' => '2026-02-28', 'r' => '150', 'c' => 'Hack']);
    same(null, $form->date('d', 'a data'));
    same('2026-02-28', $form->date('ok', 'a data'));
    same(1600, $form->rate('r', 'IVA', 1600));
    same('Numerário', $form->choice('c', ['M-Pesa'], 'Numerário', 'Forma'));
    same(true, $form->hasErrors());
});
test('FormParser: remove caracteres de controlo e normaliza espaços', function (): void {
    $form = new FormParser(['n' => "  Cliente\x00   \t  Lda  "]);
    same('Cliente Lda', $form->text('n', 50, 'o nome'));
});
test('FormParser: campos extra só com rótulo e valor', function (): void {
    $form = new FormParser(['e_label' => ['Nr. PO', '', 'Só rótulo'], 'e_value' => ['77', 'x', '']]);
    same([['label' => 'Nr. PO', 'value' => '77']], $form->extras('e'));
});

// ---------------------------------------------------------------- Validator
test('Validator: regras básicas', function (): void {
    $v = Validator::make(
        ['name' => '', 'email' => 'mau', 'role' => 'x', 'date' => '2026-13-01'],
        ['name' => 'required|string|max:5', 'email' => 'required|email', 'role' => 'in:a,b', 'date' => 'date']
    );
    same(true, $v->fails());
    same(['name', 'email', 'role', 'date'], array_keys($v->errors()));
});
test('Validator: campo opcional vazio passa e valida limpo', function (): void {
    $v = Validator::make(['email' => ''], ['email' => 'email|max:10']);
    same(false, $v->fails());
    same('', $v->validated()['email']);
});
test('Validator: Closure e confirmação', function (): void {
    $v = Validator::make(['p' => 'abc', 'p_confirmation' => 'abd'], ['p' => ['required', 'confirmed']]);
    same(true, $v->fails());
    $v = Validator::make(['x' => '1'], ['x' => [fn ($val): ?string => 'sempre erro']]);
    same('sempre erro', $v->errors()['x'][0]);
});
test('Validator::validate lança ValidationException', fn () => throws(ValidationException::class, fn () => Validator::validate([], ['a' => 'required'])));

// ---------------------------------------------------------------- Router
test('Router: parâmetros, métodos e 404/405', function (): void {
    $router = new Router();
    $router->get('/facturas/{id}', ['C', 'show'])->name('f.show');
    $router->post('/facturas/{id}', ['C', 'update']);
    $router->get('/facturas/nova', ['C', 'create']);
    $router->group(['prefix' => '/admin', 'middleware' => ['auth']], function (Router $r): void {
        $r->get('/x/{slug}', ['C', 'slug']);
    });

    [$route, $params] = $router->resolve('GET', '/facturas/42');
    same('show', $route->action()[1]);
    same(['id' => '42'], $params);
    [$route] = $router->resolve('GET', '/facturas/nova');
    same('create', $route->action()[1]);
    [$route, $params] = $router->resolve('GET', '/admin/x/abc-1');
    same(['auth'], $route->middleware());
    same(['slug' => 'abc-1'], $params);
    same('/facturas/7', $router->path('f.show', ['id' => 7]));
    throws(HttpException::class, fn () => $router->resolve('GET', '/nada'));
    try {
        $router->resolve('DELETE', '/facturas/1');
    } catch (HttpException $e) {
        same(405, $e->status());
    }
    throws(HttpException::class, fn () => $router->resolve('GET', '/facturas/abc'));
});

// ---------------------------------------------------------------- Outros
test('Paginator', function (): void {
    $p = new Paginator(31, 15, 99);
    same(3, $p->pages);
    same(3, $p->page);
    same(30, $p->offset());
    same(1, (new Paginator(0, 15, 1))->pages);
});
test('Format', function (): void {
    same('07/03/2026', Format::date('2026-03-07'));
    same('07/03/2026 14:05', Format::dateTime('2026-03-07 14:05:09'));
    same('', Format::date(null));
    same('2026-04-06', Format::addDays('2026-03-07', 30));
    same('Mil', Format::ucfirst('mil'));
    same('Ação', Format::ucfirst('ação'));
});
test('e() escapa HTML', fn () => same('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', e('<script>alert("x")</script>')));

// ---------------------------------------------------------------- Resultado
echo "\nTestes unitários: {$passed} passaram, " . count($failed) . " falharam\n";
foreach ($failed as $f) {
    echo "  ✘ {$f}\n";
}
exit($failed === [] ? 0 : 1);

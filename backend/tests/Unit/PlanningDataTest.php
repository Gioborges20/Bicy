<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Confere os JSONs de database/data com o documento "Layout dos Arquivos JSON". */
class PlanningDataTest extends TestCase
{
    private array $data = [];

    protected function setUp(): void
    {
        foreach (['produtos', 'materiais', 'estrutura_produtos', 'estoque', 'recursos', 'pedidos', 'ordens_producao'] as $name) {
            $this->data[$name] = json_decode(file_get_contents(__DIR__."/../../database/data/$name.json"), true, flags: JSON_THROW_ON_ERROR);
        }
    }

    public function test_fields_codes_and_domains_follow_the_layout(): void
    {
        $fields = [
            'produtos' => 'codigo descricao unidade_medida lote_minimo ativo roteiro',
            'materiais' => 'codigo descricao tipo unidade_medida prazo_reposicao_dias',
            'estrutura_produtos' => 'produto componentes',
            'estoque' => 'material quantidade_disponivel quantidade_reservada estoque_minimo data_atualizacao',
            'recursos' => 'codigo descricao tipo capacidade_horas_dia status',
            'pedidos' => 'numero cliente produto quantidade data_pedido data_entrega prioridade status',
            'ordens_producao' => 'numero produto pedido prioridade sequencia_programacao quantidade_planejada quantidade_produzida data_emissao data_inicio_prevista data_fim_prevista data_conclusao status observacao',
        ];
        foreach ($fields as $file => $expected) {
            foreach ($this->data[$file] as $row) {
                $this->assertSame(explode(' ', $expected), array_keys($row), $file);
            }
        }

        foreach ([['produtos', 'codigo', 'P\d{3}'], ['materiais', 'codigo', 'M\d{3}'], ['recursos', 'codigo', 'R\d{2}'], ['pedidos', 'numero', 'PED-\d{4}'], ['ordens_producao', 'numero', 'OP-\d{4}'], ['estrutura_produtos', 'produto', 'P\d{3}'], ['estoque', 'material', 'M\d{3}']] as [$file, $key, $pattern]) {
            $codes = array_column($this->data[$file], $key);
            $this->assertSame($codes, array_unique($codes), $file);
            foreach ($codes as $code) {
                $this->assertMatchesRegularExpression("/^$pattern$/", $code);
            }
        }

        $this->assertDomain('produtos', 'unidade_medida', ['UN', 'CJ', 'KG', 'M', 'L']);
        $this->assertDomain('materiais', 'unidade_medida', ['UN', 'KG', 'G', 'M', 'M2', 'L']);
        $this->assertDomain('pedidos', 'prioridade', ['alta', 'normal', 'baixa']);
        $this->assertDomain('ordens_producao', 'prioridade', ['alta', 'normal', 'baixa']);

        // Todos os valores presentes, e nenhum fora do domínio.
        $this->assertAllValues('materiais', 'tipo', ['materia_prima', 'componente', 'embalagem']);
        $this->assertAllValues('pedidos', 'status', ['pendente', 'em_producao', 'atendido', 'cancelado']);
        $this->assertAllValues('ordens_producao', 'status', ['planejada', 'liberada', 'em_producao', 'concluida', 'cancelada']);
        $this->assertDomain('recursos', 'tipo', ['maquina', 'posto_manual', 'equipe']);
        $this->assertDomain('recursos', 'status', ['disponivel', 'manutencao', 'inativo']);
        $this->assertContains('manutencao', array_column($this->data['recursos'], 'status'));
    }

    public function test_products_structure_and_stock_are_consistent(): void
    {
        $products = array_column($this->data['produtos'], null, 'codigo');
        $materials = array_column($this->data['materiais'], 'codigo');
        $resources = array_column($this->data['recursos'], 'codigo');

        $this->assertGreaterThanOrEqual(3, count($products));
        $this->assertGreaterThanOrEqual(10, count($materials));
        $this->assertGreaterThanOrEqual(3, count($resources));
        $this->assertGreaterThanOrEqual(2, max(array_map(fn ($p) => count($p['roteiro']), $products)));

        foreach ($products as $product) {
            $this->assertGreaterThanOrEqual(1, $product['lote_minimo']);
            $this->assertSame(range(1, count($product['roteiro'])), array_column($product['roteiro'], 'sequencia'));
            foreach ($product['roteiro'] as $step) {
                $this->assertContains($step['recurso'], $resources);
                $this->assertGreaterThan(0, $step['tempo_unitario_min']);
            }
        }

        $this->assertEqualsCanonicalizing(array_keys($products), array_column($this->data['estrutura_produtos'], 'produto'));
        $uses = [];
        foreach ($this->data['estrutura_produtos'] as $structure) {
            $used = array_column($structure['componentes'], 'material');
            $this->assertGreaterThanOrEqual(3, count($used));
            $this->assertSame($used, array_unique($used));
            $this->assertEmpty(array_diff($used, $materials));
            foreach ($structure['componentes'] as $component) {
                $this->assertGreaterThan(0, $component['quantidade']);
                $this->assertTrue($component['perda_percentual'] >= 0 && $component['perda_percentual'] <= 100);
            }
            $uses = [...$uses, ...$used];
        }
        $this->assertGreaterThanOrEqual(2, max(array_count_values($uses)));

        $this->assertEqualsCanonicalizing($materials, array_column($this->data['estoque'], 'material'));
        foreach ($this->data['estoque'] as $stock) {
            $this->assertTrue($stock['quantidade_reservada'] >= 0 && $stock['quantidade_reservada'] <= $stock['quantidade_disponivel']);
            $this->assertGreaterThanOrEqual(0, $stock['estoque_minimo']);
        }
        $this->assertNotEmpty(array_filter($this->data['estoque'], fn ($s) => $s['quantidade_disponivel'] < $s['estoque_minimo']));
        $this->assertGreaterThan(0, max(array_column($this->data['estoque'], 'quantidade_reservada')));
    }

    public function test_requests_and_production_orders_are_consistent(): void
    {
        $products = array_column($this->data['produtos'], null, 'codigo');
        $requests = array_column($this->data['pedidos'], null, 'numero');
        $orders = $this->data['ordens_producao'];

        $this->assertGreaterThanOrEqual(8, count($requests));
        $this->assertGreaterThanOrEqual(5, count($orders));

        foreach ($requests as $number => $request) {
            $this->assertTrue($products[$request['produto']]['ativo']);
            $this->assertGreaterThan(0, $request['quantidade']);
            $this->assertGreaterThanOrEqual($request['data_pedido'], $request['data_entrega']);
            if (in_array($request['status'], ['em_producao', 'atendido'])) {
                $this->assertContains($number, array_column($orders, 'pedido'), "$number sem ordem vinculada");
            }
        }

        $openPositions = [];
        $divergent = $forStock = false;
        foreach ($orders as $order) {
            $this->assertArrayHasKey($order['produto'], $products);
            if ($order['pedido'] !== null) {
                $this->assertArrayHasKey($order['pedido'], $requests);
                $this->assertSame($requests[$order['pedido']]['produto'], $order['produto']);
            }
            $this->assertGreaterThanOrEqual($products[$order['produto']]['lote_minimo'], $order['quantidade_planejada']);
            $this->assertGreaterThanOrEqual(0, $order['quantidade_produzida']);
            $this->assertGreaterThanOrEqual($order['data_emissao'], $order['data_inicio_prevista']);
            $this->assertGreaterThanOrEqual($order['data_inicio_prevista'], $order['data_fim_prevista']);
            $this->assertSame($order['status'] === 'concluida', $order['data_conclusao'] !== null);
            if ($order['status'] === 'concluida') {
                $this->assertGreaterThan(0, $order['quantidade_produzida']);
            }
            if (in_array($order['status'], ['planejada', 'liberada'])) {
                $this->assertSame(0, $order['quantidade_produzida']);
            }
            if (! in_array($order['status'], ['concluida', 'cancelada'])) {
                $openPositions[] = $order['sequencia_programacao'];
            }
            $divergent = $divergent || ($order['status'] === 'concluida' && $order['quantidade_produzida'] !== $order['quantidade_planejada']);
            $forStock = $forStock || $order['pedido'] === null;
        }
        $this->assertSame($openPositions, array_unique($openPositions));
        $this->assertTrue($divergent && $forStock);
    }

    public function test_dates_fit_in_three_months(): void
    {
        $dates = [];
        array_walk_recursive($this->data, function ($value) use (&$dates) {
            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                $dates[] = $value;
            }
        });

        $this->assertLessThanOrEqual(92, (new \DateTime(min($dates)))->diff(new \DateTime(max($dates)))->days);
    }

    public function test_there_is_a_feasible_pending_request_and_one_with_shortage(): void
    {
        $structures = array_column($this->data['estrutura_produtos'], 'componentes', 'produto');
        $stock = array_column($this->data['estoque'], null, 'material');
        $results = [];

        foreach ($this->data['pedidos'] as $request) {
            // Pedidos pendentes que já têm ordem liberada já têm material reservado.
            if ($request['status'] !== 'pendente' || in_array($request['numero'], array_column($this->data['ordens_producao'], 'pedido'))) {
                continue;
            }
            $missing = array_filter($structures[$request['produto']], function ($component) use ($request, $stock) {
                $need = $request['quantidade'] * $component['quantidade'] * (1 + ($component['perda_percentual'] ?? 0) / 100);
                $free = $stock[$component['material']]['quantidade_disponivel'] - $stock[$component['material']]['quantidade_reservada'];

                return $need > $free;
            });
            $results[$request['numero']] = array_values(array_column($missing, 'material'));
        }

        $this->assertSame(['PED-0005' => [], 'PED-0006' => ['M006']], $results);
    }

    /** Arquivo próprio do grupo, fora do layout: cada produto fica em exatamente uma linha. */
    public function test_each_product_belongs_to_exactly_one_line(): void
    {
        $lines = json_decode(file_get_contents(__DIR__.'/../../database/data/linhas_producao.json'), true, flags: JSON_THROW_ON_ERROR);

        $this->assertEqualsCanonicalizing(
            array_column($this->data['produtos'], 'codigo'),
            array_merge(...array_column($lines, 'produtos')),
        );
    }

    private function assertDomain(string $file, string $field, array $allowed): void
    {
        $this->assertEmpty(array_diff(array_column($this->data[$file], $field), $allowed), "$file.$field");
    }

    private function assertAllValues(string $file, string $field, array $expected): void
    {
        $this->assertEqualsCanonicalizing($expected, array_values(array_unique(array_column($this->data[$file], $field))), "$file.$field");
    }
}

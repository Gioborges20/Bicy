"""Valida os sete JSONs contra as regras do documento 'Layout dos Arquivos JSON'.
Uso: python3 validar_dados.py [pasta_dos_json]   (padrão: backend/database/data)"""
import json, re, sys
from datetime import date

pasta = sys.argv[1] if len(sys.argv) > 1 else 'backend/database/data'
L = lambda n: json.load(open(f'{pasta}/{n}.json', encoding='utf-8'))
prod, mat, est_p, est, rec, ped, ops = (L(n) for n in
    ['produtos','materiais','estrutura_produtos','estoque','recursos','pedidos','ordens_producao'])
erros = []
def ok(cond, msg):
    if not cond: erros.append(msg)

def unicos(lista, campo, nome):
    v = [x[campo] for x in lista]; ok(len(v) == len(set(v)), f'{nome}: {campo} repetido')

for lista, campo, nome, rx in [(prod,'codigo','produtos',r'^P\d{3}$'),(mat,'codigo','materiais',r'^M\d{3}$'),
        (rec,'codigo','recursos',r'^R\d{2}$'),(ped,'numero','pedidos',r'^PED-\d{4}$'),(ops,'numero','ordens',r'^OP-\d{4}$')]:
    unicos(lista, campo, nome)
    for x in lista: ok(re.match(rx, x[campo]), f'{nome}: formato inválido {x[campo]}')

P = {p['codigo']: p for p in prod}; M = {m['codigo'] for m in mat}; R = {r['codigo'] for r in rec}
PED = {p['numero']: p for p in ped}
d = date.fromisoformat

# volume mínimo
ok(len(prod) >= 3, 'mínimo 3 produtos'); ok(len(mat) >= 10, 'mínimo 10 materiais')
ok(len(rec) >= 3, 'mínimo 3 recursos'); ok(len(ped) >= 8, 'mínimo 8 pedidos'); ok(len(ops) >= 5, 'mínimo 5 ordens')
ok(any(len(p['roteiro']) >= 2 for p in prod), 'um produto com roteiro de 2+ etapas')
ok({m['tipo'] for m in mat} == {'materia_prima','componente','embalagem'}, 'um material de cada tipo')
ok(any(r['status'] == 'manutencao' for r in rec), 'um recurso em manutenção')
ok({p['status'] for p in ped} == {'pendente','em_producao','atendido','cancelado'}, 'todos os status de pedido')
ok({o['status'] for o in ops} == {'planejada','liberada','em_producao','concluida','cancelada'}, 'todos os status de ordem')
ok(any(o['status'] == 'concluida' and o['quantidade_produzida'] != o['quantidade_planejada'] for o in ops), 'ordem concluída com produzido != planejado')
ok(any(o['pedido'] is None for o in ops), 'ordem para estoque')

# estrutura e estoque: exatamente um registro por produto/material
ok(sorted(e['produto'] for e in est_p) == sorted(P), 'um registro de estrutura por produto')
ok(sorted(e['material'] for e in est) == sorted(M), 'um registro de estoque por material')
uso = {}
for e in est_p:
    ok(len(e['componentes']) >= 3, f"{e['produto']}: 3+ componentes")
    ms = [c['material'] for c in e['componentes']]; ok(len(ms) == len(set(ms)), f"{e['produto']}: material repetido")
    for c in e['componentes']:
        ok(c['material'] in M, f"material inexistente {c['material']}"); ok(c['quantidade'] > 0, 'quantidade > 0')
        ok(c.get('perda_percentual') is None or 0 <= c['perda_percentual'] <= 100, 'perda 0-100')
        uso.setdefault(c['material'], set()).add(e['produto'])
ok(any(len(v) >= 2 for v in uso.values()), 'material usado por 2+ produtos')
for e in est:
    ok(0 <= e['quantidade_reservada'] <= e['quantidade_disponivel'], f"{e['material']}: reservado > disponível")
ok(any(e['quantidade_disponivel'] < e['estoque_minimo'] for e in est), 'material abaixo do mínimo')
ok(any(e['quantidade_reservada'] > 0 for e in est), 'material com reserva')

for p in prod:
    seq = [r['sequencia'] for r in p['roteiro']]; ok(seq == list(range(1, len(seq)+1)), f"{p['codigo']}: sequência do roteiro")
    for r in p['roteiro']: ok(r['recurso'] in R and r['tempo_unitario_min'] > 0, f"{p['codigo']}: roteiro inválido")
for p in ped:
    ok(p['produto'] in P and P[p['produto']]['ativo'], f"{p['numero']}: produto inexistente/inativo")
    ok(p['quantidade'] > 0 and d(p['data_entrega']) >= d(p['data_pedido']), f"{p['numero']}: quantidade/datas")
abertas = [o for o in ops if o['status'] in ('planejada','liberada','em_producao')]
ok(len({o['sequencia_programacao'] for o in abertas}) == len(abertas), 'sequência única entre ordens abertas')
for o in ops:
    n = o['numero']; ok(o['produto'] in P, f'{n}: produto inexistente')
    ok(o['produto'] not in P or o['quantidade_planejada'] >= P[o['produto']]['lote_minimo'], f'{n}: abaixo do lote mínimo')
    ok(d(o['data_inicio_prevista']) >= d(o['data_emissao']) and d(o['data_fim_prevista']) >= d(o['data_inicio_prevista']), f'{n}: datas')
    if o['pedido']:
        ok(o['pedido'] in PED, f'{n}: pedido inexistente')
        ok(o['pedido'] not in PED or PED[o['pedido']]['produto'] == o['produto'], f'{n}: produto diferente do pedido')
    if o['status'] == 'concluida':
        ok(o['data_conclusao'] and o['quantidade_produzida'] > 0, f'{n}: concluída sem conclusão/produção')
    else: ok(o['data_conclusao'] is None, f'{n}: data_conclusao só para concluída')
    if o['status'] in ('planejada','liberada'): ok(o['quantidade_produzida'] == 0, f'{n}: produzido deve ser 0')
for p in ped:
    if p['status'] in ('em_producao','atendido'):
        ok(any(o['pedido'] == p['numero'] for o in ops), f"{p['numero']}: sem ordem vinculada")
datas = [d(x) for p in ped for x in (p['data_pedido'], p['data_entrega'])] + [d(x['data_atualizacao']) for x in est]
ok((max(datas) - min(datas)).days <= 92, 'datas fora de uma janela de 3 meses')

# verificação de faltas dos pedidos pendentes (por prazo, consumindo o saldo livre)
livre = {e['material']: e['quantidade_disponivel'] - e['quantidade_reservada'] for e in est}
E = {e['produto']: e['componentes'] for e in est_p}
print('\nVerificação dos pedidos pendentes (em ordem de prazo):')
for p in sorted((p for p in ped if p['status'] == 'pendente'), key=lambda p: p['data_entrega']):
    nec = {c['material']: p['quantidade']*c['quantidade']*(1+(c.get('perda_percentual') or 0)/100) for c in E.get(p['produto'], [])}
    falta = {m: round(q - livre.get(m, 0), 2) for m, q in nec.items() if q > livre.get(m, 0) + 1e-9}
    print(f"  {p['numero']} ({p['produto']} x{p['quantidade']}, prazo {p['data_entrega']}):", 'ATENDÍVEL' if not falta else f'FALTA {falta}')
    if not falta:
        for m, q in nec.items(): livre[m] = livre.get(m, 0) - q
print('\n' + ('OK: todas as regras atendidas.' if not erros else 'ERROS:\n- ' + '\n- '.join(erros)))
sys.exit(1 if erros else 0)

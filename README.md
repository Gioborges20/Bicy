# Giro

# Resumo do projeto: sistema de PCP para fábrica de bicicletas

Disciplina: Análise e Projeto de Sistemas (Prof. Rafael Peiter), Ciência da Computação, UNISC.
Foco deste documento: **Entrega 1 (10/11/2026), estudo de caso**.

> Nome da empresa: Giro Flow | Nome do sistema: GiroDash | Integrantes: Anna Luiza Schmitt, Érika Silveira Watte, Geórgia Gonçalves da Rosa, Giovana Borges, Natália Maria Keller e Vinícios Alex de Azeredo.

---

## 1. Ideia do projeto

Uma fábrica de bicicletas recebe pedidos de lojas e distribuidores, mas hoje controla pedidos, estoque e produção em planilhas separadas. Ninguém sabe com rapidez **o que, quanto e quando produzir**, nem se o pedido sai no prazo.

O sistema de **PCP (Planejamento e Controle da Produção)** junta essas informações e responde a quatro perguntas:

| Pergunta | Como o sistema responde |
|---|---|
| O que produzir? | Consulta dos pedidos pendentes |
| Quanto material preciso? | Estrutura do produto e cálculo de necessidades |
| Tenho material? | Comparação com o estoque, apontando faltas |
| Dá para entregar no prazo? | Ordens de produção, programação e controle de prazos |

Importante: o projeto **não é um sistema de vendas**. Os pedidos são só o ponto de partida da produção.

```mermaid
flowchart LR
    A["Pedidos<br/>de clientes"] --> B["Estrutura<br/>do produto"]
    B --> C["Cálculo de<br/>necessidades"]
    C --> D{"Estoque<br/>cobre?"}
    D -->|Sim| E["Ordem de<br/>produção"]
    D -->|Não| F["Alerta de falta<br/>de material"]
    E --> G["Programação e<br/>sequenciamento"]
    G --> H["Acompanhamento<br/>e prazos"]
    H --> I["Visão geral<br/>do PCP"]
```

---

## 2. Metodologia de gestão: Kanban (sem sprints)

O trabalho flui continuamente por um quadro no Jira, e o controle vem do **limite de itens em andamento (WIP)**, não de ciclos fixos.

```mermaid
flowchart LR
    B["Backlog"] --> T["A fazer"] --> E["Em andamento<br/>(WIP limitado)"] --> R["Em revisão<br/>(PR aberto)"] --> X["Em teste"] --> C["Concluído"]
```

| Regra | Definição |
|---|---|
| Limite de WIP | 1 a 2 itens por pessoa em "Em andamento" e "Em revisão" |
| Backlog priorizado | O topo da lista entra primeiro quando abre vaga no fluxo |
| Definição de pronto | Código revisado em PR, testes passando e documentação atualizada |
| Documentação como cartão | Documentos e protótipos têm o mesmo peso que o código no quadro |
| Métricas | Diagrama de fluxo cumulativo e tempo de ciclo, gerados pelo Jira |
| Marcos de checagem | Alinhados às três entregas da disciplina (10/11, 17/11 e 01/12) |

### Riscos acompanhados

| Risco | Probabilidade | Resposta |
|---|---|---|
| Prazo curto até as entregas | Alta | Priorizar funcionalidades e congelar escopo antes do fim |
| JSONs inconsistentes entre si | Média | Script ou checklist de validação das referências |
| Alterações na programação perdidas ao reiniciar | Média | Gravar no MySQL; a carga dos JSONs não sobrescreve alterações |
| Ambiente que só funciona em uma máquina | Média | Docker e README testado em máquina limpa |
| Jira alimentado só no final | Média | Atualizar cartões continuamente (vale 2 pontos) |
| Escopo crescer demais | Média | Linha de produção (extra) só se o restante estiver em dia |

---

## 3. Entrega 1 (10/11/2026): o que a especificação exige

```mermaid
flowchart TB
    D["Documento de<br/>estudo de caso"] --> I1["Nome da empresa"]
    D --> I2["Nome do sistema"]
    D --> I3["Contexto da empresa"]
    D --> I4["Ferramentas e tecnologias"]
    D --> I5["Ferramentas de gerenciamento"]
    D --> I6["Uso de IA"]
    D --> I7["Apresentação em aula"]
```

| Item exigido | Situação | Observação |
|---|---|---|
| Nome da empresa | A definir | Opções: Pampa Cycles, Guri Bikes, Velocità Bikes, Roda Viva Bikes |
| Nome do sistema | A definir | Opções: PCP Bike, Cadência, Giro, SincroProd (diferente do nome da empresa) |
| Contexto da empresa | Em escrita | Ver seção 4 |
| Ferramentas e tecnologias | Definido | Ver seção 5 |
| Ferramentas de gerenciamento | Definido | Jira em Kanban, ver seção 2 |
| Seção **Uso de IA** | A preencher | Ver seção 6 |
| Apresentação do documento | Pendente | Ensaiar em grupo |

**Fora da Entrega 1** (não é exigido agora): os 7 arquivos JSON, protótipos, código, UML e DER. UML e DER são boas práticas opcionais, não exigências da especificação.

---

## 4. Contexto da empresa (conteúdo do estudo de caso)

### 4.1 Perfil
- **Segmento:** indústria de bicicletas
- **Porte e localização:** `[definir, ex.: média indústria no RS]`
- **Clientes:** lojas de bicicleta, redes de varejo e distribuidores

### 4.2 Produtos (3 a 4 modelos)
| Produto | Descrição |
|---|---|
| Bicicleta urbana | Uso diário na cidade |
| Mountain bike | Uso off-road |
| Bicicleta infantil | Aro menor, mais simples |
| Kit de rodas (opcional) | Conjunto de rodas vendido separado |

### 4.3 Componentes e materiais

```mermaid
flowchart LR
    MP["Matéria-prima<br/>tubo de alumínio,<br/>tinta em pó"] --> P["Produto<br/>acabado"]
    CP["Componentes<br/>guidão, selim, pneu,<br/>câmara, corrente, freio"] --> P
    EM["Embalagem<br/>caixa de papelão,<br/>espuma de proteção"] --> P
```

Itens **compartilhados entre modelos** (pneu, freio, corrente, guidão) mostram bem o risco de falta quando dois pedidos disputam o mesmo componente.

### 4.4 Recursos produtivos e processo

```mermaid
flowchart LR
    R1["Corte de<br/>tubos"] --> R2["Solda"] --> R3["Pintura<br/>eletrostática"] --> R4["Montagem"]
```

- Gargalo provável: `[definir, ex.: pintura]`
- Um recurso pode estar em manutenção e obrigar a reprogramar ordens.

### 4.5 Problema atual e objetivo

| Hoje | Com o sistema |
|---|---|
| Planilhas separadas de pedidos, estoque e produção | Informações integradas em um só lugar |
| Falta de pneus ou freios descoberta em cima da hora | Faltas apontadas antes de emitir a ordem |
| Reprogramação manual das ordens | Programação e sequenciamento no sistema |
| Atrasos percebidos tarde | Controle de prazos com alerta de ordens atrasadas |

---

## 5. Ferramentas e tecnologias

```mermaid
flowchart TB
    subgraph DOCKER["Docker (contêineres)"]
        FRONT["Frontend<br/>Vue 3 + Vite + Pinia"]
        BACK["Backend<br/>PHP + Laravel"]
        DB[("MySQL")]
    end
    JSON["7 arquivos JSON"] -->|"importação (Artisan)"| BACK
    FRONT <-->|"Inertia ou API"| BACK
    BACK <--> DB
```

| Categoria | Ferramenta | Função |
|---|---|---|
| Backend | PHP com Laravel | Regras de negócio, importação dos JSONs, cálculo de necessidades |
| Frontend | Vue 3 (com Vite e Pinia) | Telas e estado da aplicação |
| Banco de dados | MySQL | Persistência, inclusive das alterações de programação |
| Contêineres | Docker | Ambiente igual em qualquer máquina |
| IDE | VS Code | Desenvolvimento |
| Versionamento | Git | Controle de versões |
| Repositório | GitHub | Código, branches e pull requests |
| Gestão do projeto | Jira (Kanban) | Backlog, quadro e histórico de trabalho |
| Prototipação (Entrega 2) | Figma, ou ferramenta equivalente | Protótipos de telas |

**Decisão pendente:** Inertia.js (mais simples, sem API separada) ou API + SPA (indicado se houver app mobile ou integrações). Registrar a escolha no documento.

---

## 6. Seção "Uso de IA" (obrigatória)

Preencher com três itens:

| Item | O que informar |
|---|---|
| Ferramentas | Nome e modelo (ex.: Claude, com o modelo utilizado) |
| Para que foram usadas | Ex.: definição de stack, sugestão de nomes, estrutura do cronograma e dos documentos |
| Revisão e validação | Como o grupo conferiu o que foi gerado e o que precisou ser corrigido |

Exemplo de correção a registrar: a IA tratou o projeto inicialmente como sistema de pedidos e de vendas, e o grupo corrigiu o enfoque para PCP ao comparar com a especificação.

---

## 7. Visão geral das três entregas

```mermaid
flowchart LR
    E1["10/11<br/>Estudo de caso"] --> E2["17/11<br/>Protótipos (3+ telas)"] --> E3["01/12<br/>Sistema final<br/>+ README + 7 JSONs + link do Jira"]
```

### Critérios de avaliação
| Critério | Pontos |
|---|---|
| Organização e uso de ferramentas de gerenciamento | 2,0 |
| Qualidade do protótipo e interface | 2,0 |
| Funcionalidade do sistema | 3,0 |
| Apresentação e entrega conforme os requisitos | 3,0 |
| Extra: controle por linha de produção | 1,0 |

---

## 8. Checklist da Entrega 1

- [ ] Nome da empresa definido
- [ ] Nome do sistema definido (diferente do da empresa)
- [ ] Contexto escrito: perfil, produtos, componentes, recursos, problema e objetivo
- [ ] Tecnologias e ferramentas descritas, com versões
- [ ] Jira descrito (Kanban, colunas, WIP, definição de pronto) e quadro criado
- [ ] Seção Uso de IA preenchida
- [ ] Decisão Inertia ou API + SPA registrada
- [ ] Apresentação ensaiada

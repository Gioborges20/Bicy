# Giro

# Resumo do projeto: sistema de PCP para fábrica de bicicletas
 
Disciplina: Análise e Projeto de Sistemas (Prof. Rafael Peiter), Ciência da Computação, UNISC.
Foco deste documento: **Entrega 1 (10/11/2026), estudo de caso**.
 
> Nome da empresa: Giro Flow | Nome do sistema: Giro dash | Integrantes:  Anna Luiza Schmitt, Érika Silveira Watte, Geórgia Gonçalves da Rosa, Giovana Borges, Natália Maria Keller e Vinícios Alex de Azeredo.
 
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

## 2. Ferramentas que serão utilizadas

As ferramentas selecionadas pelo grupo para contruir o projeto foram:
- Gerenciamento de projeto (kanban): Jira
- Prototipação: Framer
- IDE: VSCode
- Repositório: GitHub
- Versionamento: Git
- Docker para containerização do projeto
- Backend: PHP Laravel
- Frontend: Vue 3
- Banco de dados: SQL (no MySQL Workbench)

---
 
## 3. Metodologia de gestão: Kanban (sem sprints)
 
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


 Acesso à plataform:

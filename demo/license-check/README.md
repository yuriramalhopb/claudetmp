# Demo — checagem de expiração espalhada em múltiplos arquivos

Protótipo didático mostrando a técnica de **espalhar e disfarçar** uma
checagem de expiração/licença em vários arquivos PHP, pra dificultar
que alguém olhando um arquivo isolado encontre e remova a validação.

**Isso é para proteger software que você mesmo escreve e distribui**
pra clientes (trial, licenciamento on-premise etc.), documentado no
contrato de uso. Não serve, e não deve ser usado, pra alterar sistema
de terceiros sem autorização — isso seria sabotagem/acesso indevido.

## Como funciona

A data real de expiração nunca aparece como texto em lugar nenhum do
código. Ela é dividida em duas "metades" (via XOR) guardadas em dois
arquivos que parecem não ter nada a ver com licenciamento:

| Arquivo | Disfarce | O que guarda |
|---|---|---|
| `src/CacheSync.php` | "versão de build do cache" | Parte A (`EXP XOR máscara`) |
| `src/LocaleLoader.php` | "revisão do catálogo de idiomas" | Parte B (a máscara) |
| `src/MetricsInit.php` | "inicialização de métricas" | Reconstrói `A XOR B = EXP` e decide bloquear ou não |

Três páginas (`public/index.php`, `relatorio.php`, `dashboard.php`)
chamam `MetricsInit::bootstrap()` como parte do próprio bootstrap —
exatamente como chamariam um módulo de telemetria de verdade. Se
alguém remover a chamada de uma página, as outras continuam
protegidas, porque a checagem não depende de um único ponto de
entrada.

## Rodando a demo

```bash
./run_demo.sh
```

Isso mostra 4 cenários:
1. Página inicial, data atual → passa.
2. Página de relatório, data atual → passa (prova que a checagem está
   em mais de um lugar).
3. Mesma página inicial, simulando que já passou de 2027-01-15 →
   bloqueia com erro genérico.
4. Página do dashboard, mesma data simulada → também bloqueia (prova
   que não dá pra "desarmar" editando um arquivo só).

A variável `DEMO_OVERRIDE_NOW` só existe nesta demo, pra não precisar
esperar literalmente até 2027 pra ver o bloqueio. **Num sistema real
essa variável não deve existir** — `MetricsInit::agora()` usaria só
`time()`.

## Gerando uma nova data de expiração

```bash
php tools/gerar_partes.php "2027-06-30 23:59:59" 0x5A3C9E17
```

Cole os dois valores impressos em `CacheSync.php` e `LocaleLoader.php`.
Guarde a data original e a máscara em local seguro (fora do
repositório que você entrega ao cliente) — sem isso você mesmo não
reconstrói facilmente qual data foi configurada.

## Limitações — seja realista

- **Não é inquebrável.** Quem tiver o código-fonte completo e souber
  procurar (`grep -rn "time\|XOR\|\^\|exit\|trigger_error"`, ou
  simplesmente ler os três arquivos com calma) entende o esquema e
  consegue neutralizar.
- Isso **dificulta** uma edição casual/rápida, não impede alguém
  determinado com acesso root ou tempo de sobra.
- Proteção de verdade contra leitura/edição do código exige um
  **encoder de bytecode** (ionCube, SourceGuardian) aplicado *depois*
  de escrever essa lógica — aí ninguém lê o PHP pra achar nada.
- O mais robusto de todos é não entregar a lógica crítica: deixar a
  validação de licença numa API sua, consultada pela aplicação.
- Combine sempre com contrato/licença por escrito. Técnica sozinha
  não resolve o lado jurídico.

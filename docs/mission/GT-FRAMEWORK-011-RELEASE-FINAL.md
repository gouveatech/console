# GT-FRAMEWORK-011-RELEASE-FINAL

## Retomada

- Código funcional aprovado em `6df87a57e3a7d1fdf8cc7490690ac3f7a4b4c1a2`; alterações posteriores até a release não mudam runtime.
- `v0.1.0` foi marcada e publicada como GitHub Release no commit `830a8df87230c00d36d88d67f570acef825eea94`.
- Packagist retorna HTTP 404 para o pacote; cadastro pelo proprietário é o bloqueio atual.
- Próximo passo: cadastro, instalação dist pública e homologação dos consumidores Console e integrado.

## Veredito

**BLOQUEADO para homologação pública completa.** A tag e a GitHub Release `v0.1.0` estão publicadas. O pacote ainda não está indexado no Packagist, então a instalação pública, os testes funcionais do pacote distribuído e a integração pública Console + Core + Logging + Events não foram executados. Não declarar `APROVADO, PUBLICADO E HOMOLOGADO` antes dessas etapas.

## Candidato e alterações

- SHA funcional aprovado pela auditoria independente: `6df87a57e3a7d1fdf8cc7490690ac3f7a4b4c1a2`.
- HEAD documental informado antes do preparo da release: `8546ef63b8c1d2ee7f25e2a07647117fdafcf653`.
- Commit de preparo da release e alvo da tag: `830a8df87230c00d36d88d67f570acef825eea94`.
- A revisão de diferenças confirmou alterações de documentação e empacotamento após o SHA funcional. Nenhum arquivo de runtime foi alterado nesta missão.
- O manifesto mantém PHP `>=8.1 <8.6`, licença MIT, PSR-4 `GouveaTech\\Console\\` para `src/`, e nenhuma dependência de runtime ou extensão. Core permanece opcional e explícito.
- `.gitattributes` exclui arquivos de desenvolvimento do arquivo exportado sem excluir `src/`, exemplos ou documentação de uso.
- Foram documentados parsing e códigos de saída, opções reservadas, sanitização, saída JSON/texto, prompts e não interatividade, limite da leitura segura de senha, integração opcional com Core e ausência de emissão ANSI.

## Distribuição local e qualidade

O `git archive` do candidato foi verificado antes da tag: 49 entradas; continha runtime, exemplos, licença, manifesto e documentação pública; não continha testes, benchmarks, scripts, relatórios de missão, `composer.lock` nem configurações de desenvolvimento. Esta checagem não substitui a instalação dist pública do Packagist.

Verificações locais no PHP 8.5.13/Windows:

- `composer check`: `composer validate --strict`, lint de 35 arquivos, PHPUnit (40 testes, 123 assertions), PHPStan no nível máximo e Composer audit sem advisories.
- Exemplos `examples/basic.php` e `examples/json.php` executados; a saída JSON foi válida.
- `composer benchmark -- 100` executado.
- Smoke do sanitizador com 150 KB de escapes ANSI truncados: cerca de 8,15 ms e saída vazia.
- Nenhum defeito corrigível foi encontrado nesta preparação.

CI do commit de release: [run 50643494627](https://github.com/gouveatech/console/actions/runs/50643494627), 13/13 jobs verdes, incluindo PHP 8.1–8.5 em Ubuntu e Windows, integração opcional de resolução de comandos pelo Core e Code Audit/Git metadata. A CI do candidato originalmente aprovado foi informada como [run 50639961653](https://github.com/gouveatech/console/actions/runs/50639961653), também verde.

## GitHub

- Tag anotada `v0.1.0`, criada com a identidade `Angelo Gouvea <256850759+angelogouvea-lab@users.noreply.github.com>`.
- A tag aponta para `830a8df87230c00d36d88d67f570acef825eea94` e foi enviada sem sobrescrever referências existentes.
- Release estável publicada: <https://github.com/gouveatech/console/releases/tag/v0.1.0>.

## Packagist e homologação pendente

Na verificação de 20/12/2026, `https://packagist.org/packages/gouveatech/console.json` retornou HTTP 404. A rota oficial de submissão redireciona para login, então o cadastro inicial depende de uma sessão autorizada do proprietário.

- Repositório a cadastrar: <https://github.com/gouveatech/console>
- Submissão no Packagist: <https://packagist.org/packages/submit>
- Página esperada após indexação: <https://packagist.org/packages/gouveatech/console>

Por causa do 404, não foram feitas instalações com Composer nem testes contra source/dist públicos. Também não foi executado o consumidor conjunto Console + Core + Logging + Events, pois a missão exige que todas as dependências GouveaTech venham de versões públicas estáveis. O inventário consolidado não foi alterado: a missão condiciona essa atualização à confirmação das homologações públicas.

Depois que o proprietário cadastrar o pacote, retomar a verificação do índice, instalar exclusivamente via Packagist com `composer require gouveatech/console:^0.1.0`, conferir dist/source/tag e autoload, executar Composer strict/audit e os cenários funcionais da missão. Em seguida, executar o consumidor conjunto com versões públicas estáveis, atualizar este relatório e o inventário, e registrar o resultado final.

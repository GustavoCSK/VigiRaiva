# VigiRaiva

Sistema web para gerenciamento e georreferenciamento de cães errantes e ocorrências em Canoinhas-SC.

## Estado atual

Esta versão contém a especificação e as orientações do projeto. A aplicação, as pastas de código e os scripts citados abaixo ainda serão implementados. PHP não foi encontrado no PATH do ambiente usado para esta revisão. Os comandos de execução são o contrato planejado para a etapa de implementação e ainda não foram executados com uma aplicação funcional.

## Documentação

Os dados geográficos municipais devem ser obtidos do [GeoCIGA Canoinhas](https://canoinhas.geo.ciga.sc.gov.br/externo), conforme definição do solicitante. A migração da base anterior foi atribuída ao Backend; endpoints, camadas, procedência e validação serão registrados na documentação operacional. A troca ainda depende de implementação e testes.

- [spec.md](spec.md) reúne requisitos, decisões, MVC, estrutura de pastas, dados e critérios de aceite.
- [agents.md](agents.md) reúne regras de trabalho, progresso, decisões e pendências.

O spec.md indicado pelo usuário foi usado como fonte, incluindo suas respostas às questões funcionais. A versão anterior está preservada no primeiro commit Git.

## Stack e organização

Frontend em HTML, CSS e JavaScript com módulos nativos. Backend em PHP organizado em controllers, models, repositories e serviços, com SQLite via PDO. Views ficam em frontend; lógica e persistência ficam em backend. A árvore detalhada está na seção 4.10 de spec.md.

## Pré-requisitos para a implementação

- PHP em versão suportada, a fixar conforme a hospedagem, com PDO e pdo_sqlite, fileinfo e mecanismo de conversão de imagens com saída WebP.
- Composer para autoload e bibliotecas PHP selecionadas, com composer.lock versionado.
- Navegador com JavaScript e geolocalização; HTTPS para uso por celular fora de localhost.
- Disco local persistente e permissão de escrita restrita em backend/storage.
- Polígono oficial de Canoinhas validado e bibliotecas de mapa/PDF selecionadas e versionadas.

GD ou ImageMagick deverão ser avaliados na implementação. Suporte a formatos como HEIC depende dos decodificadores efetivamente instalados. Confirmar os formatos por testes antes de anunciar suporte.

Verificação do ambiente PHP, quando instalado.

```powershell
php -v
php -m
composer --version
```

## Execução local planejada

Executar os passos abaixo após implementar os arquivos da estrutura especificada. Todos os comandos partem da raiz do projeto.

1. Instalar as dependências definidas no backend.

```powershell
composer install --working-dir=backend
```

2. Criar configuração local a partir do exemplo que será implementado. Preservar um arquivo existente em novas execuções.

```powershell
if (-not (Test-Path backend/.env)) {
    Copy-Item backend/.env.example backend/.env
}
```

Configuração mínima prevista, com caminhos relativos à raiz do backend.

```dotenv
APP_ENV=development
APP_URL=http://localhost:8000
APP_TIMEZONE=America/Sao_Paulo
DB_PATH=storage/database/vigiraiva.sqlite
UPLOAD_DIR=storage/uploads/ocorrencias
MAX_IMAGES_PER_OCCURRENCE=5
```

O bootstrap deve resolver esses caminhos pela raiz do backend, independente do diretório corrente. A implementação também deverá definir limites de bytes e pixels, parâmetros de sessão, tempo de espera SQLite e caminho da base municipal. Valores ainda não aprovados constam em spec.md.

3. Criar banco e aplicar migrações. O script deve criar diretórios necessários, registrar migrações e preservar os dados existentes.

```powershell
php backend/bin/migrate.php
```

4. Criar a primeira conta de servidor. O script deverá solicitar usuário e senha interativamente, ocultando a senha, e armazenar somente seu hash. Não haverá senha padrão.

```powershell
php backend/bin/create-user.php
```

5. Iniciar o servidor de desenvolvimento com o roteador restritivo previsto.

```powershell
php -S localhost:8000 -t frontend tools/dev-router.php
```

Abrir http://localhost:8000 para a entrada pública e http://localhost:8000/pages/servidor/login.html para o acesso interno. O roteador deverá encaminhar /api ao backend e servir somente arquivos autorizados do frontend. Testar essa restrição antes de usar dados reais. Encerrar o servidor com Ctrl+C.

## Armazenamento das imagens

As fotos ficam em backend/storage/uploads/ocorrencias e são convertidas para WebP. O nome combina o ID da ocorrência, preenchido com pelo menos três dígitos, e a sequência da foto.

```text
Arquivo de exemplo: backend/storage/uploads/ocorrencias/042-1.webp
Caminho no SQLite: storage/uploads/ocorrencias/042-1.webp
```

O banco guarda o caminho e as chaves de associação. A sequência não é reutilizada após remoção. Até cinco imagens podem estar ativas por ocorrência. Unificar animais preserva os nomes dos arquivos. A entrega das fotos é autenticada, por controller. A recuperação de falhas e a reconciliação entre arquivos e SQLite estão definidas na seção 4.11 de spec.md.

## Verificação após implementar

- Conferir sintaxe PHP e executar testes de regras e integração previstos em tests.
- Aplicar migrações em banco novo e existente e testar restauração de banco e imagens.
- Executar CA01–CA21 do spec.md, incluindo polígono municipal, leitura global, idempotência, concorrência e falhas de upload.
- Confirmar que o roteamento bloqueia banco, configuração, storage e arquivos fora do frontend permitido.
- Verificar interface no celular e computador e exportação PDF com filtros e permissões.

## Produção

Usar Apache ou Nginx com PHP e HTTPS. Publicar frontend e a entrada da API na mesma origem, com diretórios privados fora da exposição HTTP. O servidor integrado do PHP é destinado ao desenvolvimento. Configurar volume persistente para SQLite e fotos, permissões mínimas, logs sem dados pessoais e backups consistentes com restauração testada. Hospedagem e metas operacionais permanecem pendentes de definição municipal.

## Trabalho e commits

Seguir agents.md. Ao terminar uma etapa, registrar resultado, decisões e verificações, revisar o diff e criar um commit com Conventional Commits. Versionar código, documentação, migrações e lock de dependências. Credenciais, SQLite de execução, fotos reais e logs devem permanecer fora do Git.

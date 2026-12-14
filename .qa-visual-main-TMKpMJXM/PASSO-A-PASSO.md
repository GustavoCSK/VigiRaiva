# Passo a passo: rodar o Vigiraiva no Windows

Guia direto para colocar o sistema funcionando no seu computador e testá-lo. Para detalhes técnicos e para publicar em servidor, veja o `INSTALACAO.md`.

São 5 etapas. As etapas 1 a 4 só são feitas **na primeira vez**.

---

## Etapa 1: instalar o PHP (só na primeira vez)

O Vigiraiva precisa apenas do PHP. Não precisa de Node, Composer, XAMPP nem banco de dados separado.

1. Abra o **PowerShell** (menu Iniciar, digite `PowerShell`).
2. Cole e aperte Enter:

   ```powershell
   winget install --id PHP.PHP.8.5 -e
   ```

3. Quando terminar, **feche o PowerShell e abra de novo** (senão ele não encontra o PHP).
4. Confira:

   ```powershell
   php -v
   ```

   Deve aparecer algo como `PHP 8.5.12 (cli)`.

   > O projeto também funciona no **PHP 8.6**, a versão mais nova. Quando o winget oferecer a versão final (`winget search PHP.PHP.8.6` mostrando `8.6.0` ou mais, sem "RC"), dá para instalar com `winget install --id PHP.PHP.8.6 -e`. Antes disso, baixe o ZIP manualmente, como explica a Opção B do `INSTALACAO.md`.

---

## Etapa 2: baixar o projeto (só na primeira vez)

Escolha **um** dos repositórios:

- `https://github.com/agfuc/VigiRaiva` (branch `main`)
- `https://github.com/GustavoCSK/VigiRaiva` (branch `main`)

**Com o Git** (recomendado):

```powershell
cd $HOME\Desktop
git clone https://github.com/agfuc/VigiRaiva vigiraiva
cd vigiraiva
```

Para o repositório do Gustavo, troque a linha do `git clone` por:

```powershell
git clone https://github.com/GustavoCSK/VigiRaiva vigiraiva
```

**Sem o Git:** no GitHub, clique em **Code > Download ZIP**, extraia a pasta na Área de Trabalho e, no PowerShell, entre nela com `cd` (ex.: `cd $HOME\Desktop\vigiraiva`).

> Daqui em diante, todos os comandos são rodados **dentro da pasta do projeto**.

---

## Etapa 3: preparar o banco de dados (só na primeira vez)

Rode os dois comandos, um de cada vez:

```powershell
.\php-dev.cmd backend\bin\migrar.php
.\php-dev.cmd backend\bin\importar-bairros.php
```

O que esperar:

- o primeiro mostra `Concluído: 2 migration(s).`;
- o segundo mostra `Bairros importados/atualizados: 15` (bairros oficiais do CIGA Geo de Canoinhas).

> Use sempre `.\php-dev.cmd` em vez de `php`: ele liga as extensões que o sistema precisa sem mexer na configuração do computador.

---

## Etapa 4: criar o administrador (só na primeira vez)

```powershell
.\php-dev.cmd backend\bin\criar-admin.php
```

Ele pergunta três coisas. Digite e aperte **Enter** após cada uma:

| Pergunta | O que digitar |
| --- | --- |
| Nome | Seu nome |
| E-mail | Um e-mail completo, ex.: `nome@gmail.com` |
| Senha | **8 caracteres ou mais** (a senha aparece na tela; é normal) |

Deu certo quando aparecer:

```
Administrador criado com id 1.
```

Se aparecer **"ATENÇÃO: o administrador NÃO foi criado"**, leia o motivo logo abaixo, e o script pergunta tudo de novo.

**Anote o e-mail e a senha**: é com eles que você entra no painel. Os outros usuários da equipe são criados depois, dentro do painel, na tela **Usuários**.

---

## Etapa 5: ligar o sistema (toda vez que for usar)

### Jeito mais fácil: o atalho com ícone

Na pasta do projeto, clique duas vezes em **`criar-atalho.cmd`** (só na primeira vez). Ele cria o atalho **Vigiraiva**, com o ícone do sistema, na própria pasta do projeto.

Depois, é só clicar duas vezes no atalho **Vigiraiva**. Ele liga o servidor numa janela minimizada e abre o navegador direto em http://localhost:8000. Se o servidor já estiver ligado, só abre o navegador. Para desligar o sistema, feche a janela **Vigiraiva - servidor**.

Sem o atalho, o **`abrir-vigiraiva.cmd`** faz a mesma coisa. Se a pasta do projeto mudar de lugar, rode o `criar-atalho.cmd` de novo.

### Pelo terminal

```powershell
.\iniciar.cmd
```

Vai aparecer `Vigiraiva rodando em http://localhost:8000`.

- **Deixe essa janela aberta** enquanto usa o sistema. Se fechar, o site para.
- Para desligar: clique na janela e aperte `Ctrl + C`.
- Para usar outra porta (se a 8000 estiver ocupada): `.\iniciar.cmd 8080`

Agora abra o navegador (Chrome, Edge ou Firefox):

| O quê | Endereço |
| --- | --- |
| Parte pública (cidadão) | http://localhost:8000 |
| Painel da equipe | http://localhost:8000/painel/login.html |

---

## Roteiro para conhecer o sistema

**Como cidadão** (http://localhost:8000):

1. Clique em **Houve uma agressão/mordida**.
2. Permita o uso da localização ou toque no mapa para marcar o local.
3. Escolha porte, se estava agressivo, a condição e se estava em grupo. Se quiser, anexe uma foto.
4. Clique em **Enviar registro** e veja o número de protocolo (ex.: `0001`).

**Como equipe** (http://localhost:8000/painel/login.html), entre com o e-mail e a senha da etapa 4:

1. **Início:** aparece o alerta da agressão que você registrou.
2. **Registros:** abra o registro e veja as abas **Dados**, **Fotos**, **Saúde** e **Histórico**. Preencha a aba Saúde e salve: o status muda para **Validado**.
3. No mesmo registro, clique em **Criar animal a partir deste registro**.
4. **Mapa:** alterne entre **Pontos** e **Calor** e marque **Mostrar contornos dos bairros**.
5. **Matilhas**, **Status** e **Usuários:** crie um item em cada. Crie um usuário com perfil **Agente** e entre com ele para ver o que esse perfil pode fazer.
6. **Relatórios:** veja os indicadores, marque os campos e clique em **Gerar na tela** (tabela e gráficos por bairro, tipo de ocorrência, porte e status) ou **Baixar PDF**.
7. **Fotos dos animais:** compare as fotos das denúncias, marque as que mostram o mesmo cão e clique em **Juntar no mesmo animal** (informe o código de um animal já cadastrado ou deixe em branco para criar um novo).

---

## Problemas comuns

| O que aparece | O que fazer |
| --- | --- |
| `PHP nao encontrado no PATH` ou `'php' não é reconhecido` | O PHP não está instalado ou o PowerShell foi aberto antes da instalação. Faça a etapa 1 e **abra um PowerShell novo**. |
| No login: **E-mail ou senha inválidos** | Confira se a etapa 4 terminou com `Administrador criado com id 1.`. Se não, rode o `criar-admin.php` de novo (com o `iniciar.cmd` aberto em outra janela, tudo bem). |
| O mapa mostra **Access blocked** / **403** | Atualize a página com `Ctrl + F5`. Se continuar, confira se você está com a versão mais recente do projeto (`git pull`). |
| O mapa aparece cinza | Sem internet: as imagens do mapa vêm do OpenStreetMap. |
| `Status de sistema ausente: pendente. Rode as migrations.` | Faltou a etapa 3. |
| O site não abre (`ERR_CONNECTION_REFUSED`) | A janela do `iniciar.cmd` foi fechada. Rode `.\iniciar.cmd` de novo. |
| A porta 8000 está ocupada | Use `.\iniciar.cmd 8080` e abra http://localhost:8080. |
| O botão **Usar minha localização** não funciona no celular | O GPS do navegador só funciona em `localhost` ou em site com HTTPS. No celular, só depois de o sistema ser publicado com HTTPS. |
| `.ps1 não está assinado digitalmente` | Use sempre os arquivos `.cmd` do projeto (`php-dev.cmd`, `iniciar.cmd`). |

---

## Começar do zero (apagar os dados de teste)

Com o `iniciar.cmd` desligado (`Ctrl + C`), rode na pasta do projeto:

```powershell
Remove-Item backend\database\vigiraiva.sqlite* -ErrorAction SilentlyContinue
Remove-Item backend\storage\fotos\* -ErrorAction SilentlyContinue
```

Depois refaça as etapas 3, 4 e 5.

> Isso apaga **todos** os registros, fotos e usuários. Não faça isso num computador em uso real sem antes copiar o arquivo `vigiraiva.sqlite` e a pasta `backend\storage\fotos`.

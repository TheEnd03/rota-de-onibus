# Publicar o Rota Estudantil na Cloudflare

Esta versão executa Laravel em **Cloudflare Workers com Containers**. O banco PostgreSQL guarda contas, sessões, linhas, favoritos, lembretes e chamados. O banco local SQLite funciona para testes no computador. O banco online começa com dados de demonstração e recebe seus próprios cadastros.

## 1. Prepare as contas

1. Na Cloudflare, ative **Workers Paid**, necessário para Containers. Consulte a cobrança e os limites antes de ativar. O serviço pode cobrar excedentes. [Preços de Containers](https://developers.cloudflare.com/containers/platform/pricing/)
2. Crie um banco **PostgreSQL** acessível pela internet, com TLS e um usuário autorizado a criar tabelas. Guarde a URL de conexão, normalmente no formato `postgresql://usuario:senha@servidor/banco?sslmode=require`. Utilize uma URL do provedor com as credenciais já codificadas.
3. Descompacte o pacote de publicação. Envie o conteúdo da pasta extraída a um repositório GitHub. Na raiz do repositório, devem aparecer **Dockerfile**, **wrangler.jsonc**, **composer.json** e **artisan**. O pacote contém o código e os dados fictícios iniciais. As credenciais são adicionadas diretamente à Cloudflare.

## 2. Conecte o GitHub à Cloudflare

1. Acesse [Workers & Pages](https://dash.cloudflare.com/). Clique em **Create application → Import a repository**.
2. Escolha **GitHub**, autorize a conexão com o repositório do projeto e selecione a branch principal.
3. Use **rota-estudantil** como nome do Worker. Mantenha a raiz do repositório como diretório do projeto e deixe o campo de build vazio. No campo **Deploy command**, informe:

```text
npm run deploy
```

4. Clique em **Save and Deploy**. A Cloudflare instala as dependências, monta a imagem a partir do Dockerfile e publica o Worker. Se a página exibir **Publicação pendente**, configure os segredos no próximo passo. A primeira publicação pode levar alguns minutos. [Deploy de Containers pelo Git](https://developers.cloudflare.com/containers/guides/deploy/)

## 3. Configure os segredos do Worker

Dentro do Worker **rota-estudantil**, abra **Settings → Variables and Secrets** e cadastre os três valores como **Secret**.

| Nome | O que colocar |
| --- | --- |
| `APP_KEY` | Chave exclusiva do Laravel, gerada com o comando abaixo. Guarde o valor e mantenha a mesma chave nas próximas publicações. |
| `DB_URL` | URL de conexão do PostgreSQL do passo 1. |
| `ROTA_CENTRAL_PASSWORD` | Uma senha nova e exclusiva para o atendente fictício, com 16 a 72 bytes. Use ao menos 16 caracteres ASCII e guarde-a em local seguro. |

Para gerar a chave, abra o PowerShell, cole o bloco abaixo e copie a linha que começa com `base64:`. Cole essa linha apenas no campo `APP_KEY` da Cloudflare.

```powershell
$appKeyBytes = New-Object byte[] 32
$appKeyGenerator = [System.Security.Cryptography.RandomNumberGenerator]::Create()
$appKeyGenerator.GetBytes($appKeyBytes)
$appKeyGenerator.Dispose()
"base64:" + [Convert]::ToBase64String($appKeyBytes)
```

No mesmo painel, adicione a variável de texto `APP_URL` com o endereço HTTPS mostrado pela Cloudflare, por exemplo `https://rota-estudantil.seu-subdominio.workers.dev`. A configuração deve ser gravada em **Variables and Secrets** do Worker, que são usadas durante a execução. [Configuração do Workers Builds](https://developers.cloudflare.com/workers/ci-cd/builds/configuration/)

## 4. Abra e teste

1. Abra o endereço HTTPS do Worker. Na primeira abertura, o contêiner executa as migrações e prepara as linhas fictícias.
2. Para testar como estudante ou empresa, clique em **Cadastrar** e crie sua própria conta de demonstração.
3. Para entrar como central, use `central@rota.test` e a senha que você definiu em `ROTA_CENTRAL_PASSWORD`.
4. Abra o endereço no celular e use o menu do navegador para adicionar o Rota Estudantil à tela inicial.

Se aparecer um erro de inicialização, confira o log na área **Containers** e valide a conexão do PostgreSQL. Se o endereço mostrar **Publicação pendente**, confirme os nomes dos três segredos na versão ativa. A recuperação de senha usa o canal de log de demonstração. A central e os alertas de segurança continuam simulados.

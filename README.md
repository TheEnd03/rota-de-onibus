# Rota Estudantil · Laravel

Projeto independente em Laravel 12, Blade, SQLite e JavaScript. A interface funciona no navegador do computador ou do celular. A versão Flutter está em outra pasta.

## Rodar no Windows

Use PHP 8.4.1 ou mais recente, com a extensão `pdo_sqlite`, e Composer. A interface já inclui seus arquivos CSS e JavaScript e não precisa de Node, NPM ou Vite.

Abra o PowerShell na pasta deste projeto. Para preparar uma instalação nova, execute os comandos abaixo, na ordem. Pule as linhas que criam `.env` e o banco se esses arquivos já existirem.

```powershell
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite }
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Abra **http://127.0.0.1:8000** e deixe o terminal rodando. A chave de aplicação é gerada uma vez, na instalação. O comando `migrate --seed` prepara três linhas e três contas de demonstração. Em uma instalação que já foi preparada, basta `php artisan serve`.

| Perfil | E-mail fictício |
| --- | --- |
| Estudante | estudante@rota.test |
| Empresa | empresa@rota.test |
| Central | central@rota.test |

A senha das contas de demonstração é `RotaDemo2026!`. Para testar a recuperação de senha localmente, solicite o link e procure a mensagem em `storage/logs/laravel.log`. O ambiente local usa o registro em arquivo como saída de e-mail.

## Fluxo de demonstração

1. Entre como estudante e abra **01 · Campus Aurora**. A rota vem com traçado calculado sobre as ruas, paradas fictícias, risco simulado e um ônibus animado.
2. Abra **Emergência simulada** e confirme. Anote o protocolo e veja o chamado em **Meus chamados**.
3. Em outro perfil do navegador ou janela anônima, entre como central. Atualize a lista e avance o status do chamado. Atualize a lista do estudante para ver a mudança.
4. Entre como empresa para cadastrar ou editar uma linha, conferir o traçado e publicá-la. O cálculo de linhas novas usa o serviço público OSRM e precisa de internet. As linhas de demonstração incluem geometrias já calculadas. O mapa de ruas usa OpenStreetMap e precisa de internet.

## Lembretes, terminais e previsão

Em **Lembretes**, o estudante configura separadamente a ida e a volta, com linha, horário e antecedência. A recorrência é de segunda a sexta no horário de São Luís. O alerta é exibido com o app aberto. Em navegadores compatíveis, o estudante também pode autorizar notificações do aparelho. O sistema não envia push com o navegador fechado.

Na lista de linhas, use **Somente linhas com terminal** para encontrar itinerários com integração cadastrada. O marcador roxo **T** identifica o terminal no mapa. A linha 01 passa pelo terminal fictício Aurora. A linha **IP Sousândrade → Cidade Olímpica** sai de um ponto de referência perto da Praça São Roque, no Lira, passa pelo Terminal São Cristóvão e termina na Avenida Um. O trajeto foi traçado pelas ruas com OSRM para a demonstração. Os horários e o percurso de serviço são simulados. Na área da empresa, acrescente `| terminal` ao fim de uma parada para marcá-la.

No mapa, escolha um local em **Previsão para a parada**. Na linha IP Sousândrade → Cidade Olímpica, a viagem simulada dura 60 segundos. O trecho até o Terminal São Cristóvão exibe **Menor risco** e o trecho do terminal até a Cidade Olímpica exibe **Atenção**. As classificações são fictícias. A previsão usa a escala de tempo da simulação.

No menu **Paradas**, o estudante escolhe um ponto de espera para consultar as linhas publicadas, horários fictícios e classificação do próprio ponto. O **Terminal de Integração São Cristóvão** mostra um aviso de atenção simulado. Em navegadores compatíveis, o aviso também pode aparecer na central de notificações do aparelho, com permissão. Na área da empresa, use `| espera=low`, `| espera=attention` ou `| espera=unknown` para classificar uma parada, independentemente do risco do trecho seguinte.

Se o PHP relatar erro de certificado ao calcular uma nova linha, configure o armazenamento de certificados do PHP ou indique um arquivo de autoridades confiáveis em `OSRM_CA_BUNDLE`, no `.env`. Na cópia local preparada neste computador, a variável aponta para um arquivo extraído do repositório de certificados confiáveis do Windows.

## Atalho no celular

Para publicar na Cloudflare a partir do GitHub, siga [Publicar o Rota Estudantil na Cloudflare](PUBLICAR-NA-CLOUDFLARE.md).

Para instalar como PWA no celular, publique o projeto em um servidor **HTTPS** e configure a raiz do servidor web para a pasta `public`, encaminhando URLs da aplicação para `index.php`. Defina `APP_URL` com a URL HTTPS e `SESSION_SECURE_COOKIE=true`. Antes de disponibilizar a demonstração para outras pessoas, troque as senhas iniciais. O servidor de desenvolvimento do Artisan destina-se ao uso local.

No celular, acesse a URL. No Android, use o menu do Chrome e toque em **Instalar app** ou **Adicionar à tela inicial**. No iPhone, abra no Safari e use **Compartilhar → Adicionar à Tela de Início**. O app exibe uma página de aviso se estiver sem conexão.

Os chamados, as posições do ônibus, os horários e as avaliações de segurança são simulações. A central não se comunica com a Guarda Municipal.

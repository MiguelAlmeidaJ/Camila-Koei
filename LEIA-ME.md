# Camila Koei

Loja PHP com catálogo, estoque, carrinho, pedidos e painel administrativo.
O checkout usa Melhor Envio para cotação e Mercado Pago Checkout Pro para
receber Pix e cartão na página do Mercado Pago.

## Instalar em camilakoei.com.br

1. Configure o domínio `camilakoei.com.br` na hospedagem e habilite o HTTPS.
   Use Apache com `mod_rewrite` e suporte ao `.htaccess`, PHP 8.3 com
   `pdo_mysql`, `curl`, `fileinfo` e `iconv`, e MySQL 8.0 ou 8.4.
2. Coloque os arquivos deste repositório no diretório público do domínio,
   incluindo o `.htaccess`. O Apache encaminha os endereços da loja para
   `src/` e serve o painel e as APIs da raiz do projeto.
3. Crie um banco MySQL vazio e um usuário com acesso a ele. Importe o backup
   SQL pelo phpMyAdmin ou pelo cliente MySQL. Para uma instalação sem os
   dados existentes, importe `database/schema.sql`.
4. Copie `.env.example` para `.env` na hospedagem. Preencha `DB_HOST`,
   `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD` com os dados
   do servidor. Use `APP_ENV=production` e `APP_URL=https://camilakoei.com.br`.
5. Configure `upload_max_filesize=8M` e `post_max_size=10M` no PHP.
   Permita que o PHP grave em `assets/uploads/`. Se a loja já tiver fotos
   enviadas pelo painel, transfira essa pasta junto com o backup do banco.
6. Abra `/admin` com o administrador restaurado. Em um banco recém-criado,
   defina um `ADMIN_SETUP_TOKEN` longo e aleatório para criar o primeiro
   acesso Dev em `/admin/setup`.

O backup completo contém catálogo, contas e histórico da loja. Guarde-o fora
do GitHub e do diretório público. Em bancos antigos, aplique as migrações
pendentes de `database/migrations/` em ordem numérica.

## Gerenciar usuários do painel

O perfil **Admin** pode operar a loja. O perfil **Dev** também pode listar,
cadastrar, editar, desativar e excluir contas do painel em **Usuários**.

Para atualizar uma loja existente, importe `database/migrations/006_admin_users.sql`
no banco da loja antes de substituir os arquivos PHP. A migração mantém os
perfis atuais. No phpMyAdmin, substitua o e-mail de exemplo pelo e-mail de
uma conta Admin ativa que ficará responsável pelos acessos e execute:

```sql
UPDATE users
SET role = 'dev', admin_session_version = admin_session_version + 1
WHERE email = 'seu-email-administrativo@exemplo.com' AND role = 'admin' AND active = 1;
```

A conta escolhida deve entrar novamente para acessar o menu **Usuários**.
Em uma instalação nova, o primeiro acesso criado em `/admin/setup` já é Dev.

## Configurações da loja

Em **Infos Loja**, preencha o endereço comercial, o CEP e o CNPJ que podem
ser publicados. O endereço aparece em **Contato** e o CNPJ aparece no rodapé.
Em **SEO**, defina o nome do site, o título e a descrição da página inicial
e a imagem de compartilhamento. Aplique a migração
`009_store_settings.sql` para liberar as duas abas.

Com o perfil **Dev**, acesse **Configurações → Manutenção** para ver e executar
as migrações pendentes. Em uma atualização, envie os arquivos da versão junto
com seus arquivos em `database/migrations/`. Use um backup antes de aplicar
mudanças ao banco. O usuário do MySQL precisa ter permissão para executar as
operações descritas nos arquivos. Se uma migração falhar, a execução para no
arquivo indicado. Consulte o log antes de tentar de novo, pois o MySQL pode
confirmar mudanças de estrutura mesmo quando uma instrução posterior falha.

Depois de aplicar `007_store_contacts.sql`, use **Redes Sociais** para
publicar WhatsApp, Instagram, TikTok e e-mail. Campos vazios ficam ocultos
na loja. O WhatsApp brasileiro pode ser cadastrado com DDD ou com `+55`.

## Frete e pagamento

**Melhor Envio.** Preencha `MELHOR_ENVIO_TOKEN` com o token de cotação de
produção, `MELHOR_ENVIO_USER_AGENT` com nome e e-mail técnico e
`STORE_POSTAL_CODE` com o CEP de postagem. O painel do Melhor Envio é usado
para comprar e imprimir etiquetas.
[Documentação de cotação](https://docs.melhorenvio.com.br/docs/cotacao-de-fretes)

**Mercado Pago.** Preencha `MERCADO_PAGO_ACCESS_TOKEN` com o Access Token de
produção da aplicação Checkout Pro por Preferências. Na configuração de
Webhooks, marque **Pagamentos (legacy)** e use o endereço
`https://camilakoei.com.br/api/mercado-pago/webhook`. Copie a assinatura
secreta da aplicação para `MERCADO_PAGO_WEBHOOK_SECRET`.
[Documentação do webhook](https://www.mercadopago.com.br/developers/pt/docs/checkout-pro-preferences/payment-notifications)

Em um banco existente, aplique `008_customer_checkout.sql` pela aba
**Configurações → Manutenção** ou pelo phpMyAdmin. Confirme que `APP_URL`
corresponde ao domínio HTTPS real da loja para o retorno do pagamento.

**Pix.** Cadastre uma chave Pix na conta recebedora do Mercado Pago e use
as credenciais de produção do Checkout Pro para pagamentos reais. Para
acompanhar Pix diretos já gerados por outra aplicação, mantenha as
credenciais específicas e o webhook `?pix=1` enquanto houver pedidos
pendentes desse fluxo.
[Pix no Checkout Pro](https://www.mercadopago.com.br/developers/pt/docs/nuvemshop/payment-configuration/checkout-pro)

Se o checkout mostrar um código de atendimento, procure por
`Checkout <código>` no log de erros PHP. O registro indica o meio e a origem
da falha, sem gravar CPF, credenciais ou a resposta bruta do provedor.

**Acompanhamento.** O retorno do Checkout Pro leva ao pedido,
que abre na sessão da compra ou na conta à qual ele está vinculado. Após
a confirmação, o comprador convidado pode criar uma conta a partir do
pedido ou entrar na conta de cliente com o mesmo e-mail para vinculá-lo.

Use credenciais de teste em um ambiente HTTPS separado para validar o
checkout antes de ativar cobranças reais.
[Compras de teste](https://www.mercadopago.com.br/developers/pt/docs/checkout-pro-preferences/integration-test/test-purchases)

## Google no painel

Cadastre `https://camilakoei.com.br/admin/google` como redirecionamento no
cliente OAuth do Google. Preencha `GOOGLE_CLIENT_ID` e `GOOGLE_CLIENT_SECRET`
no servidor. Entre com a senha e vincule a conta em **Meu acesso**.
[Configuração OAuth do Google](https://developers.google.com/identity/protocols/oauth2/web-server)

## Estrutura

| Pasta | Conteúdo |
| --- | --- |
| `src/` | Páginas públicas |
| `admin/` | Painel administrativo |
| `api/` | Carrinho, checkout, cotação e webhook |
| `app/` | Configuração e regras da loja |
| `assets/` | Imagens, fontes, CSS e JavaScript |
| `database/` | Esquema e migrações do MySQL |

Os formulários institucionais ainda precisam de integração com o backend.
Revise também os textos e contatos da loja antes de abrir o domínio ao público.

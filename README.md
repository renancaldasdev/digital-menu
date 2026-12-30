# Cardápio Digital

Cardápio digital para delivery, multi-loja. O cliente faz o pedido pelo link da loja, e o lojista cuida do cardápio e dos pedidos em um painel.

**Stack:** Laravel 13 (PHP 8.5), Vue 3 com Inertia, Tailwind 4, MySQL 8.4 e Redis. O ambiente local usa Docker, com Laravel Sail.

## Rodar pela primeira vez

Você precisa de Git e Docker com Compose. No Windows, use o WSL2.

```bash
git clone git@github.com:renancaldasdev/digital-menu.git
cd digital-menu
git checkout dev
cp .env.example .env
```

Instale as dependências PHP. O Sail vem nelas, por isso este passo usa um container avulso:

```bash
docker run --rm -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer \
  -v "$PWD:/app" -w /app composer:2 composer install --ignore-platform-reqs
```

Suba os containers e prepare o projeto. A primeira subida demora, porque monta a imagem do PHP.

```bash
./vendor/bin/sail up -d --wait
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail artisan storage:link
./vendor/bin/sail npm ci
./vendor/bin/sail npm run build
```

Abra <http://localhost:8000>.

## Endereços

| Endereço                       | O que é                          |
| ------------------------------ | -------------------------------- |
| <http://localhost:8000>        | Landing page                     |
| <http://app.localhost:8000>    | Painel do lojista                |
| <http://demo.localhost:8000>   | Cardápio da loja demo            |
| `http://{slug}.localhost:8000` | Cardápio de cada loja cadastrada |

Os navegadores atuais costumam abrir `*.localhost` sem mudar o `/etc/hosts`.

**Login da loja demo (só no ambiente local):** `demo@example.com` / `password`

O checkout da loja demo só simula: nenhum pedido é gravado. Para testar um pedido de verdade, cadastre outra loja.

**E-mails:** não são enviados no ambiente local. O link de confirmação do cadastro fica em `storage/logs/laravel.log`.

## Dia a dia

```bash
./vendor/bin/sail up -d         # liga os containers
./vendor/bin/sail npm run dev   # atualiza o front-end enquanto você edita
./vendor/bin/sail stop          # desliga os containers
```

Depois de um `git pull`:

```bash
./vendor/bin/sail composer install
./vendor/bin/sail npm ci
./vendor/bin/sail artisan migrate
./vendor/bin/sail npm run build
```

Para recriar o banco com os dados de exemplo (**apaga tudo o que estiver nele**):

```bash
./vendor/bin/sail artisan migrate:fresh --seed
```

## Testes e verificações

```bash
./vendor/bin/sail artisan test        # testes PHP, com SQLite em memória
./vendor/bin/sail composer ci:check   # tudo o que o CI verifica: lint, tipos e testes
./vendor/bin/sail npm run check:fix   # corrige a formatação do front-end
./vendor/bin/sail composer lint       # corrige a formatação do PHP
```

Os git hooks corrigem a formatação no commit e rodam o `ci:check` no push. Eles rodam fora do container, então a máquina também precisa de PHP 8.5, Composer e Node 22 ou mais novo.

## Problemas comuns

- **Porta em uso:** mude `APP_PORT` no `.env` (e a porta em `APP_URL`). Para as outras, adicione `VITE_PORT`, `FORWARD_DB_PORT` ou `FORWARD_REDIS_PORT`. Depois rode `sail up -d` de novo.
- **"Unable to locate file in Vite manifest":** rode `./vendor/bin/sail npm run build`.
- **Página sem estilo com o `npm run dev` parado:** apague o arquivo `public/hot`.
- **Fotos não aparecem:** rode `./vendor/bin/sail artisan storage:link`.

## Onde fica cada coisa

| Caminho                                  | Conteúdo                                              |
| ---------------------------------------- | ----------------------------------------------------- |
| `app/Http/Controllers`                   | Um controller por ação                                |
| `app/Services`                           | Regras de negócio (checkout, pedidos, catálogo, loja) |
| `app/Models/Concerns/BelongsToStore.php` | Isolamento dos dados por loja                         |
| `resources/js/pages`                     | Telas (Inertia + Vue)                                 |
| `docs/design-system`                     | Cores, tipografia e componentes                       |

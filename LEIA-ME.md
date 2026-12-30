# Supermercados — versão PHP + MySQL

## O que você precisa
- **XAMPP** (https://www.apachefriends.org): instala PHP, MySQL e o phpMyAdmin no seu computador.

## Passo a passo para testar no computador
1. Instale o XAMPP e, no painel dele, clique em **Start** em *Apache* e *MySQL*.
2. Copie a pasta `supermercado-php` para dentro de `C:\xampp\htdocs\`.
3. Abra http://localhost/phpmyadmin → aba **SQL** → cole o conteúdo de `database/schema.sql` → **Executar**.
4. (Opcional) Cole e execute também `database/produtos_iniciais.sql` para ter uma lista pronta de produtos.
5. Abra http://localhost/supermercado-php/ no navegador. Pronto!

(No XAMPP, o usuário do banco é `root` sem senha, que já é o padrão do `config.php`.)

**Já tinha criado o banco na versão anterior?** Não precisa mexer nele: as tabelas continuam iguais.
Basta copiar os arquivos novos por cima dos antigos (e, se quiser, rodar `produtos_iniciais.sql`).

## Testar no celular
Câmera e GPS **só funcionam em HTTPS** (ou no `localhost` do próprio computador).
Para usar no celular de verdade, publique em uma hospedagem com PHP + MySQL e HTTPS
(a maioria oferece HTTPS grátis). Lá, crie o banco, rode o `schema.sql` e ajuste usuário/senha em `config.php`.

## Como usar
- **Visitados / Próximos:** escolha o supermercado.
- **Cadastrar produto:** escolha o item na lista (ou escaneie o código). Se não existir, crie um novo.
- **Visitados:** a seta azul 🧭 à esquerda abre o Google Maps com a rota até o mercado. Também mostra quantos itens estão cadastrados e a distância até cada mercado (avisa quando está a mais de 15 km) e o botão ✖ remove o mercado só dessa lista (os produtos continuam salvos).
- **Editar ou excluir:** no mercado, toque no item para editar, ou na lixeira 🗑️ à direita para excluir (só nos preços que você cadastrou). Excluir tira o produto da lista daquele mercado (ele continua na lista geral).
- **Raio dos próximos:** na aba Próximos, escolha de 1 a 15 km. A distância (em linha reta) aparece em cada mercado.
- **Recomendado:** compara os mercados visitados. Só entram produtos cadastrados em 2 ou mais deles.

## Estrutura
- `config.php` — conexão com o banco e identificação do visitante (cookie).
- `index.php` — início (abas Visitados, Próximos e Recomendado).
- `supermercado.php` — produtos de um mercado, com busca e edição.
- `cadastro.php` — cadastro de preço, com lista de produtos e scanner.
- `editar.php` — correção de preço, nome e marca.
- `api/abrir.php` — salva o mercado escolhido e registra a visita.
- `remover_visita.php` — tira um mercado da lista de visitados.
- `api/produtos.php` — busca produtos para a lista de seleção.
- `includes/recomendacao.php` — cálculo do ranking "Recomendado".
- `assets/` — CSS e JavaScript (`proximos.js`, `produto-lista.js`, `scanner.js`).
- `database/` — `schema.sql` e `produtos_iniciais.sql`.

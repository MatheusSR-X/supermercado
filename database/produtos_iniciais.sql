-- =====================================================================
-- LISTA INICIAL DE PRODUTOS (OPCIONAL)
-- Dá uma lista pronta para escolher no cadastro. São apenas EXEMPLOS de
-- itens comuns: você pode editar, apagar ou acrescentar à vontade.
-- Execute UMA vez só (rodar de novo duplicaria os itens).
-- Como usar: phpMyAdmin > banco "supermercado" > aba SQL > colar > Executar.
-- =====================================================================
USE supermercado;

INSERT INTO produtos (nome, marca) VALUES
  ('Arroz branco tipo 1 5kg', 'Tio João'),
  ('Arroz branco tipo 1 5kg', 'Camil'),
  ('Feijão carioca 1kg', 'Camil'),
  ('Feijão carioca 1kg', 'Kicaldo'),
  ('Açúcar refinado 1kg', 'União'),
  ('Café torrado e moído 500g', 'Pilão'),
  ('Café torrado e moído 500g', '3 Corações'),
  ('Macarrão espaguete 500g', 'Barilla'),
  ('Macarrão espaguete 500g', 'Adria'),
  ('Óleo de soja 900ml', 'Soya'),
  ('Óleo de soja 900ml', 'Liza'),
  ('Leite integral 1L', 'Italac'),
  ('Leite integral 1L', 'Piracanjuba'),
  ('Leite integral 1L', 'Parmalat'),
  ('Farinha de trigo 1kg', 'Dona Benta'),
  ('Sal refinado 1kg', 'Cisne'),
  ('Molho de tomate 340g', 'Quero'),
  ('Molho de tomate 340g', 'Heinz'),
  ('Biscoito maria 400g', 'Piraquê'),
  ('Margarina 500g', 'Qualy'),
  ('Creme de leite 200g', 'Nestlé'),
  ('Leite condensado 395g', 'Nestlé'),
  ('Refrigerante cola 2L', 'Coca-Cola'),
  ('Refrigerante cola 2L', 'Pepsi'),
  ('Detergente líquido 500ml', 'Ypê'),
  ('Sabão em pó 1kg', 'Omo'),
  ('Papel higiênico folha dupla 12 rolos', 'Neve'),
  ('Sabonete 85g', 'Dove'),
  ('Creme dental 90g', 'Colgate'),
  ('Ovos brancos (dúzia)', NULL);

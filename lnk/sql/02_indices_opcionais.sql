-- RECOMENDADO com muitos registros: sem estes índices o painel e os filtros leem o log inteiro.
-- Não muda dados. Online (não trava o redirecionamento), mas demora e ocupa disco:
-- faça backup e rode fora do horário de pico.
ALTER TABLE yourls_log ADD INDEX ix_click_time (click_time, shorturl, ip_address), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE yourls_log ADD INDEX ix_ip_address (ip_address), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE yourls_log ADD INDEX ix_url_detalhe (shorturl, click_time, ip_address), ALGORITHM=INPLACE, LOCK=NONE;

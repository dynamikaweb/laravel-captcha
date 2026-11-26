<?php

namespace DynamikaSolucoesWeb\LaravelCaptcha\Contracts;

interface Driver
{
    /** Nome legível, por exemplo para um select de configurações. */
    public function label(): string;

    /** Nome do campo em que o widget envia o token. */
    public function responseField(): string;

    /** Endereço que valida o token no servidor. */
    public function verifyUrl(): string;

    /** Verdadeiro quando não há widget visível (token gerado no envio, com nota). */
    public function invisible(): bool;

    /** Tags incluídas uma vez por página (normalmente no <head>). */
    public function scripts(string $siteKey, string $language): string;

    /** HTML colocado dentro de cada formulário protegido. */
    public function widget(string $siteKey, string $language): string;

    /**
     * Dados para desenhar o captcha pelo JavaScript (componente Vue, testador de chaves): URL do script em modo de
     * renderização explícita (com os marcadores "{onload}" e "{siteKey}") e o nome do objeto global da API.
     *
     * @return array{script: string, global: string, invisible: bool}
     */
    public function client(string $language): array;

    /** Onde as chaves são criadas, para links nas telas de configuração. */
    public function dashboardUrl(): string;
}

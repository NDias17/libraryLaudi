<?php

namespace App\Support\SiteContent;

/**
 * Registo das chaves editáveis do site, definido em
 * `docs/design/landing.md` (secção 7).
 */
final class SiteContentSchema
{
    /**
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function sections(): array
    {
        return [
            'Marca e SEO' => [
                'site.name' => [
                    'type' => 'text',
                    'label' => 'Nome do site',
                    'default' => 'Laudi Maison',
                ],
                'site.logo_path' => [
                    'type' => 'image',
                    'label' => 'Logótipo',
                    'default' => null,
                    'help' => 'Sem imagem, a landing usa o wordmark textual.',
                ],
                'site.logo_alt' => [
                    'type' => 'text',
                    'label' => 'Texto alternativo do logótipo',
                    'default' => 'Laudi Maison',
                ],
                'site.default_meta_title' => [
                    'type' => 'text',
                    'label' => 'Título SEO por omissão',
                    'default' => 'Laudi Maison — Biblioteca digital de beleza',
                ],
                'site.default_meta_description' => [
                    'type' => 'textarea',
                    'label' => 'Descrição SEO por omissão',
                    'default' => 'Ebooks de estética, cuidados de pele e automaquilhagem para ler no telemóvel.',
                ],
                'site.catalog_meta_description' => [
                    'type' => 'textarea',
                    'label' => 'Descrição SEO do catálogo',
                    'default' => 'Catálogo de Ebooks da Laudi Maison para ler no telemóvel.',
                    'help' => 'Usada em /biblioteca; copy provisória até à revisão editorial.',
                ],
                'site.og_image_path' => [
                    'type' => 'image',
                    'label' => 'Imagem Open Graph',
                    'default' => null,
                    'help' => 'Sem imagem, as páginas de livro usam a capa.',
                ],
            ],
            'Páginas legais' => [
                'legal.terms.title' => [
                    'type' => 'text',
                    'label' => 'Título dos termos',
                    'default' => 'Termos e condições',
                ],
                'legal.terms.body' => [
                    'type' => 'textarea',
                    'label' => 'Texto dos termos',
                    'default' => 'Os termos e condições serão publicados depois da aprovação da Laura. Até lá, esta página serve apenas para manter a navegação funcional.',
                    'help' => 'Texto provisório até à aprovação da Laura. Usa ## para subtítulos, **negrito** para destaque e [texto](url) para links. Deixa uma linha em branco entre parágrafos.',
                    'max_length' => 20000,
                ],
                'legal.privacy.title' => [
                    'type' => 'text',
                    'label' => 'Título da privacidade',
                    'default' => 'Privacidade',
                ],
                'legal.privacy.body' => [
                    'type' => 'textarea',
                    'label' => 'Texto da privacidade',
                    'default' => 'A política de privacidade será publicada depois da aprovação da Laura. Até lá, esta página serve apenas para manter a navegação funcional.',
                    'help' => 'Texto provisório até à aprovação da Laura. Usa ## para subtítulos, **negrito** para destaque e [texto](url) para links. Deixa uma linha em branco entre parágrafos.',
                    'max_length' => 20000,
                ],
            ],
            'Hero' => [
                'landing.hero.eyebrow' => [
                    'type' => 'text',
                    'label' => 'Sobretítulo',
                    'default' => 'Biblioteca digital de beleza',
                ],
                'landing.hero.title' => [
                    'type' => 'text',
                    'label' => 'Título',
                    'default' => 'Beleza que se lê, página a página.',
                    'help' => 'Copy provisória até à aprovação editorial.',
                ],
                'landing.hero.body' => [
                    'type' => 'textarea',
                    'label' => 'Texto',
                    'default' => 'Edições digitais de estética, cuidados de pele e automaquilhagem para uma leitura serena no telemóvel.',
                    'help' => 'Copy provisória até à aprovação editorial.',
                ],
                'landing.hero.primary_label' => [
                    'type' => 'text',
                    'label' => 'Rótulo do CTA principal',
                    'default' => 'Explorar biblioteca',
                ],
                'landing.hero.primary_url' => [
                    'type' => 'url',
                    'label' => 'Ligação do CTA principal',
                    'default' => '/biblioteca',
                ],
                'landing.hero.secondary_label' => [
                    'type' => 'text',
                    'label' => 'Rótulo do CTA secundário',
                    'default' => 'Criar conta',
                ],
                'landing.hero.secondary_url' => [
                    'type' => 'url',
                    'label' => 'Ligação do CTA secundário',
                    'default' => '/register',
                ],
                'landing.hero.trust_line' => [
                    'type' => 'text',
                    'label' => 'Linha de confiança',
                    'default' => 'Compra validada em até 24 horas · Leitura no telemóvel',
                ],
                'landing.hero.image_path' => [
                    'type' => 'image',
                    'label' => 'Imagem do hero',
                    'default' => null,
                    'help' => 'Placeholder até à fotografia aprovada pela Laura.',
                ],
                'landing.hero.image_alt' => [
                    'type' => 'text',
                    'label' => 'Texto alternativo da imagem do hero',
                    'default' => 'Ebook da Laudi Maison junto a um telemóvel com o leitor aberto',
                ],
            ],
            'Como funciona' => [
                'landing.how.title' => [
                    'type' => 'text',
                    'label' => 'Título',
                    'default' => 'Como funciona',
                ],
                'landing.how.steps' => [
                    'type' => 'json',
                    'format' => 'steps',
                    'label' => 'Passos',
                    'default' => [
                        [
                            'title' => 'Escolhe e degusta',
                            'body' => 'Pré-visualiza uma edição antes de comprar.',
                        ],
                        [
                            'title' => 'Compra e envia comprovativo',
                            'body' => 'Paga por Multicaixa Express ou transferência e envia o comprovativo. A validação demora até 24 horas.',
                        ],
                        [
                            'title' => 'Lê no telemóvel',
                            'body' => 'Acede ao Ebook completo no leitor web, sem instalar aplicações.',
                        ],
                    ],
                    'help' => 'Máximo de seis passos.',
                ],
                'landing.how.cta_label' => [
                    'type' => 'text',
                    'label' => 'Rótulo do CTA',
                    'default' => 'Ver o catálogo',
                ],
                'landing.how.cta_url' => [
                    'type' => 'url',
                    'label' => 'Ligação do CTA',
                    'default' => '/biblioteca',
                ],
            ],
            'Livros em destaque' => [
                'landing.books.title' => [
                    'type' => 'text',
                    'label' => 'Título',
                    'default' => 'Livros em destaque',
                ],
                'landing.books.intro' => [
                    'type' => 'textarea',
                    'label' => 'Introdução',
                    'default' => 'Edições digitais disponíveis para leitura imediata após validação.',
                ],
                'landing.books.featured_slugs' => [
                    'type' => 'json',
                    'format' => 'tags',
                    'label' => 'Livros em destaque',
                    'default' => [],
                    'help' => 'Se vazio, a landing usa os livros publicados mais recentes.',
                ],
                'landing.books.empty_message' => [
                    'type' => 'text',
                    'label' => 'Mensagem sem livros',
                    'default' => 'A biblioteca está a ser preparada.',
                ],
                'landing.books.cta_label' => [
                    'type' => 'text',
                    'label' => 'Rótulo do CTA do cartão',
                    'default' => 'Ver livro',
                ],
                'landing.books.prices_validated' => [
                    'type' => 'boolean',
                    'label' => 'Preços validados pela Laura',
                    'default' => false,
                    'help' => 'Desligado: esconde o preço e mostra «Preço a confirmar». Ligado: mostra o preço do catálogo.',
                ],
                'landing.books.price_note' => [
                    'type' => 'text',
                    'label' => 'Nota de preço por validar',
                    'default' => 'Preço a confirmar',
                ],
            ],
            'Amostra do leitor' => [
                'landing.sample.eyebrow' => [
                    'type' => 'text',
                    'label' => 'Sobretítulo',
                    'default' => 'Leitor Laudi Maison',
                ],
                'landing.sample.title' => [
                    'type' => 'text',
                    'label' => 'Título',
                    'default' => 'Lê uma amostra antes de comprar',
                ],
                'landing.sample.body' => [
                    'type' => 'textarea',
                    'label' => 'Texto',
                    'default' => 'Conhece a tipografia, a leitura página a página ou contínua e o zoom antes de decidir.',
                    'help' => 'Copy provisória até à aprovação editorial.',
                ],
                'landing.sample.cta_label' => [
                    'type' => 'text',
                    'label' => 'Rótulo do CTA',
                    'default' => 'Ler amostra',
                ],
                'landing.sample.image_path' => [
                    'type' => 'image',
                    'label' => 'Imagem da amostra',
                    'default' => null,
                ],
                'landing.sample.image_alt' => [
                    'type' => 'text',
                    'label' => 'Texto alternativo da amostra',
                    'default' => 'Leitor Laudi Maison num telemóvel',
                ],
            ],
            'Perguntas frequentes' => [
                'landing.faq.title' => [
                    'type' => 'text',
                    'label' => 'Título',
                    'default' => 'Perguntas frequentes',
                ],
                'landing.faq.intro' => [
                    'type' => 'textarea',
                    'label' => 'Introdução',
                    'default' => 'Respostas sobre compra, validação manual e leitura no telemóvel.',
                ],
                'landing.faq.items' => [
                    'type' => 'json',
                    'format' => 'faq',
                    'label' => 'Perguntas e respostas',
                    'default' => [
                        ['question' => 'Como recebo o Ebook depois da compra?', 'answer' => 'Depois de enviares o comprovativo, a compra é validada em até 24 horas. Assim que for aprovada, o livro fica disponível na tua conta.'],
                        ['question' => 'Posso ler no telemóvel?', 'answer' => 'Sim. O leitor funciona no navegador do telemóvel, tablet ou computador, sem instalar aplicações.'],
                        ['question' => 'Que formas de pagamento aceitam?', 'answer' => 'Multicaixa Express ou transferência bancária. Os dados aparecem no checkout e o comprovativo é enviado no próprio site.'],
                        ['question' => 'O acesso ao Ebook expira?', 'answer' => 'O acesso é vitalício e fica associado à tua conta, enquanto a conta e o serviço se mantiverem activos.'],
                    ],
                    'help' => 'Máximo de dez perguntas. Deixa a resposta vazia enquanto a Laura não confirmar a política.',
                ],
            ],
            'Concierge' => [
                'landing.contact.eyebrow' => [
                    'type' => 'text',
                    'label' => 'Sobretítulo',
                    'default' => 'Concierge Laudi Maison',
                ],
                'landing.contact.title' => [
                    'type' => 'text',
                    'label' => 'Título',
                    'default' => 'Falar com o concierge',
                ],
                'landing.contact.body' => [
                    'type' => 'textarea',
                    'label' => 'Texto',
                    'default' => 'Apoio na escolha do livro e na validação do comprovativo. A validação demora até 24 horas.',
                    'help' => 'Copy provisória até à aprovação editorial.',
                ],
                'landing.contact.whatsapp_label' => [
                    'type' => 'text',
                    'label' => 'Rótulo do WhatsApp',
                    'default' => 'Falar no WhatsApp',
                ],
                'landing.contact.whatsapp_number' => [
                    'type' => 'text',
                    'label' => 'Número de WhatsApp',
                    'default' => '+244 924 619 310',
                    'help' => 'Sem número, a landing mostra «Contacto em preparação» e esconde o botão.',
                ],
                'landing.contact.hours' => [
                    'type' => 'text',
                    'label' => 'Horário',
                    'default' => 'Atendimento em Luanda · WAT',
                    'help' => 'Horário a confirmar com a Laura.',
                ],
                'landing.contact.location' => [
                    'type' => 'text',
                    'label' => 'Localização',
                    'default' => 'Luanda, Angola',
                    'help' => 'Confirmar antes do lançamento.',
                ],
                'landing.contact.pending_label' => [
                    'type' => 'text',
                    'label' => 'Rótulo sem contacto',
                    'default' => 'Contacto em preparação',
                ],
            ],
            'CTA final e footer' => [
                'landing.final_cta.title' => [
                    'type' => 'text',
                    'label' => 'Título do CTA final',
                    'default' => 'Começa pela biblioteca',
                ],
                'landing.final_cta.primary_label' => [
                    'type' => 'text',
                    'label' => 'Rótulo do CTA principal',
                    'default' => 'Explorar biblioteca',
                ],
                'landing.final_cta.primary_url' => [
                    'type' => 'url',
                    'label' => 'Ligação do CTA principal',
                    'default' => '/biblioteca',
                ],
                'landing.final_cta.secondary_label' => [
                    'type' => 'text',
                    'label' => 'Rótulo do CTA secundário',
                    'default' => 'Criar conta',
                ],
                'landing.final_cta.secondary_url' => [
                    'type' => 'url',
                    'label' => 'Ligação do CTA secundário',
                    'default' => '/register',
                ],
                'landing.footer.description' => [
                    'type' => 'textarea',
                    'label' => 'Descrição do footer',
                    'default' => 'Biblioteca digital de beleza e automaquilhagem pensada para leitura no telemóvel.',
                ],
                'landing.footer.legal_label' => [
                    'type' => 'text',
                    'label' => 'Rótulo dos termos',
                    'default' => 'Termos e condições',
                ],
                'landing.footer.legal_url' => [
                    'type' => 'url',
                    'label' => 'Ligação dos termos',
                    'default' => '/termos',
                    'help' => 'A página legal tem de ser aprovada antes do lançamento.',
                ],
                'landing.footer.privacy_label' => [
                    'type' => 'text',
                    'label' => 'Rótulo da privacidade',
                    'default' => 'Privacidade',
                ],
                'landing.footer.privacy_url' => [
                    'type' => 'url',
                    'label' => 'Ligação da privacidade',
                    'default' => '/privacidade',
                    'help' => 'A página legal tem de ser aprovada antes do lançamento.',
                ],
                'landing.footer.copyright' => [
                    'type' => 'text',
                    'label' => 'Copyright',
                    'default' => '© 2026 Laudi Maison. Todos os direitos reservados.',
                ],
                'landing.footer.instagram_url' => [
                    'type' => 'url',
                    'label' => 'Instagram',
                    'default' => 'https://www.instagram.com/laudimaison_makeup',
                    'help' => 'Vazio: o link não é renderizado.',
                ],
                'landing.footer.tiktok_url' => [
                    'type' => 'url',
                    'label' => 'TikTok',
                    'default' => 'https://www.tiktok.com/@laudimaison_makeup',
                    'help' => 'Vazio: o link não é renderizado.',
                ],
                'landing.footer.whatsapp_url' => [
                    'type' => 'url',
                    'label' => 'WhatsApp no footer',
                    'default' => 'https://wa.me/244924619310',
                    'help' => 'Vazio: o link não é renderizado.',
                ],
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        $definitions = [];

        foreach (self::sections() as $section => $fields) {
            foreach ($fields as $key => $definition) {
                $definitions[$key] = [...$definition, 'section' => $section];
            }
        }

        return $definitions;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function definition(string $key): ?array
    {
        return self::definitions()[$key] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return array_map(
            fn (array $definition): mixed => $definition['default'],
            self::definitions(),
        );
    }

    /**
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(self::definitions());
    }

    public static function fieldName(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    public static function keyFromField(string $field): ?string
    {
        $key = str_replace('__', '.', $field);

        return self::definition($key) === null ? null : $key;
    }
}
